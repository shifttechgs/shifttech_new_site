@include('crm.expenses.form', ['e' => new \App\Models\Expense(['expense_date' => now('Africa/Johannesburg')->toDateString()])])
