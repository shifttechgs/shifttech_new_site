<?php

namespace App\View\Components\Crm;

use App\Models\BusinessClient;
use App\Models\ClientRequest;
use App\Models\Lead;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\Notification;
use App\Models\Quote;
use Illuminate\View\Component;

class Layout extends Component
{
    public int $leadsCount;
    public int $newRequestsCount;
    public int $newLeadsCount;
    public int $overdueInvoicesCount;
    public int $draftQuotesCount;
    public int $activeJobsCount;
    public int $unreadNotifications;
    public ?\App\Models\TimeEntry $runningTimer = null;

    public function __construct(
        public string $title = 'Dashboard',
    ) {
        $this->leadsCount           = BusinessClient::where('client_type', 'Lead')->count();
        $this->newRequestsCount     = ClientRequest::whereIn('status', ['New', 'InReview'])->count();
        $this->newLeadsCount        = Lead::whereIn('status', ['New', 'Contacted'])->count();
        $this->overdueInvoicesCount = Invoice::where('status', 'Overdue')->count();
        $this->draftQuotesCount     = Quote::where('status', 'Draft')->count();
        $this->activeJobsCount      = Job::whereIn('job_status', ['Scheduled', 'InProgress', 'UAT'])->count();
        $this->runningTimer = auth()->check()
            ? \App\Models\TimeEntry::with(['project', 'task'])->where('user_id', auth()->id())->whereNotNull('running_since')->first()
            : null;
        $this->unreadNotifications  = auth()->check()
            ? Notification::where('user_id', auth()->id())->where('is_read', false)->count()
            : 0;
    }

    public function render()
    {
        return view('components.crm.layout');
    }
}
