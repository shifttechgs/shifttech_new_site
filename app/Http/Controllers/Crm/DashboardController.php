<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Discovery;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\Lead;
use App\Models\ProjectMilestone;
use App\Models\Quote;
use App\Models\RecurringInvoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The CRM dashboard (/luminii).
 *   1. How the business is doing, by month, quarter or year: what came in, what is committed ahead
 *      (unpaid invoices by due date, plus recurring invoices to come), how that compares with the same
 *      point last time, and one decision to take. Month asks what to collect, quarter whether enough
 *      work is lined up, year how steady the income is.
 *   2. A ranked list of what to do next, the next 14 days, recurring clients, open leads and invoices.
 * Every total is in rand. Money in another currency is listed on its own, never added in.
 * Sums are done in PHP over small result sets, so it reads the same on SQLite and MySQL.
 */
class DashboardController extends Controller
{
    private const TZ = 'Africa/Johannesburg';
    private const OWED = ['Sent', 'PartiallyPaid', 'Overdue'];

    private Carbon $now;

    public function index()
    {
        $this->now = now(self::TZ);

        $all = Invoice::with('client')->where('status', '!=', 'Cancelled')->get();
        [$rand, $foreign] = $all->partition(fn ($i) => in_array($i->currency ?: 'ZAR', ['ZAR'], true));
        $schedules = RecurringInvoice::with('client')->whereIn('status', ['Active', 'Paused'])->notEnded()->get();
        $active = $schedules->where('status', 'Active')->values();
        $recurring = $this->recurring($schedules);

        return view('crm.dashboard.index', [
            'now'       => $this->now,
            'greeting'  => $this->now->hour < 12 ? 'Good morning' : ($this->now->hour < 17 ? 'Good afternoon' : 'Good evening'),
            'views'     => $this->views($rand, $foreign, $active, $recurring),
            'recurring' => $recurring,
            'quotesOut' => $this->mixed(Quote::where('status', 'Sent')->get(['grand_total', 'currency']), 'grand_total'),
            'todo'      => $this->todo($all, $active),
            'days'      => $this->days($all, $active),
            'stages'    => $this->stages(),
        ]);
    }

    /** The month, quarter and year views: chart, headline, key figures, invoices and the decision for each. */
    private function views(Collection $rand, Collection $foreign, Collection $schedules, array $recurring): array
    {
        $runs = $this->runs($schedules, $this->now->copy()->addYear()->endOfYear());
        $expenses = Expense::get(['amount', 'expense_date']);
        $leads = Lead::get(['status', 'created_at']);
        $views = [];
        foreach (['month' => [6, 3], 'quarter' => [4, 2], 'year' => [3, 1]] as $unit => [$back, $on]) {
            $points = $this->points($unit, $back, $on, $rand, $runs);
            $at = array_search(0, array_column($points, 'k'), true);
            $p = $points[$at];
            $in = fn ($date) => $date && $this->local($date)->between($p['from'], $p['to']);

            $billed = $rand->filter(fn ($i) => $in($i->invoice_date));
            $spent = (float) $expenses->filter(fn ($e) => $e->expense_date && Carbon::parse($e->expense_date->toDateString(), self::TZ)->between($p['from'], $p['to']))->sum('amount');
            $new = $leads->filter(fn ($l) => $in($l->created_at));
            $won = $new->where('status', 'Converted')->count();
            $owed = $rand->whereIn('status', self::OWED);
            $late = $owed->filter(fn ($i) => $this->isLate($i));

            $facts = [
                ['Invoiced', $this->money((float) $billed->where('status', '!=', 'Draft')->sum('total_amount')), null, route('crm.invoices.index'), false],
                ['Spent', $spent > 0 ? $this->money($spent) : 'None recorded', null, route('crm.expenses.index'), false],
            ];
            if ($spent > 0) {
                $kept = $p['in'] - $spent;
                $facts[] = ['Kept after costs', ($kept < 0 ? '-' : '') . $this->money(abs($kept)), null, route('crm.expenses.index'), $kept < 0];
            }
            $facts[] = ['New leads', (string) $new->count(), $won ? "{$won} won" : null, route('crm.leads.index'), false];
            $facts[] = ['Owed to you', $this->money((float) $owed->sum('balance')), $late->count() ? $late->count() . ' late' : null, route('crm.invoices.index'), $late->isNotEmpty()];
            foreach ($foreign->whereIn('status', self::OWED)->groupBy('currency') as $code => $rows) {
                $facts[] = ["Also owed in {$code}", $this->money((float) $rows->sum('balance'), $code), null, route('crm.invoices.index'), false];
            }

            $views[$unit] = [
                'title'    => ['month' => $p['name'], 'quarter' => 'This quarter', 'year' => (string) $this->now->year][$unit],
                'points'   => array_slice($points, 1), // the first is only there to compare with
                'top'      => $this->roundUp(max(array_map(fn ($m) => max($m['in'], $m['ahead']), array_slice($points, 1)))),
                'now'      => $p,
                'facts'    => $facts,
                'invoices' => $this->invoices($billed),
                'decision' => $this->decide($unit, $points, $at, $spent, (float) $late->sum('balance'), $rand->where('status', 'Draft'), $recurring, $leads->whereNotIn('status', ['Converted', 'Closed'])->count()),
            ];
        }

        return $views;
    }

