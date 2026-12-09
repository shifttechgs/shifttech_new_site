<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\ProjectTask;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Time tracking (Agency OS phase 2): a weekly timesheet per person, a one-click timer,
 * and the team's utilisation (billable hours ÷ capacity).
 */
class TimeController extends Controller
{
    private const TZ = 'Africa/Johannesburg';

    public function index(Request $request)
    {
        $me = auth()->user();
        $user = $me->isAdmin() && $request->filled('user') ? User::findOrFail($request->user) : $me;
        $start = $this->weekStart($request->get('week'));
        $end = $start->copy()->addDays(6);

        $entries = TimeEntry::with(['project.client', 'task'])
            ->where('user_id', $user->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('work_date')->orderBy('id')->get();

        // grid rows: one per project + task
        $rows = $entries->groupBy(fn ($e) => $e->job_id . '|' . ($e->task_id ?? 0))->map(function ($g) use ($start) {
            $days = array_fill(0, 7, 0);
            foreach ($g as $e) $days[(int) $start->diffInDays($e->work_date)] += $e->totalMinutes();
            return ['project' => $g->first()->project, 'task' => $g->first()->task, 'days' => $days, 'total' => array_sum($days),
                    'billable' => $g->every->billable];
        })->values();

        $dayTotals = array_fill(0, 7, 0);
        foreach ($rows as $r) foreach ($r['days'] as $i => $m) $dayTotals[$i] += $m;
        $total = array_sum($dayTotals);
        $billable = $entries->where('billable', true)->sum(fn ($e) => $e->totalMinutes());
        $capacity = (float) ($user->capacity_hours ?? 40) * 60;

        return view('crm.time.index', [
            'user'      => $user,
            'users'     => $me->isAdmin() ? User::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'start'     => $start,
            'end'       => $end,
            'entries'   => $entries,
            'rows'      => $rows,
            'dayTotals' => $dayTotals,
            'total'     => $total,
            'billable'  => $billable,
            'util'      => $capacity > 0 ? (int) round($billable / $capacity * 100) : 0,
            'projects'  => $this->projectOptions(),
            'running'   => TimeEntry::with('project')->where('user_id', $user->id)->whereNotNull('running_since')->first(),
            'isMe'      => $user->id === $me->id,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        TimeEntry::create($data + ['user_id' => auth()->id()]);
        return $this->back($request, 'Logged ' . TimeEntry::fmt($data['minutes']) . '.');
    }

    public function update(Request $request, TimeEntry $entry)
    {
        $this->authorizeEntry($entry);
        if ($entry->invoice_id) return back()->with('error', 'That time is already invoiced, so it can’t change.');
        $entry->update($this->validated($request));
        return $this->back($request, 'Time entry saved.');
    }

    public function destroy(Request $request, TimeEntry $entry)
    {
        $this->authorizeEntry($entry);
        if ($entry->invoice_id) return back()->with('error', 'That time is already invoiced, so it can’t be deleted.');
        $entry->delete();
        return $this->back($request, 'Time entry deleted.');
    }

    /** Start a timer (stops any timer already running for you). */
    public function start(Request $request)
    {
        $data = $request->validate([
            'job_id'  => ['required', Rule::exists('crm_jobs', 'job_id')->whereNull('deleted_at')],
            'task_id' => 'nullable|exists:project_tasks,id',
            'note'    => 'nullable|string|max:500',
        ]);
        $this->checkTask($data['job_id'], $data['task_id'] ?? null);
        $this->stopRunning(auth()->id());
        $entry = TimeEntry::create($data + [
            'user_id' => auth()->id(), 'work_date' => now(self::TZ)->toDateString(), 'minutes' => 0,
            'billable' => true, 'running_since' => now(),
        ]);
        // starting work on a task that hasn't started moves it to In progress
        if ($entry->task && in_array($entry->task->status, ['Backlog', 'Todo'], true)) $entry->task->update(['status' => 'InProgress']);

        $label = $entry->task?->title ?? $entry->project->job_title;
        if ($request->expectsJson()) return response()->json(['ok' => true, 'label' => $label, 'since' => $entry->running_since->toIso8601String()]);
        return back()->with('success', "Timer started: {$label}.");
    }

    public function stop(Request $request)
    {
        $entry = $this->stopRunning(auth()->id());
        $msg = $entry ? 'Timer stopped: ' . TimeEntry::fmt($entry->minutes) . ' on ' . ($entry->task?->title ?? $entry->project?->job_title) . '.' : 'No timer was running.';
        if ($request->expectsJson()) return response()->json(['ok' => true, 'message' => $msg]);
        return back()->with('success', $msg);
    }

    /** Team utilisation and rates. */
    public function team(Request $request)
    {
        $start = $this->weekStart($request->get('week'));
        $end = $start->copy()->addDays(6);
        $monthStart = $start->copy()->startOfMonth(); $monthEnd = $start->copy()->endOfMonth();

        $people = User::where('is_active', true)->orderBy('name')->get()->map(function ($u) use ($start, $end, $monthStart, $monthEnd) {
            $week = TimeEntry::where('user_id', $u->id)->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])->get();
            $month = TimeEntry::where('user_id', $u->id)->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])->get();
            $cap = (float) ($u->capacity_hours ?? 40);
            $weekBill = $week->where('billable', true)->sum(fn ($e) => $e->totalMinutes()) / 60;
            // capacity so far this month: working days up to today (or the month's end)
            $upTo = $monthEnd->copy()->min(now(self::TZ)->endOfDay());
            $workDays = 0; for ($d = $monthStart->copy(); $d->lte($upTo); $d->addDay()) if (! $d->isWeekend()) $workDays++;
            $weeksInMonth = max(0.2, $workDays / 5);
            $monthBill = $month->where('billable', true)->sum(fn ($e) => $e->totalMinutes()) / 60;
            return [
                'user'       => $u,
                'week_hours' => $week->sum(fn ($e) => $e->totalMinutes()) / 60,
                'week_bill'  => $weekBill,
                'week_util'  => $cap > 0 ? (int) round($weekBill / $cap * 100) : 0,
                'month_hours'=> $month->sum(fn ($e) => $e->totalMinutes()) / 60,
                'month_util' => $cap > 0 ? (int) round($monthBill / ($cap * $weeksInMonth) * 100) : 0,
                'projects'   => $week->pluck('job_id')->unique()->count(),
                'running'    => $week->firstWhere('running_since', '!=', null) ?? TimeEntry::where('user_id', $u->id)->whereNotNull('running_since')->first(),
            ];
        });

