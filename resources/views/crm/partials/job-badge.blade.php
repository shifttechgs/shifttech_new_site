@php
// project status (stored in job_status) with its on-screen wording
$label = \App\Models\Job::STATUSES[$status] ?? $status;
$tone = [
    'New' => 'gray', 'Scheduled' => 'info', 'InProgress' => 'primary', 'UAT' => 'warning',
    'OnHold' => 'warning', 'Completed' => 'success', 'Cancelled' => 'danger',
][$status] ?? 'gray';
@endphp
<span class="lx-pill lx-pill--{{ $tone }}">{{ $label }}</span>