    /** The chart's points for one unit, each with the two sentences the headline shows for it. */
    private function points(string $unit, int $back, int $on, Collection $invoices, Collection $runs): array
    {
        $paid = $invoices->where('status', 'Paid')->filter(fn ($i) => $i->paid_at);
        $owed = $invoices->whereIn('status', self::OWED);
        $current = $this->now->copy()->startOf($unit);
        $months = ['month' => 1, 'quarter' => 3, 'year' => 12][$unit];

        $out = [];
        for ($k = -$back - 1; $k <= $on; $k++) {
            $from = $current->copy()->addMonthsNoOverflow($k * $months);
            $to = $from->copy()->endOf($unit);
            $in = $k <= 0 ? (float) $paid->filter(fn ($i) => $this->local($i->paid_at)->between($from, $to))->sum('total_amount') : 0.0;

            // anything already late, or with no due date, is still expected: count it in the current one
            $open = $k < 0 ? 0.0 : (float) $owed->filter(function ($i) use ($k, $from, $to) {
                $due = $i->due_date ? $this->local($i->due_date) : null;
                return $k === 0 ? (! $due || $due->lte($to)) : ($due && $due->between($from, $to));
            })->sum('balance');
            $rec = $k < 0 ? 0.0 : (float) $runs->filter(fn ($r) => $r['date']->between($from, $to))->sum('amount');

            $name = ['month' => $from->format('F'), 'quarter' => $from->format('F') . ' to ' . $to->format('F'), 'year' => $from->format('Y')][$unit];
            $out[] = [
                'key'   => ['month' => $from->format('Y-m'), 'quarter' => $from->format('Y') . '-Q' . $from->quarter, 'year' => $from->format('Y')][$unit],
                'short' => ['month' => $from->format('M'), 'quarter' => $from->format('M') . '-' . $to->format('M'), 'year' => $from->format('Y')][$unit],
                'k' => $k, 'name' => $name, 'from' => $from, 'to' => $to, 'in' => $in, 'open' => $open, 'rec' => $rec, 'ahead' => $open + $rec,
            ];
        }
        foreach ($out as $n => $m) {
            $before = $out[$n - 1] ?? null;
            if ($m['k'] === 0) { // compare with the same point last time, not with a finished period
                $cut = $before['from']->copy()->addSeconds((int) abs($this->now->diffInSeconds($m['from'])))->min($before['to']);
                $before['in'] = (float) $paid->filter(fn ($i) => $this->local($i->paid_at)->between($before['from'], $cut))->sum('total_amount');
            }
            [$out[$n]['a'], $out[$n]['b']] = $before ? $this->sentence($unit, $m, $before) : ['', ''];
        }

        return $out;
    }

