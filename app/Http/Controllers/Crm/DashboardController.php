<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\Lead;
use App\Models\Quote;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The CRM dashboard (/luminii). Four KPI cards with trend lines, invoiced-by-month bars, a
 * collected-revenue area chart (week / month / year), a calendar of jobs, due invoices and new
 * leads, the most urgent open leads, a "next up" card, activity, open quotes and upcoming jobs.
 * Sums are done in PHP over small result sets, so it reads the same on SQLite and MySQL.
 */
class DashboardController extends Controller
{
    private const TZ = 'Africa/Johannesburg';

    public function index()
    {
        $now = now(self::TZ);

        // money: every non-cancelled invoice since five years ago (small table), and the paid ones
        $invoices = Invoice::query()
            ->where('status', '!=', 'Cancelled')
            ->where('invoice_date', '>=', $now->copy()->subYears(5)->startOfYear()->utc())
            ->get(['id', 'invoice_id', 'client_id', 'status', 'total_amount', 'balance', 'invoice_date', 'due_date', 'paid_at']);
        $paid = $invoices->where('status', 'Paid')->filter(fn ($i) => $i->paid_at);

        $kpis   = $this->kpis($now, $invoices, $paid);
        $income = $this->income($now, $invoices, $paid);
        $trend  = $this->trend($now, $paid);
        $cal    = $this->calendar($now);

        $openLeads = Lead::whereNotIn('status', ['Converted', 'Closed'])
            ->orderByRaw("CASE priority WHEN 'Urgent' THEN 0 WHEN 'High' THEN 1 WHEN 'Normal' THEN 2 WHEN 'Low' THEN 3 ELSE 4 END")
            ->orderBy('created_at', 'asc')
            ->limit(6)->get();

        $leadStatus = Lead::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $activity = ActivityLog::with('user')->latest()->limit(7)->get();

        $quotes = Quote::with('client')->whereIn('status', ['Draft', 'Sent'])->latest()->limit(5)->get();

        $jobs = Job::with('client')
            ->whereIn('job_status', ['New', 'Scheduled', 'InProgress'])
            ->orderByRaw('job_date_time is null, job_date_time asc')
            ->limit(5)->get();

        return view('crm.dashboard.index', [
            'now'        => $now,
            'greeting'   => $now->hour < 12 ? 'Good morning' : ($now->hour < 17 ? 'Good afternoon' : 'Good evening'),
            'kpis'       => $kpis,
            'income'     => $income,
            'trend'      => $trend,
            'cal'        => $cal,
            'openLeads'  => $openLeads,
            'leadStatus' => $leadStatus,
            'next'       => $this->nextUp($now, $invoices, $openLeads, $jobs),
            'activity'   => $activity,
            'quotes'     => $quotes,
            'jobs'       => $jobs,
        ]);
    }

    /** Four cards: collected this month, new leads, open quotes, money owed. Each with a trend line. */
    private function kpis(Carbon $now, Collection $invoices, Collection $paid): array
    {
        $month = fn (Carbon $d) => [$d->copy()->startOfMonth()->utc(), $d->copy()->endOfMonth()->utc()];
        [$ms, $me] = $month($now);
        [$ls, $le] = $month($now->copy()->subMonthNoOverflow());

        $sumPaid = fn ($s, $e) => (float) $paid->filter(fn ($i) => $i->paid_at->between($s, $e))->sum('total_amount');
        $collected = $sumPaid($ms, $me);
        $collectedLast = $sumPaid($ls, $le);

        // the last 10 weeks, oldest first, for the small trend lines
        $weeks = collect(range(9, 0))->map(fn ($w) => [
            $now->copy()->subWeeks($w)->startOfWeek()->utc(),
            $now->copy()->subWeeks($w)->endOfWeek()->utc(),
        ]);
        $leadDates = Lead::where('created_at', '>=', $weeks->first()[0])->pluck('created_at');
        $quoteRows = Quote::where('created_at', '>=', $weeks->first()[0])->get(['created_at', 'grand_total']);

        $leadsMonth = Lead::whereBetween('created_at', [$ms, $me])->count();
        $leadsLast  = Lead::whereBetween('created_at', [$ls, $le])->count();

        $open = Quote::whereIn('status', ['Draft', 'Sent']);
        $owed = $invoices->whereIn('status', ['Sent', 'PartiallyPaid', 'Overdue']);
        $overdue = $invoices->where('status', 'Overdue');

        return [
            [
                'label' => 'Collected this month', 'icon' => 'cash', 'href' => route('crm.invoices.index', ['status' => 'Paid']),
                'value' => $this->money($collected), 'sub' => $this->money($collectedLast) . ' last month',
                'trend' => $this->pct($collected, $collectedLast),
                'spark' => $weeks->map(fn ($w) => (float) $paid->filter(fn ($i) => $i->paid_at->between($w[0], $w[1]))->sum('total_amount'))->all(),
            ],
            [
                'label' => 'New leads', 'icon' => 'lead', 'href' => route('crm.leads.index'),
                'value' => (string) $leadsMonth, 'sub' => Lead::where('status', 'New')->count() . ' waiting for a reply',
                'trend' => $this->pct($leadsMonth, $leadsLast),
                'spark' => $weeks->map(fn ($w) => $leadDates->filter(fn ($d) => $d->between($w[0], $w[1]))->count())->all(),
            ],
            [
                'label' => 'Open quotes', 'icon' => 'quote', 'href' => route('crm.quotes.index'),
                'value' => $this->money((float) (clone $open)->sum('grand_total')), 'sub' => (clone $open)->count() . ' quotes in draft or sent',
                'trend' => null,
                'spark' => $weeks->map(fn ($w) => (float) $quoteRows->filter(fn ($q) => $q->created_at->between($w[0], $w[1]))->sum('grand_total'))->all(),
            ],
            [
                'label' => 'Owed to you', 'icon' => 'alert', 'href' => route('crm.invoices.index', ['status' => 'Overdue']),
                'value' => $this->money((float) $owed->sum('balance')),
                'sub'   => $overdue->count() ? $overdue->count() . ' overdue · ' . $this->money((float) $overdue->sum('balance')) : 'Nothing overdue',
                'alert' => $overdue->count() > 0,
                'trend' => null,
                'spark' => $weeks->map(fn ($w) => (float) $invoices->filter(fn ($i) => $i->invoice_date && $i->invoice_date->between($w[0], $w[1]))->sum('total_amount'))->all(),
            ],
        ];
    }

