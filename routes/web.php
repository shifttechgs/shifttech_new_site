<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContactsController;
use App\Http\Controllers\AgencyController;
use App\Http\Controllers\WorkController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\ClientHubController;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\QuotePdfController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CrmSessionController;


// The home page: the v2 redesign (docs/redesign/v2/). The old home page is kept in
// resources/views/welcome.blade.php, so switching back is this one line.
Route::view('/', 'redesign.home')->name('home');

// the prototype's old address, for anything still pointing at it
Route::redirect('/redesign/home', '/', 301);
// sitemap.xml, robots.txt and llms.txt live in routes/public.php: they are
// stateless and registered outside the web group so crawlers do not open a
// session on every fetch.
Route::get('/contact',[ContactsController::class, 'index'])->name('contact.page');

// Contact form with anti-spam protection (rate limiting: 3 submissions per hour)
Route::post('/contact/submit',[ContactsController::class, 'submitForm'])
    ->middleware(\App\Http\Middleware\ThrottleContactForm::class)
    ->name('contact.submit');

// Hero quick-audit form — single email field, shares the same rate limit bucket
Route::post('/contact/quick-audit',[ContactsController::class, 'submitQuickAudit'])
    ->middleware(\App\Http\Middleware\ThrottleContactForm::class)
    ->name('contact.quick-audit');
// the free potential check: a few questions, a first read, an optional free review (same rate limit as the forms)
Route::get('/potential-check',[\App\Http\Controllers\PotentialCheckController::class, 'index'])->name('potential-check');
Route::post('/potential-check/submit',[\App\Http\Controllers\PotentialCheckController::class, 'submit'])
    ->middleware(\App\Http\Middleware\ThrottleContactForm::class)
    ->name('potential-check.submit');
// the free AI visibility check: scans the visitor's homepage (10 scans an hour per IP), a share
// link to the saved result, the browser's PageSpeed score, an optional review (form rate limit)
Route::get('/ai-visibility-check',[\App\Http\Controllers\AiVisibilityCheckController::class, 'index'])->name('ai-visibility-check');
Route::post('/ai-visibility-check/run',[\App\Http\Controllers\AiVisibilityCheckController::class, 'run'])
    ->middleware('throttle:10,60')
    ->name('ai-visibility-check.run');
Route::get('/ai-visibility-check/{check}',[\App\Http\Controllers\AiVisibilityCheckController::class, 'show'])
    ->whereUuid('check')->name('ai-visibility-check.show');
Route::post('/ai-visibility-check/{check}/speed',[\App\Http\Controllers\AiVisibilityCheckController::class, 'speed'])
    ->whereUuid('check')->middleware('throttle:20,60')->name('ai-visibility-check.speed');
Route::post('/ai-visibility-check/{check}/review',[\App\Http\Controllers\AiVisibilityCheckController::class, 'review'])
    ->whereUuid('check')->middleware(\App\Http\Middleware\ThrottleContactForm::class)
    ->name('ai-visibility-check.review');
Route::view('/privacy', 'redesign.privacy')->name('privacy');
Route::redirect('/privacy-policy', '/privacy', 301);
Route::view('/legal', 'redesign.legal')->name('legal');
Route::redirect('/terms', '/legal', 301);
Route::get('/agency',[AgencyController::class, 'index'])->name('agency.page');
// The previous site had /about, and it is still indexed. 301 rather than 404
// so whatever equity it holds lands on the page that replaced it.
Route::redirect('/about', '/agency', 301);
Route::get('/work',[WorkController::class, 'index'])->name('work.page');
Route::get('/work/{slug}',[WorkController::class, 'show'])->name('work.show');
Route::get('/blog',[BlogController::class, 'index'])->name('blog.page');
Route::get('/blog/{post}',[BlogController::class, 'show'])->name('blog.show');