    /** One decision per view: [what the figures say, what to do about it, where, is it a warning]. */
    private function decide(string $unit, array $points, int $at, float $spent, float $late, Collection $drafts, array $recurring, int $leads): array
    {
        $p = $points[$at];
        $next = $points[$at + 1];
        $when = ['month' => $next['name'], 'quarter' => 'next quarter', 'year' => $next['name']][$unit];
        $past = array_filter(array_column(array_slice($points, max(0, $at - 3), 3), 'in')); // up to three finished ones that had income
        $usual = $past ? array_sum($past) / count($past) : 0.0;
        $work = $leads ? ['Work your ' . ($leads === 1 ? 'open lead' : "{$leads} open leads"), route('crm.pipeline')] : ['Add a new lead', route('crm.leads.create')];

        if ($spent > 0 && $p['in'] <= 0) { // the gap is income, not spending
            return ['Nothing has come in to cover ' . $this->money($spent) . ' of costs.', ...($drafts->isNotEmpty() ? ['Send your draft invoices', route('crm.invoices.index', ['status' => 'Draft'])] : $work), true];
        }
        if ($spent > $p['in']) {
            return [$this->money($spent - $p['in']) . ' more went out than came in.', 'Check your spending', route('crm.expenses.index'), true];
        }
        if ($unit === 'month' && $late > 0) {
            return [$this->money($late) . ' is late. Collect it before chasing new work.', 'See invoices', route('crm.invoices.index'), true];
        }
        if ($unit === 'month' && $drafts->isNotEmpty()) {
            return [$this->mixed($drafts, 'total_amount') . ' is written up but not sent.', 'Send the drafts', route('crm.invoices.index', ['status' => 'Draft']), true];
        }
        if ($unit === 'year') {
            $soFar = $p['in'] / max(1, $this->now->month);
            if ($recurring['month'] <= 0) {
                return ['No recurring income yet: each month starts at zero.', 'Offer clients a care plan', route('crm.clients.index'), true];
            }
            if ($soFar > 0) {
                $share = (int) round($recurring['month'] / $soFar * 100);
                return $share < 40
                    ? ["Recurring clients cover {$share}% of a usual month.", 'Offer more clients a care plan', route('crm.clients.index'), true]
                    : ['Recurring clients cover ' . ($share >= 100 ? 'all' : "{$share}%") . ' of a usual month.', 'See recurring clients', route('crm.recurring.index'), false];
            }
        }
        if ($next['ahead'] <= 0) {
            return ["Nothing is lined up for {$when} yet.", ...$work, true];
        }
        if ($usual > 0 && $next['ahead'] < $usual / 2) {
            return ['Only ' . $this->money($next['ahead']) . " is lined up for {$when}. You usually collect " . $this->money($usual) . '.', ...$work, true];
        }

        return [$this->money($next['ahead']) . " is already lined up for {$when}.", 'Open the pipeline', route('crm.pipeline'), false];
    }

    /** A round top for the chart's scale: 42 300 becomes 50 000. */
    private function roundUp(float $v): float
    {
        if ($v <= 0) return 1000;
        $p = 10 ** floor(log10($v));
        foreach ([1, 2, 3, 4, 5, 6, 8, 10] as $n) if ($v <= $n * $p) return $n * $p;

        return 10 * $p;
    }

    /** A set of rand invoices by where they stand. */
    private function invoices(Collection $rows): array
    {
        $owed = $rows->whereIn('status', self::OWED);
        $late = $owed->filter(fn ($i) => $this->isLate($i));

        return [
            'paid'    => (float) $rows->where('status', 'Paid')->sum('total_amount') + $owed->sum(fn ($i) => max(0, $i->total_amount - $i->balance)),
            'waiting' => (float) $owed->diff($late)->sum('balance'),
            'late'    => (float) $late->sum('balance'),
            'draft'   => (float) $rows->where('status', 'Draft')->sum('total_amount'),
        ];
    }

