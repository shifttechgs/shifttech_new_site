<?php

namespace App\Http\Controllers;

use App\Mail\ContactFormNotification;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * The free potential check (/potential-check): a few questions that show where a business
 * loses customers, a first read, and an optional free review. The questions, routes and
 * results live in config/potential-check.php; the page routes and scores in the browser
 * (check.js). A review request becomes a Lead like every other enquiry, with the answers
 * written out as its message, and sales gets the usual lead email.
 */
class PotentialCheckController extends Controller
{
    public function index()
    {
        return view('redesign.potential-check', ['check' => config('potential-check')]);
    }

    public function submit(Request $request): JsonResponse
    {
        $cfg = config('potential-check');

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'email'           => ['required', 'email', 'max:150'],
            'phone'           => ['nullable', 'string', 'max:20'],
            'company'         => ['nullable', 'string', 'max:100'],
            'result'          => ['required', 'string', 'in:' . implode(',', array_keys($cfg['results']))],
            'answers'         => ['required', 'array'],
            'answers.*'       => ['nullable'],
            'honeypot'        => ['nullable', 'max:0'],
            'form_start_time' => ['required', 'integer'],
        ], [
            'name.required'  => 'Please tell us your name.',
            'email.required' => 'Please enter your email address.',
            'email.email'    => 'Please enter a valid email address.',
        ]);

        // the same bot checks as the contact form: a filled honeypot, or a form sent within 3 seconds
        $taken = time() - (int) $data['form_start_time'];
        if (! empty($data['honeypot']) || $taken < 3 || $taken > 7200) {
            Log::warning('Potential check rejected as a likely bot', ['ip' => $request->ip(), 'taken' => $taken]);
            throw ValidationException::withMessages(['form_start_time' => 'Please try again in a moment.']);
        }

        $result  = $cfg['results'][$data['result']];
        $message = $this->writeUp($cfg, $data['answers'], $result);
        $sales   = config('mail.contact_to') ?: config('mail.from.address');

        try {
            $lead = Lead::create([
                'source'              => 'website',
                'name'                => $data['name'],
                'email'               => $data['email'],
                'phone'               => $data['phone'] ?? null,
                'company'             => $data['company'] ?? null,
                'services_interested' => [$result['service']],
                'message'             => $message,
                'status'              => 'New',
                'priority'            => 'Normal',
                'ip_address'          => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to save potential check', ['error' => $e->getMessage()]);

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
                'company'  => $data['company'] ?? null,
                'services' => [$result['service']],
                'message'  => $message,
            ];
            $cc = array_values(array_filter((array) config('mail.contact_cc', []), fn ($a) => strcasecmp($a, $sales) !== 0));
            ($cc ? Mail::to($sales)->cc($cc) : Mail::to($sales))
                ->send(new ContactFormNotification($formData, true, $lead, 'check'));
        } catch (\Throwable $e) {
            Log::error('Potential check email failed', ['error' => $e->getMessage()]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * The answers as plain lines for the lead and the email: the first read, then each question
     * the visitor answered with the labels they picked (looked up here from the config, so only
     * known options are written; free text is trimmed and capped).
     */
    private function writeUp(array $cfg, array $answers, array $result): string
    {
        $lines = ["Potential check, first read: {$result['word']} ({$result['side']})", ''];

        foreach ($cfg['steps'] as $key => $step) {
            if (! array_key_exists($key, $answers)) continue;
            $a = $answers[$key];

            if (in_array($step['type'], ['text', 'url'], true)) {
                $text = trim(mb_substr((string) $a, 0, $step['type'] === 'url' ? 200 : 1000));
                if ($text === '') continue;
            } else {
                $picked = array_values(array_intersect(array_keys($step['opts']), (array) $a));
                if (! $picked) continue;
                $text = implode(', ', array_map(fn ($k) => $step['opts'][$k]['l'], $picked));
            }

            $lines[] = $step['q'];
            $lines[] = '→ ' . $text;
            $lines[] = '';
        }

        return trim(implode("\n", $lines));
    }
}
