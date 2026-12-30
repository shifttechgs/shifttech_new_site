<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\Quote;
use App\Support\Money;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    /** Money in and out over 3, 6 or 12 months. Totals are in rand; other currencies are named, never added in. */
    public function index(Request $request)
    {
        $count = ['3months' => 3, '12months' => 12][$request->get('period')] ?? 6;
        $now = now('Africa/Johannesburg');
        $from = $now->copy()->startOfMonth()->subMonths($count - 1)->toDateString();
        $to = $now->copy()->endOfMonth()->toDateString();
        $in = fn ($d) => $d && ($day = $d->toDateString()) >= $from && $day <= $to;

        $invoices = Invoice::with('client')->where('status', '!=', 'Cancelled')->get();
        [$rand, $foreign] = $invoices->partition(fn ($i) => ($i->currency ?: 'ZAR') === 'ZAR');
        $paid = $rand->where('status', 'Paid')->filter(fn ($i) => $in($i->paid_at));
        $spent = Expense::with('category')->whereBetween('expense_date', [$from, $to . ' 23:59:59'])->get();

        $months = [];
        for ($i = $count - 1; $i >= 0; $i--) {
            $m = $now->copy()->startOfMonth()->subMonths($i);
            $key = $m->format('Y-m');
            $months[] = [
                'label' => $m->format('M'), 'full' => $m->format('F Y'),
                'in'    => (float) $paid->filter(fn ($x) => $x->paid_at->format('Y-m') === $key)->sum('total_amount'),
                'out'   => (float) $spent->filter(fn ($x) => $x->expense_date->format('Y-m') === $key)->sum('amount'),
            ];
        }
        $quotes = Quote::get(['status', 'quote_date', 'created_at'])->filter(fn ($q) => $in($q->quote_date ?? $q->created_at));
        $answered = $quotes->whereIn('status', ['Accepted', 'Declined', 'Expired'])->count();

        return view('crm.reports.index', [
            'count'   => $count,
            'months'  => $months,
            'in'      => (float) $paid->sum('total_amount'),
            'out'     => (float) $spent->sum('amount'),
            'billed'  => (float) $rand->where('status', '!=', 'Draft')->filter(fn ($i) => $in($i->invoice_date))->sum('total_amount'),
            'owed'    => Money::mixed(Invoice::whereIn('status', ['Sent', 'PartiallyPaid', 'Overdue'])->get(), 'balance'),
            'late'    => Money::mixed(Invoice::late()->get(), 'balance'),
            'foreign' => Money::mixed($foreign->where('status', 'Paid')->filter(fn ($i) => $in($i->paid_at)), 'total_amount'),
            'undated' => $rand->where('status', 'Paid')->whereNull('paid_at')->count(),
            'clients' => $paid->groupBy('client_id')->map(fn ($g) => ['client' => $g->first()->client, 'value' => (float) $g->sum('total_amount'), 'n' => $g->count()])->sortByDesc('value')->take(8)->values(),
            'costs'   => $spent->groupBy('category_id')->map(fn ($g) => ['name' => $g->first()->category?->name ?? 'No category', 'value' => (float) $g->sum('amount')])->sortByDesc('value')->values(),
            'work'    => [
                'Quotes written'     => $quotes->count(),
                'Quotes accepted'    => $quotes->where('status', 'Accepted')->count() . ($answered ? ' of ' . $answered . ' answered' : ''),
                'Projects under way' => Job::whereIn('job_status', ['New', 'InProgress', 'Scheduled'])->count(),
                'Projects finished'  => Job::where('job_status', 'Completed')->count() . ' in total',
            ],
        ]);
    }
}