    private function sentence(string $unit, array $m, array $before): array
    {
        $gap = $m['in'] - $before['in'];
        $by = $this->money(abs($gap)) . ($gap > 0 ? ' more' : ' less');

        if ($m['k'] > 0) {
            $when = ($unit === 'quarter' ? 'from ' : 'in ') . $m['name'];
            $parts = array_filter([
                $m['rec'] > 0 ? $this->money($m['rec']) . ' recurring' : null,
                $m['open'] > 0 ? $this->money($m['open']) . ' invoiced' : null,
            ]);

            return $m['ahead'] > 0
                ? [$this->money($m['ahead']) . " is due {$when}.", ucfirst(implode(' and ', $parts)) . '.']
                : ["Nothing is lined up {$when}.", 'New work or a recurring client would change that.'];
        }
        if ($m['k'] === 0) {
            $now = 'this ' . ($unit === 'month' ? $m['name'] : $unit);

            return [
                $m['in'] > 0 ? $this->money($m['in']) . " has come in {$now}." : "Nothing has come in yet {$now}.",
                $gap == 0.0 ? "The same as this point last {$unit}." : "{$by} than at this point last {$unit}.",
            ];
        }
        $when = ($unit === 'quarter' ? 'from ' : 'during ') . $m['name'];

        return [
            $m['in'] > 0 ? $this->money($m['in']) . " came in {$when}." : "Nothing came in {$when}.",
            $gap == 0.0 ? "The same as {$before['name']}." : "{$by} than {$before['name']}.",
        ];
    }

    /** Dates each recurring schedule will invoice on, from today until $until. A date already missed counts as today. */
    private function runs(Collection $schedules, Carbon $until): Collection
    {
        $today = $this->now->copy()->startOfDay();
        $runs = collect();
        foreach ($schedules as $s) {
            $next = $s->next_invoice_date ? Carbon::parse($s->next_invoice_date->toDateString(), self::TZ) : $today->copy();
            $first = $next->lt($today) ? $today->copy() : $next;
            $end = $s->end_date ? Carbon::parse($s->end_date->toDateString(), self::TZ) : null;
            for ($n = 0; $n < 110; $n++) {
                $d = match ($s->frequency) {
                    'Weekly'    => $first->copy()->addWeeks($n),
                    'Quarterly' => $first->copy()->addMonthsNoOverflow($n * 3),
                    'Annually'  => $first->copy()->addYearsNoOverflow($n),
                    default     => $first->copy()->addMonthsNoOverflow($n),
                };
                if ($d->gt($until) || ($end && $d->gt($end))) break;
                $runs->push(['date' => $d, 'amount' => (float) $s->total_amount, 'schedule' => $s]);
            }
        }

        return $runs;
    }

    /** Active recurring clients: what they bring in per month (weekly, quarterly and yearly spread out). */
    private function recurring(Collection $schedules): array
    {
        $active = $schedules->where('status', 'Active');
        $empty = $active->filter(fn ($s) => (float) $s->total_amount <= 0);
        $clients = $active->diff($empty)->groupBy('client_id')->map(fn ($r) => [
            'name'  => $this->clientName($r->first()->client),
            'value' => $r->sum(fn ($x) => $x->monthlyValue()),
            'next'  => $r->pluck('next_invoice_date')->filter()->min(),
        ])->sortByDesc('value')->values();
        $month = $clients->sum('value');

        return [
            'month'   => $month,
            'year'    => $month * 12,
            'count'   => $clients->count(),
            'clients' => $clients->take(5)->map(fn ($c) => $c + ['share' => $month > 0 ? round($c['value'] / $month * 100, 2) : 0, 'late' => $c['next'] && $c['next']->toDateString() < $this->now->toDateString()])->all(),
            'more'    => max(0, $clients->count() - 5),
            'empty'   => $empty->map(fn ($s) => ['name' => $this->clientName($s->client), 'url' => route('crm.recurring.edit', $s)])->values()->all(),
            'paused'  => $schedules->where('status', 'Paused')->sum(fn ($x) => $x->monthlyValue()),
        ];
    }