// Services Routes
Route::get('/services',[ServicesController::class, 'index'])->name('services.index');
Route::get('/services/web-design',[ServicesController::class, 'webDesign'])->name('services.web-design');
Route::get('/services/custom-software-development',[ServicesController::class, 'customSoftware'])->name('services.custom-software-development');
Route::get('/services/ai-visibility',[ServicesController::class, 'aiVisibility'])->name('services.ai-visibility');
Route::get('/services/strategy-workshops',[ServicesController::class, 'strategyWorkshops'])->name('services.strategy-workshops');
// retired service pages (the previous design): moved for good to the nearest current page
Route::permanentRedirect('/services/web-application-development', '/services/custom-software-development');
Route::permanentRedirect('/services/mobile-app-development', '/services/custom-software-development');
Route::permanentRedirect('/services/devops-cloud', '/services/custom-software-development');
Route::permanentRedirect('/services/ai', '/services');

// ─── Client discovery (public, by invitation; docs/discovery) ───────────────
// throttle names keep each limit separate; /discovery/{token} is last so it can't catch the others
Route::prefix('discovery')->name('discovery.')->middleware(\App\Http\Middleware\PrivatePage::class)->controller(\App\Http\Controllers\DiscoveryController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::middleware('throttle:120,1,disc-w')->group(function () {
        Route::post('/start', 'start')->name('start');
        Route::post('/save', 'save')->name('save');
        Route::post('/review', 'review')->name('review');
        Route::post('/submit', 'submit')->name('submit');
    });
    Route::get('/{token}', 'open')->middleware('throttle:30,1,disc-o')->name('open');
});

// ─── Client Hub (public, token-based — no login required) ───────────────────
Route::prefix('client-hub')->name('client-hub.')->middleware(\App\Http\Middleware\NoIndex::class)->group(function () {
    Route::get('/quote/{token}',           [ClientHubController::class, 'viewQuote'])->name('quote');
    Route::post('/quote/{token}/accept',   [ClientHubController::class, 'acceptQuote'])->name('quote.accept');
    Route::post('/quote/{token}/decline',  [ClientHubController::class, 'declineQuote'])->name('quote.decline');
    Route::post('/quote/{token}/comment',  [ClientHubController::class, 'postComment'])->name('quote.comment');
    Route::get('/invoice/{token}',         [ClientHubController::class, 'viewInvoice'])->name('invoice');
    Route::get('/invoice/{token}/pay',     [ClientHubController::class, 'paypalCheckout'])->name('payment.checkout');
    Route::get('/invoice/{token}/success', [ClientHubController::class, 'paypalSuccess'])->name('payment.success');
});

