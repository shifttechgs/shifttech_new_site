<?php

namespace App\Http\Controllers;

use App\Mail\ContactFormNotification;
use App\Models\AiVisibilityCheck;
use App\Models\Lead;
use App\Services\AiVisibility\SafeFetcher;
use App\Services\AiVisibility\SiteScanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * The free AI visibility check (/ai-visibility-check), phase 1 of
 * docs/AI-VISIBILITY-CHECKER-PLAN.md: no paid APIs.
 *
 * run() scans the visitor's homepage (SiteScanner, through SafeFetcher), saves the result and
 * returns it rendered, plus its share link. show() renders a saved result. speed() stores the
 * mobile PageSpeed score the visitor's browser fetched from Google. review() turns an optional
 * review request into a Lead, like the potential check, and emails sales.
 */
class AiVisibilityCheckController extends Controller
{
    public function index()
    {
        return view('redesign.ai-visibility-check', ['check' => null]);
    }

    public function show(AiVisibilityCheck $check)
    {
        return view('redesign.ai-visibility-check', ['check' => $check]);
    }

    public function run(Request $request, SiteScanner $scanner, SafeFetcher $fetcher): JsonResponse
    {
        $data = $request->validate([
            'url'             => ['required', 'string', 'max:200'],
            // optional: the visitor's corrections to what the check read from the site
            'name'            => ['nullable', 'string', 'max:150'],
            'service'         => ['nullable', 'string', 'max:100'],
            'area'            => ['nullable', 'string', 'max:100'],
            'honeypot'        => ['nullable', 'max:0'],
            'form_start_time' => ['required', 'integer'],
        ], [
            'url.required' => 'Please enter your website address.',
        ]);

        $this->guardBots($request, $data, 'AI visibility check');

        $url = trim($data['url']);
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }
        $vetted = $fetcher->vet($url);
        if (isset($vetted['error'])) {
            throw ValidationException::withMessages(['url' => $vetted['error']]);
        }

        $in = array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : null, [
            'name' => $data['name'] ?? null, 'service' => $data['service'] ?? null, 'area' => $data['area'] ?? null,
        ]), fn ($v) => $v !== null && $v !== '');
        $result = $scanner->scan($url, $in);
        if (! $result['ok']) {
            throw ValidationException::withMessages(['url' => $result['error']]);
        }

        $check = AiVisibilityCheck::create([
            'url'           => $result['url'],
            'domain'        => strtolower(preg_replace('/^www\./i', '', (string) parse_url($result['url'], PHP_URL_HOST))),
            'business_name' => $result['identity']['name']['value'],
            'service'       => $result['identity']['service']['value'],
            'area'          => $result['identity']['area']['value'],
            'result'        => $result,
            'score'         => $result['score'],
            'ip_address'    => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'id'      => $check->id,
            'link'    => route('ai-visibility-check.show', $check),
            'html'    => view('redesign.partials.aivis-result', ['check' => $check])->render(),
        ]);
    }

    public function speed(Request $request, AiVisibilityCheck $check): JsonResponse
    {
        $data = $request->validate(['score' => ['required', 'integer', 'min:0', 'max:100']]);

        // first measurement wins, so a result cannot be rewritten later
        if ($check->speed === null) {
            $check->update(['speed' => $data['score']]);
        }

        return response()->json(['success' => true]);
    }

    public function review(Request $request, AiVisibilityCheck $check): JsonResponse
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'email'           => ['required', 'email', 'max:150'],
            'phone'           => ['nullable', 'string', 'max:20'],
            'honeypot'        => ['nullable', 'max:0'],
            'form_start_time' => ['required', 'integer'],
        ], [
            'name.required'  => 'Please tell us your name.',
            'email.required' => 'Please enter your email address.',
            'email.email'    => 'Please enter a valid email address.',
        ]);

        $this->guardBots($request, $data, 'AI visibility review');

        $message = $this->writeUp($check);
        $sales = config('mail.contact_to') ?: config('mail.from.address');

        try {
            $lead = Lead::create([
                'source'              => 'website',
                'name'                => $data['name'],
                'email'               => $data['email'],
                'phone'               => $data['phone'] ?? null,
                'company'             => $check->label(),
                'services_interested' => ['Visibility'],
                'message'             => $message,
                'status'              => 'New',
                'priority'            => 'Normal',
                'ip_address'          => $request->ip(),
            ]);
            $check->update(['lead_id' => $lead->lead_id]);
        } catch (\Throwable $e) {
            Log::error('Failed to save AI visibility review request', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Sorry, we could not send that. Please email us at ' . $sales . '.',
            ], 500);
        }

        // non-fatal: the lead is saved, so a mail outage must not fail the visitor
        try {
            $formData = [
                'name'     => $data['name'],
                'email'    => $data['email'],
                'phone'    => $data['phone'] ?? null,
                'company'  => $check->label(),
                'services' => ['Visibility'],
                'message'  => $message,
            ];
            $cc = array_values(array_filter((array) config('mail.contact_cc', []), fn ($a) => strcasecmp($a, $sales) !== 0));
            ($cc ? Mail::to($sales)->cc($cc) : Mail::to($sales))
                ->send(new ContactFormNotification($formData, true, $lead, 'aivis'));
        } catch (\Throwable $e) {
            Log::error('AI visibility review email failed', ['error' => $e->getMessage()]);
        }

        return response()->json(['success' => true]);
    }

    /** the same bot checks as the contact form: a filled honeypot, or a form sent within 3 seconds */
    private function guardBots(Request $request, array $data, string $what): void
    {
        $taken = time() - (int) $data['form_start_time'];
        if (! empty($data['honeypot']) || $taken < 3 || $taken > 7200) {
            Log::warning("{$what} rejected as a likely bot", ['ip' => $request->ip(), 'taken' => $taken]);
            throw ValidationException::withMessages(['form_start_time' => 'Please try again in a moment.']);
        }
    }

    /** The result as plain lines for the lead and the email. */
    private function writeUp(AiVisibilityCheck $check): string
    {
        $cfg = config('ai-visibility-check');
        $r = $check->result;

        $lines = [
            'Asked for: a free fix plan (what to fix, in what order, and a fixed price)',
            "AI visibility check: {$check->score}/100",
            $check->label() . ', ' . ($check->service ?: 'service unclear') . ' in ' . ($check->area ?: 'area unclear'),
            $check->url,
            'Result: ' . route('ai-visibility-check.show', $check),
            '',
        ];
        if ($check->speed !== null) {
            $lines[] = "Mobile speed (PageSpeed): {$check->speed}/100";
            $lines[] = '';
        }

        foreach ($cfg['areas'] as $key => $area) {
            $lines[] = "{$area['t']}: " . ($r['areas'][$key] ?? 0) . '/100';
        }
        $lines[] = '';

        $lines[] = 'First fixes:';
        foreach (array_slice($r['fixes'] ?? [], 0, 3) as $i => $key) {
            $lines[] = ($i + 1) . '. ' . $cfg['checks'][$key]['label'] . ': ' . ($r['checks'][$key]['detail'] ?? '');
        }

        return implode("\n", $lines);
    }
}