        return view('crm.time.team', ['people' => $people, 'start' => $start, 'end' => $end, 'canEdit' => auth()->user()->isAdmin()]);
    }

    public function rates(Request $request, User $user)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $user->update($request->validate([
            'cost_rate'      => 'nullable|numeric|min:0|max:100000',
            'bill_rate'      => 'nullable|numeric|min:0|max:100000',
            'capacity_hours' => 'required|numeric|min:0|max:80',
        ]));
        return back()->with('success', "Rates saved for {$user->name}.");
    }

    // ── helpers ─────────────────────────────────────────────────────────────

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'job_id'    => ['required', Rule::exists('crm_jobs', 'job_id')->whereNull('deleted_at')],
            'task_id'   => 'nullable|exists:project_tasks,id',
            'work_date' => 'required|date|before_or_equal:' . now(self::TZ)->addDay()->toDateString(),
            'duration'  => 'required|string|max:20',
            'billable'  => 'nullable|boolean',
            'note'      => 'nullable|string|max:500',
        ], ['work_date.before_or_equal' => 'You can’t log time in the future.']);

        $minutes = TimeEntry::parseDuration($data['duration']);
        if (! $minutes || $minutes > 24 * 60) {
            throw ValidationException::withMessages(['duration' => 'Enter the time as 1.5, 1:30, 90m or 1h 30m (up to 24 hours).']);
        }
        $this->checkTask($data['job_id'], $data['task_id'] ?? null);

        return [
            'job_id' => $data['job_id'], 'task_id' => $data['task_id'] ?? null, 'work_date' => $data['work_date'],
            'minutes' => $minutes, 'billable' => $request->boolean('billable'), 'note' => $data['note'] ?? null,
        ];
    }

    private function checkTask(string $jobId, $taskId): void
    {
        if ($taskId && ! ProjectTask::where('id', $taskId)->where('job_id', $jobId)->exists()) {
            throw ValidationException::withMessages(['task_id' => 'That task isn’t on this project.']);
        }
    }

    private function stopRunning(int $userId): ?TimeEntry
    {
        $e = TimeEntry::with(['task', 'project'])->where('user_id', $userId)->whereNotNull('running_since')->first();
        if (! $e) return null;
        $e->update(['minutes' => max(1, $e->totalMinutes()), 'running_since' => null]);
        return $e;
    }

    private function authorizeEntry(TimeEntry $entry): void
    {
        abort_unless($entry->user_id === auth()->id() || auth()->user()->isAdmin(), 403);
    }

    private function weekStart(?string $week): Carbon
    {
        try { $d = $week ? Carbon::parse($week, self::TZ) : now(self::TZ); } catch (\Throwable) { $d = now(self::TZ); }
        return $d->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    private function back(Request $request, string $msg)
    {
        return $request->filled('return') && str_starts_with($request->return, url('/'))
            ? redirect($request->return)->with('success', $msg)
            : back()->with('success', $msg);
    }

    /** Open projects with their open tasks, for the pickers. */
    private function projectOptions()
    {
        return Job::with(['client', 'tasks' => fn ($q) => $q->where('status', '!=', 'Done')])
            ->whereIn('job_status', Job::OPEN_STATUSES)->orderBy('job_title')->get();
    }
}
