<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    use HasPerPageSelector;

    /** What the business spends, newest first. */
    public function index(Request $request)
    {
        $query = Expense::with('category')->orderByDesc('expense_date')->orderByDesc('id');
        if ($search = trim((string) $request->get('q'))) {
            $query->where(fn ($q) => $q->where('description', 'like', "%$search%")->orWhere('vendor', 'like', "%$search%")->orWhere('expense_id', 'like', "%$search%"));
        }
        if ($cat = $request->get('category')) {
            $query->where('category_id', $cat);
        }
        $status = in_array($request->get('status'), ['repeat', 'none'], true) ? $request->get('status') : '';
        match ($status) { 'repeat' => $query->where('is_recurring', true), 'none' => $query->whereNull('receipt_path'), default => null };

        $now = now('Africa/Johannesburg');
        $sum = fn ($from, $to) => (float) Expense::whereBetween('expense_date', [$from, $to])->sum('amount');
        $repeat = Expense::where('is_recurring', true)->orderByDesc('expense_date')->get()->unique(fn ($e) => mb_strtolower($e->vendor ?: $e->description));

        return view('crm.expenses.index', [
            'expenses'   => $query->paginate($this->perPage($request))->withQueryString(),
            'categories' => ExpenseCategory::orderBy('name')->get(),
            'status'     => $status,
            'counts'     => ['' => Expense::count(), 'repeat' => Expense::where('is_recurring', true)->count(), 'none' => Expense::whereNull('receipt_path')->count()],
            'month'      => $sum($now->copy()->startOfMonth(), $now->copy()->endOfMonth()),
            'before'     => $sum($now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()),
            'year'       => $sum($now->copy()->startOfYear(), $now->copy()->endOfYear()),
            'monthly'    => $repeat->sum(fn ($e) => (float) $e->amount * match ($e->recurrence_type) { 'Weekly' => 52 / 12, 'Yearly' => 1 / 12, default => 1 }),
            'byCategory' => Expense::with('category')->whereBetween('expense_date', [$now->copy()->startOfYear(), $now->copy()->endOfYear()])->get()
                ->groupBy('category_id')->map(fn ($g) => ['name' => $g->first()->category?->name ?? 'No category', 'id' => $g->first()->category_id, 'value' => (float) $g->sum('amount')])->sortByDesc('value')->values(),
        ]);
    }

    public function create()
    {
        $categories = ExpenseCategory::orderBy('name')->get();
        return view('crm.expenses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'description'    => 'required|string|max:255',
            'vendor'         => 'nullable|string|max:255',
            'amount'         => 'required|numeric|min:0',
            'expense_date'   => 'required|date',
            'category_id'    => 'required|exists:expense_categories,id',
            'is_recurring'   => 'boolean',
            'recurrence_type'=> 'nullable|in:Weekly,Monthly,Yearly',
            'notes'          => 'nullable|string',
            'receipt'        => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('receipts', 'public');
        }

        $expense = Expense::create([
            'description'    => $data['description'],
            'vendor'         => $data['vendor'] ?? null,
            'amount'         => $data['amount'],
            'expense_date'   => $data['expense_date'],
            'category_id'    => $data['category_id'],
            'user_id'        => auth()->id(),
            'is_recurring'   => $request->boolean('is_recurring'),
            'recurrence_type'=> $data['recurrence_type'] ?? null,
            'notes'          => $data['notes'] ?? null,
            'receipt_path'   => $receiptPath,
        ]);

        ActivityLog::record('created', 'Expense', $expense->expense_id, "Expense '{$expense->description}' of R{$expense->amount} added");

        return redirect()->route('crm.expenses.index')->with('success', 'Expense added.');
    }

    public function edit(Expense $expense)
    {
        $categories = ExpenseCategory::orderBy('name')->get();
        return view('crm.expenses.edit', compact('expense', 'categories'));
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $request->validate([
            'description'    => 'required|string|max:255',
            'vendor'         => 'nullable|string|max:255',
            'amount'         => 'required|numeric|min:0',
            'expense_date'   => 'required|date',
            'category_id'    => 'required|exists:expense_categories,id',
            'is_recurring'   => 'boolean',
            'recurrence_type'=> 'nullable|in:Weekly,Monthly,Yearly',
            'notes'          => 'nullable|string',
            'receipt'        => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        if ($request->hasFile('receipt')) {
            if ($expense->receipt_path) {
                Storage::disk('public')->delete($expense->receipt_path);
            }
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }

        $expense->update($data + ['is_recurring' => $request->boolean('is_recurring'), 'user_id' => auth()->id()]);

        return redirect()->route('crm.expenses.index')->with('success', 'Changes saved.');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->receipt_path) {
            Storage::disk('public')->delete($expense->receipt_path);
        }
        $expense->delete();
        return redirect()->route('crm.expenses.index')->with('success', 'Expense deleted.');
    }
}