    /** What to do next, most urgent first. Each: [rank, what, detail, figure, url, is it late]. */
    private function todo(Collection $invoices, Collection $schedules): array
    {
        $items = collect();
        $add = fn (float $rank, string $what, string $detail, string $figure, string $url, bool $late = false) => $items->push(compact('rank', 'what', 'detail', 'figure', 'url', 'late'));
        $today = $this->now->toDateString();

        foreach ($invoices->whereIn('status', self::OWED)->filter(fn ($i) => $this->isLate($i))->sortBy('due_date')->values() as $n => $i) {
            $add(1 + $n / 100, 'Chase ' . $this->clientName($i->client) . ' for payment', "{$i->invoice_id}, " . $this->ago($i->due_date, 'due'), $this->money((float) $i->balance, $i->currency), route('crm.invoices.show', $i), true);
        }

        $leads = Lead::whereNotIn('status', ['Converted', 'Closed'])->orderBy('created_at')->get();
        foreach ($leads as $n => $l) {
            $tone = LeadsController::nextAction($l)[1];
            $rank = ['danger' => 2, 'warning' => 4][$tone] ?? 7;
            $order = ['Urgent' => 0, 'High' => .1, 'Normal' => .2, 'Low' => .3][$l->priority] ?? .2;
            $what = match ($l->status) {
                'New'           => "Reply to {$l->name}",
                'Contacted'     => "Follow up with {$l->name}",
                'Qualified'     => "Send {$l->name} a proposal",
                default         => "Ask {$l->name} for a decision",
            };
            $wants = $l->company ?: collect($l->services_interested)->filter()->first();
            $add($rank + $order + $n / 10000, $what, $wants ?: ($l->status === 'New' ? 'New enquiry' : "{$l->status} lead"), $l->created_at->diffForHumans(null, true), route('crm.leads.show', $l), $tone === 'danger');
        }

        $missed = $schedules->filter(fn ($s) => $s->next_invoice_date && $s->next_invoice_date->toDateString() < $today);
        if ($missed->isNotEmpty()) {
            $n = $missed->count();
            $add(3, 'Create ' . ($n === 1 ? 'a missed recurring invoice' : "{$n} missed recurring invoices"), 'Should have gone out from ' . $missed->min('next_invoice_date')->format('j F'), $missed->sum('total_amount') > 0 ? $this->money((float) $missed->sum('total_amount')) : '', route('crm.recurring.index'), true);
        }
        foreach ($schedules->filter(fn ($s) => (float) $s->total_amount <= 0) as $s) {
            $add(2.9, 'Set the amount for ' . $this->clientName($s->client), 'Their recurring invoice is saved as R 0', '', route('crm.recurring.edit', $s), true);
        }

        $drafts = $invoices->where('status', 'Draft');
        if ($drafts->isNotEmpty()) {
            $n = $drafts->count();
            $add(5, 'Send ' . ($n === 1 ? 'a draft invoice' : "{$n} draft invoices"), 'Clients have not seen ' . ($n === 1 ? 'it' : 'them') . ' yet', $this->mixed($drafts, 'total_amount'), route('crm.invoices.index', ['status' => 'Draft']));
        }

        if (auth()->user()?->can('discovery') && $n = Discovery::visibleTo(auth()->user())->where('status', 'Completed')->count()) {
            $add(3.5, $n === 1 ? 'Review a finished discovery' : "Review {$n} finished discoveries", 'Read the report before the call', '', route('crm.discovery.index'));
        }

        foreach (ProjectMilestone::with('project')->whereNotIn('status', ['Done', 'SignedOff'])->whereNotNull('due_date')->whereDate('due_date', '<=', $this->now->copy()->addDays(7)->toDateString())
            ->whereHas('project', fn ($q) => $q->whereIn('job_status', Job::OPEN_STATUSES))->orderBy('due_date')->limit(4)->get() as $n => $m) {
            $late = $m->due_date->toDateString() < $today;
            $add(($late ? 2.5 : 4.5) + $n / 100, "Finish {$m->title}", $m->project->job_title, $m->due_date->format('j M'), route('crm.projects.show', [$m->project, 'tab' => 'milestones']), $late);
        }

        $quotes = Quote::where('status', 'Draft')->get(['grand_total', 'currency']);
        if ($quotes->isNotEmpty()) {
            $n = $quotes->count();
            $add(6, 'Finish ' . ($n === 1 ? 'a draft quote' : "{$n} draft quotes"), 'Not sent to the client yet', $this->mixed($quotes, 'grand_total'), route('crm.quotes.index', ['status' => 'Draft']));
        }

        $items = $items->sortBy('rank')->values();

        return ['items' => $items->take(5)->all(), 'more' => max(0, $items->count() - 5)];
    }

