<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BusinessClient;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Job;
use App\Models\ProjectMember;
use App\Models\ProjectMilestone;
use App\Models\ProjectTask;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Projects (Agency OS phase 1). Stored in crm_jobs (see Job), so invoices, quotes and reports
 * keep their links. A project has milestones (what it delivers and bills), a task board and a team.
 */
class ProjectController extends Controller
{
    // ── Projects ────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $view = $request->get('view', 'open');   // open | done | all
        $query = Job::with(['client', 'lead', 'milestones', 'tasks', 'members.user'])
            ->when($view === 'open', fn ($q) => $q->whereIn('job_status', Job::OPEN_STATUSES))
            ->when($view === 'done', fn ($q) => $q->whereNotIn('job_status', Job::OPEN_STATUSES))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%' . trim($request->q) . '%';
                $q->where(fn ($w) => $w->where('job_title', 'like', $t)->orWhere('job_id', 'like', $t)
                    ->orWhereHas('client', fn ($c) => $c->where('company', 'like', $t)->orWhere('firstname', 'like', $t)->orWhere('lastname', 'like', $t)));
            })
            ->when($request->filled('type'), fn ($q) => $q->where('project_type', $request->type))
            ->orderByRaw("CASE job_status WHEN 'InProgress' THEN 0 WHEN 'UAT' THEN 1 WHEN 'Scheduled' THEN 2 WHEN 'New' THEN 3 WHEN 'OnHold' THEN 4 ELSE 5 END")
            ->orderByRaw('target_date is null, target_date asc')
            ->orderByDesc('created_at');

        $projects = $query->get();
        $open = Job::with(['milestones', 'tasks'])->whereIn('job_status', Job::OPEN_STATUSES)->get();
        $health = $open->map(fn ($p) => $p->health()['tone'])->countBy();
        $today = now('Africa/Johannesburg')->startOfDay();

        return view('crm.projects.index', [
            'projects' => $projects,
            'view'     => $view,
            'stats'    => [
                'open'      => $open->count(),
                'at_risk'   => (int) ($health['amber'] ?? 0) + (int) ($health['red'] ?? 0),
                'value'     => (float) $open->sum('budget_amount'),
                'due_30'    => \App\Models\ProjectMilestone::whereIn('job_id', $open->pluck('job_id'))
                    ->whereNotIn('status', ['Done', 'SignedOff'])
                    ->whereBetween('due_date', [$today, $today->copy()->addDays(30)])->count(),
            ],
            'counts'   => [
                'open' => $open->count(),
                'done' => Job::whereNotIn('job_status', Job::OPEN_STATUSES)->count(),
                'all'  => Job::count(),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $quote = $request->filled('quote') ? Quote::where('quote_id', $request->quote)->first() : null;
        return view('crm.projects.form', $this->formData(new Job([
            'client_id'     => $request->get('client_id', $quote?->client_id),
            'job_title'     => $quote?->job_title,
            'quote_id'      => $quote?->quote_id,
            'project_type'  => 'Build',
            'pricing_model' => 'Fixed',
            'budget_amount' => $quote?->grand_total,
            'start_date'    => now('Africa/Johannesburg')->toDateString(),
            'project_lead_id' => auth()->id(),
            'job_status'    => 'New',
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['user_id'] = auth()->id();
        $data['scheduled_status'] = 'Unscheduled';
        $data['assigned_status'] = 'Unassigned';
        $project = Job::create($data);

        if ($project->project_lead_id) {
            ProjectMember::firstOrCreate(['job_id' => $project->job_id, 'user_id' => $project->project_lead_id], ['role' => 'Project lead']);
        }
        // a project from a quote starts with its line items as the scope
        if ($project->quote_id && ($quote = Quote::with('items')->where('quote_id', $project->quote_id)->first())) {
            foreach ($quote->items as $item) {
                $project->items()->create($item->only(['description', 'quantity', 'unit_price', 'line_total', 'sort_order']) + ['tax_rate' => $item->tax_rate ?? 0]);
            }
        }

        return redirect()->route('crm.projects.show', $project)->with('success', 'Project created. Add its milestones next.');
    }

    public function show(Request $request, Job $job)
    {
        $job->load(['client', 'lead', 'quote', 'items', 'invoices', 'milestones.invoice', 'tasks.assignee', 'tasks.milestone', 'members.user', 'timeEntries.user', 'timeEntries.task']);
        $history = ActivityLog::with('user')->where(fn ($q) => $q->where('entity_type', 'Job')->where('entity_id', $job->job_id))
            ->latest()->limit(15)->get();

        return view('crm.projects.show', [
            'p'       => $job,
            'tab'     => in_array($request->get('tab'), ['overview', 'board', 'milestones', 'time', 'team'], true) ? $request->get('tab') : 'overview',
            'budget'  => $job->budgetStats(),
            'running' => \App\Models\TimeEntry::where('user_id', auth()->id())->whereNotNull('running_since')->first(),
            'health'  => $job->health(),
            'progress'=> $job->progress(),
            'users'   => User::orderBy('name')->get(['id', 'name', 'email']),
            'history' => $history,
        ]);
    }

    public function edit(Job $job)
    {
        return view('crm.projects.form', $this->formData($job));
    }

    public function update(Request $request, Job $job)
    {
        $data = $this->validated($request, $job);
        $was = $job->job_status;
        if (($data['job_status'] ?? $was) === 'Completed' && ! $job->launched_at) $data['launched_at'] = now();
        $job->update($data);

        if ($job->project_lead_id) {
            ProjectMember::firstOrCreate(['job_id' => $job->job_id, 'user_id' => $job->project_lead_id], ['role' => 'Project lead']);
        }

        return redirect()->route('crm.projects.show', $job)->with('success', 'Project saved.');
    }

    /** Status only (from the project header). */
    public function status(Request $request, Job $job)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Job::STATUSES))]]);
        $was = $job->job_status;
        if ($was === $data['status']) return back();
        $job->update(['job_status' => $data['status']] + ($data['status'] === 'Completed' && ! $job->launched_at ? ['launched_at' => now()] : []));

        return back()->with('success', 'Status: ' . $job->status_label . '.');
    }

    public function destroy(Job $job)
    {
        $job->delete();   // soft delete
        ActivityLog::record('deleted', 'Job', $job->job_id, "Project removed: {$job->job_title}");
        return redirect()->route('crm.projects.index')->with('success', 'Project removed.');
    }

    /**
     * Time & materials: a draft invoice for the billable hours not yet invoiced, one line per person,
     * at their rate on this project. A capped project stops at the cap.
     */
    public function invoiceHours(Job $job)
    {
        $entries = \App\Models\TimeEntry::with('user')->where('job_id', $job->job_id)
            ->where('billable', true)->whereNull('invoice_id')->whereNull('running_since')->get();
        if ($entries->isEmpty()) return back()->with('error', 'There are no billable hours left to invoice.');

        $rates = ProjectMember::where('job_id', $job->job_id)->pluck('bill_rate', 'user_id');
        $lines = $entries->groupBy('user_id')->map(function ($g) use ($rates) {
            $u = $g->first()->user;
            $hours = round($g->sum('minutes') / 60, 2);
            $rate = (float) ($rates[$u->id] ?? $u->bill_rate ?? 0);
            return ['name' => $u->name, 'hours' => $hours, 'rate' => $rate, 'total' => round($hours * $rate, 2)];
        })->values();
        if ($lines->contains(fn ($l) => $l['rate'] <= 0)) {
            return back()->with('error', 'Set a bill rate for everyone who logged time (Team tab, or Time → Team) before invoicing hours.');
        }

        $from = $entries->min('work_date'); $to = $entries->max('work_date');
        $invoice = Invoice::create([
            'client_id' => $job->client_id, 'job_id' => $job->job_id, 'invoice_type' => 'project', 'created_by' => auth()->id(),
            'invoice_date' => now(), 'due_date' => Invoice::dueDateFrom(), 'status' => 'Draft',
            'sub_total' => 0, 'total_tax' => 0, 'total_amount' => 0, 'discount' => 0, 'deposit_paid' => 0, 'balance' => 0,
            'payment_method' => 'EFT',
            'client_message' => "Time on {$job->job_title}, " . $from->format('d M') . ' – ' . $to->format('d M Y') . '.',
        ]);
        foreach ($lines as $i => $l) {
            InvoiceItem::create(['invoice_id' => $invoice->invoice_id, 'description' => "{$job->job_title}: {$l['name']}, {$l['hours']} h",
                'quantity' => $l['hours'], 'unit_price' => $l['rate'], 'line_total' => $l['total'], 'sort_order' => $i]);
        }
        $invoice->refresh()->load('items');
        if ($job->pricing_model === 'Capped' && $job->budget_amount) {
            $before = (float) Invoice::where('job_id', $job->job_id)->where('id', '!=', $invoice->id)->where('status', '!=', 'Cancelled')->sum('total_amount');
            $room = max(0, (float) $job->budget_amount - $before);
            $sum = (float) $invoice->items->sum('line_total');
            if ($sum > $room) $invoice->discount = round($sum - $room, 2);
        }
        $invoice->recalculateTotals();
        \App\Models\TimeEntry::whereIn('id', $entries->pluck('id'))->update(['invoice_id' => $invoice->invoice_id]);

        ActivityLog::record('created', 'Invoice', $invoice->invoice_id, 'Invoice for ' . $lines->sum('hours') . " hours on {$job->job_id}");
        return redirect()->route('crm.invoices.show', $invoice)->with('success', 'Draft invoice for ' . $lines->sum('hours') . ' hours. Check it and send it.'
            . ($invoice->discount > 0 ? ' The cap reduced it by R ' . number_format((float) $invoice->discount, 0, '.', ' ') . '.' : ''));
    }

    // ── Milestones ──────────────────────────────────────────────────────────

    public function storeMilestone(Request $request, Job $job)
    {
        $data = $this->milestoneData($request);
        $data['sort_order'] = (int) $job->milestones()->max('sort_order') + 1;
        $m = $job->milestones()->create($data);
        ActivityLog::record('created', 'Job', $job->job_id, "Milestone added: {$m->title}");
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'milestones'])->with('success', 'Milestone added.');
    }

    public function updateMilestone(Request $request, Job $job, ProjectMilestone $milestone)
    {
        abort_unless($milestone->job_id === $job->job_id, 404);
        $data = $this->milestoneData($request);
        $was = $milestone->status;
        $milestone->update($data);
        if ($was !== $milestone->status) {
            ActivityLog::record('updated', 'Job', $job->job_id, "Milestone “{$milestone->title}”: " . (ProjectMilestone::STATUSES[$was] ?? $was) . ' → ' . $milestone->status_label);
        }
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'milestones'])->with('success', 'Milestone saved.');
    }

    public function signOffMilestone(Request $request, Job $job, ProjectMilestone $milestone)
    {
        abort_unless($milestone->job_id === $job->job_id, 404);
        $data = $request->validate(['signed_off_by' => 'required|string|max:191']);
        $milestone->update(['status' => 'SignedOff', 'signed_off_by' => $data['signed_off_by'], 'signed_off_at' => now()]);
        ActivityLog::record('updated', 'Job', $job->job_id, "Milestone “{$milestone->title}” signed off by {$data['signed_off_by']}");
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'milestones'])->with('success', 'Milestone signed off.');
    }

    /** A draft invoice for one milestone's amount, linked to the project and the milestone. */
    public function invoiceMilestone(Job $job, ProjectMilestone $milestone)
    {
        abort_unless($milestone->job_id === $job->job_id, 404);
        if ($milestone->invoice_id && $milestone->invoice) {
            return redirect()->route('crm.invoices.show', $milestone->invoice)->with('info', 'This milestone already has an invoice.');
        }
        if ($milestone->amount <= 0) {
            return back()->with('error', 'Give the milestone an amount before invoicing it.');
        }

        $invoice = Invoice::create([
            'client_id'      => $job->client_id,
            'job_id'         => $job->job_id,
            'invoice_type'   => 'project',
            'created_by'     => auth()->id(),
            'invoice_date'   => now(),
            'due_date'       => Invoice::dueDateFrom(),
            'status'         => 'Draft',
            'sub_total'      => 0, 'total_tax' => 0, 'total_amount' => 0, 'discount' => 0,
            'deposit_paid'   => 0, 'balance' => 0,
            'payment_method' => 'EFT',
            'client_message' => "Milestone: {$milestone->title} ({$job->job_title}).",
        ]);
        InvoiceItem::create([
            'invoice_id'  => $invoice->invoice_id,
            'description' => "{$job->job_title}: {$milestone->title}",
            'quantity'    => 1,
            'unit_price'  => $milestone->amount,
            'line_total'  => $milestone->amount,
            'sort_order'  => 0,
        ]);
        $invoice->refresh()->load('items');
        $invoice->recalculateTotals();
        $milestone->update(['invoice_id' => $invoice->invoice_id]);

        ActivityLog::record('created', 'Invoice', $invoice->invoice_id, "Invoice for milestone “{$milestone->title}” on {$job->job_id}");
        return redirect()->route('crm.invoices.show', $invoice)->with('success', 'Draft invoice created for this milestone. Check it and send it.');
    }

    public function destroyMilestone(Job $job, ProjectMilestone $milestone)
    {
        abort_unless($milestone->job_id === $job->job_id, 404);
        ProjectTask::where('milestone_id', $milestone->id)->update(['milestone_id' => null]);
        $milestone->delete();
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'milestones'])->with('success', 'Milestone removed.');
    }

    // ── Tasks ───────────────────────────────────────────────────────────────

    public function storeTask(Request $request, Job $job)
    {
        $data = $this->taskData($request, $job);
        $data['sort_order'] = (int) $job->tasks()->max('sort_order') + 1;
        $job->tasks()->create($data);
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'board'])->with('success', 'Task added.');
    }

    public function updateTask(Request $request, Job $job, ProjectTask $task)
    {
        abort_unless($task->job_id === $job->job_id, 404);
        $task->update($this->taskData($request, $job));
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'board'])->with('success', 'Task saved.');
    }

    /** Drag and drop on the board (JSON). */
    public function moveTask(Request $request, Job $job, ProjectTask $task)
    {
        abort_unless($task->job_id === $job->job_id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(ProjectTask::STATUSES))]]);
        $task->update(['status' => $data['status']]);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => $task->status, 'progress' => $job->fresh()->progress()]);
        }
        return back();
    }

    public function destroyTask(Job $job, ProjectTask $task)
    {
        abort_unless($task->job_id === $job->job_id, 404);
        $task->delete();
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'board'])->with('success', 'Task removed.');
    }

    // ── Team ────────────────────────────────────────────────────────────────

    public function storeMember(Request $request, Job $job)
    {
        $data = $request->validate([
            'user_id'   => 'required|exists:users,id',
            'role'      => 'nullable|string|max:60',
            'bill_rate' => 'nullable|numeric|min:0',
        ]);
        ProjectMember::updateOrCreate(['job_id' => $job->job_id, 'user_id' => $data['user_id']], ['role' => $data['role'], 'bill_rate' => $data['bill_rate']]);
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'team'])->with('success', 'Team updated.');
    }

    public function destroyMember(Job $job, ProjectMember $member)
    {
        abort_unless($member->job_id === $job->job_id, 404);
        $member->delete();
        return redirect()->route('crm.projects.show', [$job, 'tab' => 'team'])->with('success', 'Removed from the team.');
    }

    // ── helpers ─────────────────────────────────────────────────────────────

    private function formData(Job $job): array
    {
        return [
            'p'       => $job,
            'clients' => BusinessClient::orderBy('company')->orderBy('firstname')->get()
                ->mapWithKeys(fn ($c) => [$c->client_id => ($c->company ? "{$c->company} — " : '') . "{$c->firstname} {$c->lastname}"]),
            'quotes'  => Quote::with('client')->latest()->limit(100)->get(),
            'users'   => User::orderBy('name')->get(['id', 'name']),
        ];
    }

    private function validated(Request $request, ?Job $job = null): array
    {
        $data = $request->validate([
            'job_title'       => 'required|string|max:191',
            'client_id'       => 'required|exists:business_clients,client_id',
            'quote_id'        => 'nullable|exists:quotes,quote_id',
            'project_type'    => ['required', Rule::in(Job::TYPES)],
            'pricing_model'   => ['required', Rule::in(array_keys(Job::PRICING))],
            'job_status'      => ['required', Rule::in(array_keys(Job::STATUSES))],
            'budget_amount'   => 'nullable|numeric|min:0',
            'budget_hours'    => 'nullable|numeric|min:0',
            'start_date'      => 'nullable|date',
            'target_date'     => 'nullable|date|after_or_equal:start_date',
            'project_lead_id' => 'nullable|exists:users,id',
            'instructions'    => 'nullable|string|max:10000',
            'repo_url'        => 'nullable|url|max:255',
            'staging_url'     => 'nullable|url|max:255',
            'live_url'        => 'nullable|url|max:255',
        ], [
            'target_date.after_or_equal' => 'The target launch can’t be before the start date.',
        ]);
        return $data;
    }

    private function milestoneData(Request $request): array
    {
        $data = $request->validate([
            'title'       => 'required|string|max:191',
            'description' => 'nullable|string|max:5000',
            'due_date'    => 'nullable|date',
            'amount'      => 'nullable|numeric|min:0',
            'status'      => ['required', Rule::in(array_keys(ProjectMilestone::STATUSES))],
        ]);
        $data['amount'] = $data['amount'] ?? 0;
        return $data;
    }

    private function taskData(Request $request, Job $job): array
    {
        $data = $request->validate([
            'title'          => 'required|string|max:191',
            'description'    => 'nullable|string|max:5000',
            'status'         => ['required', Rule::in(array_keys(ProjectTask::STATUSES))],
            'priority'       => ['required', Rule::in(ProjectTask::PRIORITIES)],
            'milestone_id'   => ['nullable', Rule::exists('project_milestones', 'id')->where('job_id', $job->job_id)],
            'assignee_id'    => 'nullable|exists:users,id',
            'estimate_hours' => 'nullable|numeric|min:0|max:999',
            'due_date'       => 'nullable|date',
        ]);
        return $data;
    }
}