    /** Invoiced this year, the last five months as bars, and this month's collected vs invoiced. */
    private function income(Carbon $now, Collection $invoices, Collection $paid): array
    {
        $ytd = fn (Carbon $from, Carbon $to) => (float) $invoices
            ->filter(fn ($i) => $i->invoice_date && $i->invoice_date->between($from->copy()->utc(), $to->copy()->utc()))
            ->sum('total_amount');
        $thisYear = $ytd($now->copy()->startOfYear(), $now);
        $lastYear = $ytd($now->copy()->subYear()->startOfYear(), $now->copy()->subYear());

        $bars = collect(range(4, 0))->map(function ($m) use ($now, $invoices) {
            $d = $now->copy()->startOfMonth()->subMonthsNoOverflow($m);
            $v = (float) $invoices->filter(fn ($i) => $i->invoice_date
                && $i->invoice_date->between($d->copy()->utc(), $d->copy()->endOfMonth()->utc()))->sum('total_amount');
            return ['m' => $d->format('M'), 'v' => $v, 'now' => $m === 0];
        });
        $max = max(1, $bars->max('v'));
        $bars = $bars->values()->map(function ($b, $k) use ($bars, $max) {
            $prev = $k > 0 ? $bars[$k - 1]['v'] : null;
            return $b + ['h' => round($b['v'] / $max * 100, 1), 'pct' => $prev === null ? null : $this->pct($b['v'], $prev)];
        });

        $monthInvoiced = $bars->last()['v'];
        $monthCollected = (float) $paid->filter(fn ($i) => $i->paid_at->between($now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()))->sum('total_amount');

        return [
            'year'      => $now->year,
            'total'     => $thisYear,
            'change'    => $this->pct($thisYear, $lastYear),
            'bars'      => $bars->all(),
            'invoiced'  => $monthInvoiced,
            'collected' => $monthCollected,
            'progress'  => $monthInvoiced > 0 ? min(100, round($monthCollected / $monthInvoiced * 100)) : 0,
        ];
    }

    /** Collected revenue for the area chart: the last 12 weeks, 12 months and 5 years. */
    private function trend(Carbon $now, Collection $paid): array
    {
        $series = function (int $n, string $unit, string $fmt) use ($now, $paid) {
            $pts = [];
            for ($k = $n - 1; $k >= 0; $k--) {
                $s = match ($unit) {
                    'week'  => $now->copy()->startOfWeek()->subWeeks($k),
                    'month' => $now->copy()->startOfMonth()->subMonthsNoOverflow($k),
                    'year'  => $now->copy()->startOfYear()->subYears($k),
                };
                $e = match ($unit) {
                    'week'  => $s->copy()->endOfWeek(),
                    'month' => $s->copy()->endOfMonth(),
                    'year'  => $s->copy()->endOfYear(),
                };
                $pts[] = [
                    'l' => $s->format($fmt),
                    'v' => round((float) $paid->filter(fn ($i) => $i->paid_at->between($s->copy()->utc(), $e->copy()->utc()))->sum('total_amount'), 2),
                ];
            }
            return ['labels' => array_column($pts, 'l'), 'values' => array_column($pts, 'v'), 'total' => array_sum(array_column($pts, 'v'))];
        };

        return [
            'week'  => $series(12, 'week', 'd M'),
            'month' => $series(12, 'month', 'M'),
            'year'  => $series(5, 'year', 'Y'),
        ];
    }