    /** The next 14 days: recurring invoices, payments due, milestones and launches. */
    private function days(Collection $invoices, Collection $schedules): array
    {
        $from = $this->now->copy()->startOfDay();
        $to = $from->copy()->addDays(13)->endOfDay();
        $items = [];
        $add = function (string $date, string $what, string $detail, string $url) use (&$items) {
            $items[$date][] = compact('what', 'detail', 'url');
        };

        foreach ($this->runs($schedules, $to) as $r) {
            $add($r['date']->toDateString(), 'Invoice ' . $this->clientName($r['schedule']->client), $r['amount'] > 0 ? $this->money($r['amount']) : 'No amount set', route('crm.recurring.index'));
        }
        foreach ($invoices->whereIn('status', self::OWED)->filter(fn ($i) => $i->due_date && $this->local($i->due_date)->between($from, $to)) as $i) {
            $add($this->local($i->due_date)->toDateString(), 'Payment due from ' . $this->clientName($i->client), $this->money((float) $i->balance, $i->currency), route('crm.invoices.show', $i));
        }
        $span = [$from->toDateString(), $to->toDateString() . ' 23:59:59'];
        foreach (ProjectMilestone::with('project')->whereBetween('due_date', $span)->whereNotIn('status', ['Done', 'SignedOff'])->whereHas('project', fn ($q) => $q->where('job_status', '!=', 'Cancelled'))->get() as $m) {
            $add($m->due_date->toDateString(), $m->title, $m->project->job_title, route('crm.projects.show', [$m->project, 'tab' => 'milestones']));
        }
        foreach (Job::whereBetween('target_date', $span)->whereIn('job_status', Job::OPEN_STATUSES)->get() as $p) {
            $add($p->target_date->toDateString(), 'Launch ' . $p->job_title, 'Target date', route('crm.projects.show', $p));
        }

        $days = [];
        for ($k = 0; $k < 14; $k++) {
            $d = $from->copy()->addDays($k);
            $days[] = ['date' => $d, 'items' => $items[$d->toDateString()] ?? []];
        }

        return $days;
    }

    private function stages(): array
    {
        $n = Lead::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $rows = collect(['New' => 'New', 'Contacted' => 'Contacted', 'Qualified' => 'Qualified', 'Proposal Sent' => 'Proposal sent'])
            ->map(fn ($label, $s) => ['label' => $label, 'n' => (int) ($n[$s] ?? 0), 'url' => route('crm.leads.index', ['status' => $s])]);

        return ['rows' => $rows->values()->all(), 'max' => max(1, $rows->max('n')), 'won' => (int) ($n['Converted'] ?? 0)];
    }

    private function isLate($invoice): bool
    {
        return $invoice->status === 'Overdue' || ($invoice->due_date && $this->local($invoice->due_date)->toDateString() < $this->now->toDateString());
    }

    private function ago($date, string $verb): string
    {
        return $date ? "{$verb} " . $this->local($date)->format('j F') : 'overdue';
    }

    private function local($date): Carbon
    {
        return $date->copy()->tz(self::TZ);
    }

    private function clientName($client): string
    {
        return $client ? ($client->company ?: $client->full_name) : 'a removed client';
    }

    /** A total per currency: "R 12 000", or "R 12 000 and USD 400". */
    private function mixed(Collection $rows, string $column): string
    {
        return $rows->groupBy(fn ($r) => $r->currency ?: 'ZAR')->sortKeysDesc()->map(fn ($r, $code) => $this->money((float) $r->sum($column), $code))->implode(' and ');
    }

    private function money(float $v, ?string $currency = 'ZAR'): string
    {
        return (in_array($currency, [null, '', 'ZAR'], true) ? 'R' : $currency) . "\u{00A0}" . $this->digits($v);
    }

    private function digits(float $v): string
    {
        return number_format($v, 0, '.', "\u{00A0}");
    }
}
