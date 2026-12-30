<?php

namespace App\Http\Controllers;

use App\Models\Discovery;
use App\Services\Discovery\DiscoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The client's side of discovery. The emailed link (/discovery/{token}) is swapped for a session and
 * a clean address (/discovery), so the token does not stay in the address bar. Opening it changes
 * nothing, because email scanners open links too: it starts when the client presses the button.
 */
class DiscoveryController extends Controller
{
    public function __construct(private DiscoveryService $service) {}

    public function open(Request $request, string $token)
    {
        $d = DiscoveryService::byToken($token);
        if (! $d) return $this->state('invalid', null, 404);
        if ($d->linkState() === 'revoked') return $this->state('revoked', null, 410);
        if ($d->linkState() === 'expired') return $this->state('expired', null, 410);

        $request->session()->put('discovery', ['id' => $d->id, 'token' => substr($d->token_hash, 0, 16)]);

        return redirect()->route('discovery.show');
    }

    public function show(Request $request)
    {
        $d = $this->current($request);
        if (! $d) return $this->state('session', null, 404);
        if (($s = $d->linkState()) !== 'open') return $this->state($s, $d, $s === 'completed' ? 200 : 410);

        $q = $d->questionnaire();
        $lead = $d->channel === 'website' ? $d->lead : null;
        $budget = $lead?->budget ? (ContactsController::budgetOptions()[(string) (int) $lead->budget] ?? null) : null;

        return view('discovery.show', [
            'd'     => $d,
            'q'     => $q,
            // what they already told us on the contact form
            'known' => array_filter([
                'recent' => $lead?->message ? 'You told us: “' . \Illuminate\Support\Str::limit($lead->message, 400) . '”' : null,
                'budget' => $budget ? "In your enquiry you picked “{$budget}”." : null,
            ]),
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        return $this->with($request, function (Discovery $d) {
            $this->service->start($d);

            return ['ok' => true];
        });
    }

    public function save(Request $request): JsonResponse
    {
        $in = $request->validate(['screen' => 'required|string|max:40', 'answers' => 'present|array|max:20', 'complete' => 'boolean']);

        return $this->with($request, fn (Discovery $d) => $this->service->save($d, $in['screen'], $in['answers'], (bool) ($in['complete'] ?? false)));
    }

    public function review(Request $request): JsonResponse
    {
        return $this->with($request, function (Discovery $d) {
            $q = $d->questionnaire();

            return ['items' => collect($q->transcript($q->relevant($d->answers ?? [])))->map(fn ($x) => collect($x)->only('screen', 'section', 'question', 'answer'))->all()];
        });
    }

    public function submit(Request $request): JsonResponse
    {
        return $this->with($request, fn (Discovery $d) => $this->service->submit($d), completedIsFine: true);
    }

    private function current(Request $request): ?Discovery
    {
        $s = $request->session()->get('discovery');
        $d = $s ? Discovery::with('lead')->find($s['id']) : null;

        // a regenerated link ends sessions opened with the old one
        return $d && hash_equals(substr($d->token_hash, 0, 16), $s['token']) ? $d : null;
    }

    private function with(Request $request, callable $do, bool $completedIsFine = false): JsonResponse
    {
        $d = $this->current($request);
        // ref: another invitation opened in a second tab must not receive this tab's answers
        if (! $d || $request->input('ref') !== $d->reference) return response()->json(['state' => 'session'], 401);
        $state = $d->linkState();
        if ($state !== 'open' && ! ($completedIsFine && $state === 'completed')) return response()->json(['state' => $state], 409);

        return response()->json($do($d));
    }

    private function state(string $state, ?Discovery $d, int $status)
    {
        return response()->view('discovery.state', compact('state', 'd'), $status);
    }
}
