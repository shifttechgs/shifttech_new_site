@include('crm.recurring.form', ['r' => new \App\Models\RecurringInvoice(['status' => 'Active', 'frequency' => 'Monthly', 'start_date' => now('Africa/Johannesburg')->toDateString()])])
