<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactFormRequest;
use App\Models\Lead;
use App\Models\BusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContactFormNotification;
use App\Services\Discovery\DiscoveryService;

class ContactsController extends Controller
{
    public function index()
    {
        // The enquiry form asks "What is it about?" with a short, fixed list of topics (as
        // eezyinn.de/en/contact does), not the CRM's full services list: business_services stays
        // for quoting inside the CRM. The chosen topic is saved on the lead as services_interested.
        $services = self::formServices();

        return view('redesign.contact', compact('services'));
    }

    /**
     * The topics the enquiry forms offer (the contact page's pills and the home page's dropdown);
     * both forms add "Not sure yet" after them.
     */
    public static function formServices(): array
    {
        return ['Visibility', 'Website', 'Online shop', 'Conversion', 'Strategy', 'Custom software'];
    }

    /**
     * The budget choices both enquiry forms offer, value => label. The value is what is stored on
     * the lead (a point inside the range); the label is what the visitor picked, which the lead
     * email shows back. '' is "Not sure yet".
     */
    public static function budgetOptions(): array
    {
        return [
            ''       => 'Not sure yet',
            '15000'  => 'Under R 25 000',
            '50000'  => 'R 25 000 to R 75 000',
            '150000' => 'R 75 000 to R 250 000',
            '400000' => 'R 250 000 to R 550 000',
            '550000' => 'R 550 000 or more',
        ];
    }

    /**
     * A lead notification to the sales inbox, with the addresses in mail.contact_cc copied in
     * (left out when one of them is the sales inbox itself, so it never gets the mail twice).
     */
    private static function toSales(string $salesEmail): \Illuminate\Mail\PendingMail
    {
        $cc = array_values(array_filter(
            (array) config('mail.contact_cc', []),
            fn ($a) => strcasecmp($a, $salesEmail) !== 0
        ));

        return $cc ? Mail::to($salesEmail)->cc($cc) : Mail::to($salesEmail);
    }

    public function submitForm(ContactFormRequest $request): JsonResponse
    {
        $data      = $request->validated();
        $adminEmail = config('mail.contact_to') ?: config('mail.from.address');

        // 1. Save to local CRM database
        try {
            $services   = $data['services'] ?? [];
            $submission = Lead::create([
                'source'              => 'website',
                'name'                => $data['name'],
                'email'               => $data['email'],
                'phone'               => $data['phone'] ?? null,
                'company'             => $data['company'] ?? null,
                'services_interested' => ! empty($services) ? $services : null,
                'message'             => $data['message'],
                'budget'              => $data['budget'] ?? null,
                'status'              => 'New',
                'priority'            => 'Normal',
                'ip_address'          => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            // The lead is the deliverable — if it did not persist, do not tell
            // the visitor we received it, or the enquiry is lost silently.
            Log::error('Failed to save contact form submission', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Sorry, we could not submit your request. Please email us at ' . $adminEmail . '.',
            ], 500);
        }

        // 2. Send admin email notification. Non-fatal: the lead is already in
        // the CRM, so a mail outage must not fail the visitor's submission.
        try {
            self::toSales($adminEmail)->send(new ContactFormNotification($data, true, $submission));
        } catch (\Throwable $e) {
            Log::error('Contact form email failed', ['error' => $e->getMessage()]);
        }

        // 3. Invite them to the discovery questionnaire (config/discovery.php, off by default).
        // Non-fatal for the same reason; staff can invite from the lead page.
        try {
            app(DiscoveryService::class)->inviteFromWebsite($submission);
        } catch (\Throwable $e) {
            Log::error('Discovery invitation failed', ['lead_id' => $submission->lead_id, 'error' => $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Thank you for your message! We will get back to you shortly.',
        ]);
    }

    /**
     * Hero quick-audit form — name + email, low-friction top-of-funnel
     * capture. Creates the same Lead record the full contact form does.
     */
    public function submitQuickAudit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150'],
            'honeypot' => ['nullable', 'max:0'],
        ]);

        $adminEmail = config('mail.contact_to') ?: config('mail.from.address');
        $formData = [
            'name'    => $data['name'],
            'email'   => $data['email'],
            'message' => 'Requested a free audit via the hero quick-audit form.',
        ];

        try {
            $submission = Lead::create([
                'source'     => 'website',
                'name'       => $formData['name'],
                'email'      => $formData['email'],
                'message'    => $formData['message'],
                'status'     => 'New',
                'priority'   => 'Normal',
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to save quick-audit submission', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Sorry, we could not submit your request. Please email us at ' . $adminEmail . '.',
            ], 500);
        }

        try {
            self::toSales($adminEmail)->send(new ContactFormNotification($formData, true, $submission, 'audit'));
        } catch (\Throwable $e) {
            Log::error('Quick-audit email failed', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => "Thanks! We'll be in touch shortly with your free audit.",
        ]);
    }
}