// ─── PayPal Webhook (exclude CSRF) ───────────────────────────────────────────
Route::post('/webhooks/paypal', [ClientHubController::class, 'paypalWebhook'])
    ->name('paypal.webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// ─── Invoice PDF download (CRM users) ────────────────────────────────────────
Route::get('/useluminii/pdf/invoice/{invoiceId}', [InvoicePdfController::class, 'download'])
    ->middleware(['auth'])
    ->name('invoice.pdf');

Route::get('/useluminii/pdf/quote/{quoteId}', [QuotePdfController::class, 'download'])
    ->middleware(['auth'])
    ->name('quote.pdf');

Route::get('/useluminii/pdf/quote/{quoteId}/preview', [QuotePdfController::class, 'preview'])
    ->middleware(['auth'])
    ->name('quote.pdf.preview');

// ─── Luminii CRM — Blade SaaS UI ────────────────────────────────────────────
Route::prefix('luminii')->name('crm.')->middleware(['auth', \App\Http\Middleware\ActiveStaff::class])->group(function () {

    // Dashboard
    Route::get('/', [\App\Http\Controllers\Crm\DashboardController::class, 'index'])->name('dashboard');

    // Clients
    Route::resource('clients', \App\Http\Controllers\Crm\ClientController::class)->names('clients');

    // Client Requests
    Route::resource('requests', \App\Http\Controllers\Crm\RequestController::class)->names('requests')->parameters(['requests' => 'clientRequest']);
    Route::post('requests/{clientRequest}/convert', [\App\Http\Controllers\Crm\RequestController::class, 'convertToQuote'])->name('requests.convert');

    // Leads (App\Models\Lead: website and manual); create before {lead}
    Route::get('leads', [\App\Http\Controllers\Crm\LeadsController::class, 'index'])->name('leads.index');
    Route::get('leads/create', [\App\Http\Controllers\Crm\LeadsController::class, 'create'])->name('leads.create');
    Route::post('leads', [\App\Http\Controllers\Crm\LeadsController::class, 'store'])->name('leads.store');
    Route::get('leads/{lead}', [\App\Http\Controllers\Crm\LeadsController::class, 'show'])->name('leads.show');
    Route::patch('leads/{lead}', [\App\Http\Controllers\Crm\LeadsController::class, 'update'])->name('leads.update');
    Route::post('leads/{lead}/convert', [\App\Http\Controllers\Crm\LeadsController::class, 'convert'])->name('leads.convert');
    Route::delete('leads/{lead}', [\App\Http\Controllers\Crm\LeadsController::class, 'destroy'])->name('leads.destroy');

    // Discovery (docs/discovery): only roles in config discovery.roles
    Route::prefix('discovery')->name('discovery.')->middleware('can:discovery')->controller(\App\Http\Controllers\Crm\DiscoveryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{discovery}', 'show')->name('show');
        Route::patch('{discovery}', 'update')->name('update');
        Route::post('{discovery}/{action}', 'act')->name('act');
    });

    // Pipeline
    Route::get('pipeline', [\App\Http\Controllers\Crm\PipelineController::class, 'index'])->name('pipeline');
    Route::post('pipeline/{lead}/move', [\App\Http\Controllers\Crm\PipelineController::class, 'move'])->name('pipeline.move');

    // Quotes
    Route::resource('quotes', \App\Http\Controllers\Crm\QuoteController::class)->names('quotes');
    Route::post('quotes/{quote}/send', [\App\Http\Controllers\Crm\QuoteController::class, 'send'])->name('quotes.send');
    Route::post('quotes/{quote}/convert-to-job', [\App\Http\Controllers\Crm\QuoteController::class, 'convertToJob'])->name('quotes.convert-to-job');
    // Smart quote helpers (AJAX)
    Route::get('quotes/ajax/client-requests', [\App\Http\Controllers\Crm\QuoteController::class, 'clientRequests'])->name('quotes.ajax.requests');
    Route::get('quotes/ajax/services', [\App\Http\Controllers\Crm\QuoteController::class, 'services'])->name('quotes.ajax.services');

    // Projects (Agency OS phase 1). Stored in crm_jobs; {job} binds by job_id (PRJ-… or older JOB-…).
    Route::resource('projects', \App\Http\Controllers\Crm\ProjectController::class)->parameters(['projects' => 'job'])->names('projects');
    Route::prefix('projects/{job}')->name('projects.')->controller(\App\Http\Controllers\Crm\ProjectController::class)->group(function () {
        Route::post('status', 'status')->name('status');
        Route::post('milestones', 'storeMilestone')->name('milestones.store');
        Route::patch('milestones/{milestone}', 'updateMilestone')->name('milestones.update');
        Route::post('milestones/{milestone}/sign-off', 'signOffMilestone')->name('milestones.sign-off');
        Route::post('milestones/{milestone}/invoice', 'invoiceMilestone')->name('milestones.invoice');
        Route::delete('milestones/{milestone}', 'destroyMilestone')->name('milestones.destroy');
        Route::post('tasks', 'storeTask')->name('tasks.store');
        Route::patch('tasks/{task}', 'updateTask')->name('tasks.update');
        Route::post('tasks/{task}/move', 'moveTask')->name('tasks.move');
        Route::delete('tasks/{task}', 'destroyTask')->name('tasks.destroy');
        Route::post('members', 'storeMember')->name('members.store');
        Route::delete('members/{member}', 'destroyMember')->name('members.destroy');
        Route::post('invoice-hours', 'invoiceHours')->name('invoice-hours');
    });
    // Time tracking (Agency OS phase 2)
    Route::prefix('time')->name('time.')->controller(\App\Http\Controllers\Crm\TimeController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('start', 'start')->name('start');
        Route::post('stop', 'stop')->name('stop');
        Route::get('team', 'team')->name('team');
        Route::patch('rates/{user}', 'rates')->name('rates');
        Route::patch('{entry}', 'update')->name('update');
        Route::delete('{entry}', 'destroy')->name('destroy');
    });
    // invoice the whole scope (the project's line items), as jobs could
    Route::post('projects/{job}/create-invoice', [\App\Http\Controllers\Crm\JobController::class, 'createInvoice'])->name('projects.create-invoice');

    // old Job links land on the project
    Route::get('jobs', fn () => redirect()->route('crm.projects.index', request()->query(), 301));
    Route::get('jobs/create', fn () => redirect()->route('crm.projects.create', request()->query(), 301));
    Route::get('jobs/{job}', fn (\App\Models\Job $job) => redirect()->route('crm.projects.show', $job, 301));
    Route::get('jobs/{job}/edit', fn (\App\Models\Job $job) => redirect()->route('crm.projects.edit', $job, 301));

    // Job Calendar
    Route::get('calendar', [\App\Http\Controllers\Crm\CalendarController::class, 'index'])->name('calendar');
    Route::post('calendar/schedule', [\App\Http\Controllers\Crm\CalendarController::class, 'schedule'])->name('calendar.schedule');
    Route::get('calendar/events', [\App\Http\Controllers\Crm\CalendarController::class, 'events'])->name('calendar.events');

    // Invoices
    Route::resource('invoices', \App\Http\Controllers\Crm\InvoiceController::class)->names('invoices');
    Route::post('invoices/{invoice}/send', [\App\Http\Controllers\Crm\InvoiceController::class, 'send'])->name('invoices.send');
    Route::post('invoices/{invoice}/payment', [\App\Http\Controllers\Crm\InvoiceController::class, 'recordPayment'])->name('invoices.payment');

    // Expenses
    Route::resource('expenses', \App\Http\Controllers\Crm\ExpenseController::class)->names('expenses');

    // Recurring Invoices
    // the controller takes $recurringInvoice: name the URL parameter to match, or Laravel hands it an
    // empty record and show/edit/update/delete all fail
    Route::resource('recurring', \App\Http\Controllers\Crm\RecurringInvoiceController::class)->names('recurring')
        ->parameters(['recurring' => 'recurringInvoice']);
    Route::post('recurring/{recurringInvoice}/generate', [\App\Http\Controllers\Crm\RecurringInvoiceController::class, 'generate'])->name('recurring.generate');

    // Reports
    Route::get('reports', [\App\Http\Controllers\Crm\ReportsController::class, 'index'])->name('reports');

    // Notifications
    Route::get('notifications', [\App\Http\Controllers\Crm\NotificationsController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [\App\Http\Controllers\Crm\NotificationsController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [\App\Http\Controllers\Crm\NotificationsController::class, 'readAll'])->name('notifications.read-all');

    // Settings
    Route::get('settings', [\App\Http\Controllers\Crm\SettingsController::class, 'index'])->name('settings')->middleware('can:settings');
    Route::post('settings', [\App\Http\Controllers\Crm\SettingsController::class, 'update'])->name('settings.update')->middleware('can:settings');

    // Business Services
    Route::resource('services', \App\Http\Controllers\Crm\BusinessServiceController::class)->names('services');

    // Team Members and Users: admins only (app/Policies)
    Route::resource('team', \App\Http\Controllers\Crm\TeamController::class)->names('team')->parameters(['team' => 'teamMember'])->except('show')
        ->middlewareFor(['index', 'create', 'store'], 'can:create,' . \App\Models\TeamMember::class)
        ->middlewareFor(['edit', 'update'], 'can:update,teamMember')->middlewareFor('destroy', 'can:delete,teamMember');
    Route::post('team/{teamMember}/invite', [\App\Http\Controllers\Crm\TeamController::class, 'resendInvite'])->name('team.invite')->middleware('can:update,teamMember');

    // Users
    Route::resource('users', \App\Http\Controllers\Crm\UserController::class)->names('users')
        ->middlewareFor(['index', 'create', 'store'], 'can:create,' . \App\Models\User::class)
        ->middlewareFor(['show', 'edit', 'update'], 'can:update,user')->middlewareFor('destroy', 'can:delete,user');
});

// CRM login redirect
Route::get('/luminii/login', [CrmSessionController::class, 'login'])->name('crm.login');

Route::post('/logout', [CrmSessionController::class, 'logout'])->name('logout');