    /** Calendar items from two months back to two ahead: jobs, invoices falling due, new leads. */
    private function calendar(Carbon $now): array
    {
        $from = $now->copy()->startOfMonth()->subMonthsNoOverflow(2);
        $to   = $now->copy()->endOfMonth()->addMonthsNoOverflow(2);
        $items = [];
        $add = function ($date, $type, $label, $url) use (&$items) {
            if (! $date) return;
            $items[Carbon::parse($date)->tz(self::TZ)->toDateString()][] = ['t' => $type, 'l' => $label, 'u' => $url];
        };

        Job::with('client')->whereBetween('job_date_time', [$from->copy()->utc(), $to->copy()->utc()])
            ->whereNotIn('job_status', ['Cancelled'])->get()
            ->each(fn ($j) => $add($j->job_date_time, 'job', $j->job_title . ($j->client ? ' · ' . $j->client->full_name : ''), route('crm.jobs.show', $j)));

        Invoice::with('client')->whereBetween('due_date', [$from->copy()->utc(), $to->copy()->utc()])
            ->whereNotIn('status', ['Paid', 'Cancelled'])->get()
            ->each(fn ($i) => $add($i->due_date, 'due', $i->invoice_id . ' due · ' . $this->money((float) $i->balance), route('crm.invoices.show', $i)));

        Lead::whereBetween('created_at', [$from->copy()->utc(), $to->copy()->utc()])->get()
            ->each(fn ($l) => $add($l->created_at, 'lead', 'Lead · ' . $l->name, route('crm.leads.show', $l)));

        return ['today' => $now->toDateString(), 'month' => $now->format('Y-m'), 'min' => $from->format('Y-m'), 'max' => $to->format('Y-m'), 'items' => $items];
    }

    /** The one thing to do next: an overdue invoice, an urgent or stale lead, a job today, or the next lead. */
    private function nextUp(Carbon $now, Collection $invoices, Collection $openLeads, Collection $jobs): ?array
    {
        $overdue = $invoices->where('status', 'Overdue')->sortBy('due_date')->first();
        if ($overdue) {
            $overdue->loadMissing('client');
            return [
                'kicker' => 'Overdue invoice', 'title' => 'Chase ' . $overdue->invoice_id,
                'a' => ['Client', $overdue->client->full_name ?? '—'], 'b' => ['Owed', $this->money((float) $overdue->balance)],
                'p' => 'It was due ' . $overdue->due_date->tz(self::TZ)->diffForHumans($now, ['parts' => 1]) . '. A friendly reminder with the payment link usually does it.',
                'due' => $overdue->due_date->tz(self::TZ)->format('d M'), 'dueL' => 'Was due',
                'url' => route('crm.invoices.show', $overdue), 'cta' => 'Open invoice',
            ];
        }

        $lead = $openLeads->first();
        if ($lead) {
            [$action] = LeadsController::nextAction($lead);
            $svc = collect($lead->services_interested)->filter()->implode(', ');
            return [
                'kicker' => $action, 'title' => $lead->name . ($lead->company ? ' · ' . $lead->company : ''),
                'a' => ['Status', $lead->status], 'b' => ['Interested in', $svc ?: '—'],
                'p' => $lead->message ? \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $lead->message), 140) : 'No message left.',
                'due' => $lead->created_at->tz(self::TZ)->diffForHumans($now, ['parts' => 1, 'syntax' => Carbon::DIFF_ABSOLUTE]), 'dueL' => 'Waiting',
                'url' => route('crm.leads.show', $lead), 'cta' => 'Open lead',
            ];
        }

        $job = $jobs->first(fn ($j) => $j->job_date_time);
        if ($job) {
            return [
                'kicker' => 'Next job', 'title' => $job->job_title,
                'a' => ['Client', $job->client->full_name ?? '—'], 'b' => ['Status', $job->job_status],
                'p' => \Illuminate\Support\Str::limit((string) $job->instructions, 140) ?: 'No instructions yet.',
                'due' => $job->job_date_time->tz(self::TZ)->format('H:i'), 'dueL' => $job->job_date_time->tz(self::TZ)->format('D d M'),
                'url' => route('crm.jobs.show', $job), 'cta' => 'Open job',
            ];
        }

        return null;
    }

    private function pct(float $now, float $before): ?float
    {
        if ($before <= 0) return $now > 0 ? 100.0 : null;
        return round(($now - $before) / $before * 100, 1);
    }

    private function money(float $v): string
    {
        return 'R ' . ($v >= 100000 ? number_format($v / 1000, 1) . 'k' : number_format($v, 0, '.', ' '));
    }
}
