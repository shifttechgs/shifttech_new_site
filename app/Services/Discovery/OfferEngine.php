<?php

namespace App\Services\Discovery;

/**
 * Points to the smallest offer that would solve the problem the client described, following the
 * qualification guide: first ask whether ownership, process or a setting solves it. A suggestion
 * for a person to check: nothing here sends a price or a quote, and budget never raises the offer.
 */
class OfferEngine
{
    public const AREA_PILLAR = [
        'found' => 'visibility', 'convert' => 'visibility', 'followup' => 'efficiency', 'admin' => 'efficiency', 'operations' => 'efficiency',
        'connect' => 'efficiency', 'demand' => 'scale', 'performance' => 'scale', 'product' => 'scale',
    ];

    /** @return array{offer: string, alternative: ?string, pillar: ?string, secondary: ?string, reasons: string[]} */
    public function recommend(array $a, array $metrics, string $request = ''): array
    {
        $focus = Questionnaire::focus($a);
        [$offer, $alt, $why] = match ($focus) {
            'found'                          => $this->found($a),
            'convert', 'followup'            => $this->enquiries($a, $metrics, $focus),
            'admin', 'operations', 'connect' => $this->admin($a, $metrics, $focus),
            'demand', 'performance'          => $this->scale($a, $focus),
            'product'                        => $this->product($a),
            default                          => ['further_discovery', null, ['They are not sure where the problem sits yet, so the call should find it before anything is suggested.']],
        };

        $offerPillar = config("discovery-offers.offers.$offer.pillar");
        $askedSite = (bool) preg_match('/\b(web ?site|redesign)\b/i', $request);
        if ($askedSite && ! in_array($offerPillar, ['visibility', 'other'], true)) $why[] = 'They asked about a website, but their answers point to a different problem. Fix that first.';
        if (preg_match('/\b(AI|chatbot|artificial intelligence)\b/', $request) && $offer !== 'ai_workflow') $why[] = 'They mentioned AI. Check first whether simple rules would do the job.';

        $area = self::AREA_PILLAR[$focus] ?? null;
        $pillar = in_array($offerPillar, ['visibility', 'efficiency', 'scale'], true) ? $offerPillar : $area;
        $others = array_diff(array_filter(array_map(fn ($x) => self::AREA_PILLAR[$x] ?? null, array_merge([$focus], $a['areas'] ?? []))), [$pillar]);

        return ['offer' => $offer, 'alternative' => $alt, 'pillar' => $pillar, 'secondary' => reset($others) ?: null, 'reasons' => $why];
    }

    private function found(array $a): array
    {
        return ($a['has_website'] ?? null) === 'no'
            ? ['business_website', 'existing_tools', ['They have no website, and up to five pages with enquiry forms covers what they described.', 'A complete Google Business Profile is a cheaper first step if they serve a local area.']]
            : ['search_visibility', 'existing_tools', ['They already have a website, so the question is why people don’t find it, not whether to rebuild it.', 'Check their Google Business Profile and Search Console first.']];
    }

    private function enquiries(array $a, array $m, string $focus): array
    {
        $rate = $m['unanswered_rate']['value'] ?? null;
        $slow = in_array($a['response_time'] ?? null, ['days', 'longer'], true);
        $losing = $rate >= 10 || $slow || filled($a['missed_followup'] ?? null);

        if ($losing) {
            $why = array_values(array_filter([
                $rate >= 10 ? "{$m['unanswered_rate']['display']} of enquiries got no reply ({$m['unanswered_rate']['how']})." : null,
                $slow ? 'Replies usually take a day or more.' : null,
                $rate >= 10 || $slow ? null : 'They described a follow-up that was missed.',
            ]));

            return ($a['enquiries_tracked'] ?? null) === 'crm'
                ? ['existing_tools', 'process_change', [...$why, 'They already have a CRM or booking system, which may handle reminders once set up.']]
                : ['workflow_automation', 'process_change', [...$why, 'One process, from enquiry to reply, can be fixed without rebuilding anything.', 'If one named person can own replies, that may be enough.']];
        }
        if (($a['has_website'] ?? null) === 'no') return ['business_website', 'existing_tools', ['They have no website for enquiries to go through.']];
        if ($rate !== null && isset($m['conversion_rate'])) {
            return $focus === 'convert' && $m['conversion_rate']['value'] < 20
                ? ['growth_website', 'process_change', ['Enquiries do get a reply, but few become customers.', 'Find out on the call whether they are lost on the website or in the sales conversation.']]
                : ['further_discovery', 'process_change', ['Their figures don’t show where customers drop off yet.']];
        }

        return ['further_discovery', 'process_change', ['They don’t have figures for enquiries and replies yet, so the size of the problem is unknown.']];
    }

    private function admin(array $a, array $m, string $focus): array
    {
        $double = $a['double_entry'] ?? null;
        $hours = $m['task_hours']['value'] ?? null;

        if ($hours !== null && $hours < 4 && $double === 'no') {
            return ['process_change', null, ["The task takes about {$m['task_hours']['display']}, so new software is unlikely to pay for itself."]];
        }
        $why = array_values(array_filter([
            $hours !== null ? "The task takes about {$m['task_hours']['display']}." : null,
            match ($double) { 'two' => 'The same information is typed in twice.', 'more' => 'The same information is typed into three or more places.', default => null },
        ]));
        if ($focus === 'operations' && $double === 'more') {
            return ['operations_system', 'workflow_automation', [...$why, 'Linked tasks across the team need shared records.', 'Automating only the worst step is the cheaper way to start.']];
        }
        if ($hours === null && in_array($double, [null, 'no', 'unsure'], true)) {
            return ['further_discovery', 'existing_tools', ['We don’t know yet how much time the task takes or where it goes wrong.']];
        }

        return ['workflow_automation', 'existing_tools', [...$why, 'It is one repeatable process.', 'Check whether the tools they already use can do it.']];
    }

    private function scale(array $a, string $focus): array
    {
        return match ($a['struggled'] ?? null) {
            'system' => ['cloud_devops', 'paid_discovery', ['The system itself struggled first when it got busy.', 'A paid technical review is the cheaper first step if nobody knows the cause.']],
            'admin'  => ['workflow_automation', 'process_change', ['Paperwork, not the system, was the first thing to fall behind.']],
            'team', 'stock' => ['process_change', null, ['The limit was people or supply. Software alone won’t raise it.']],
            default  => [$focus === 'performance' ? 'paid_discovery' : 'further_discovery', $focus === 'performance' ? 'further_discovery' : null, ['Nobody knows yet what gave way first.']],
        };
    }

    private function product(array $a): array
    {
        $talked = in_array($a['product_talked'] ?? null, ['month', 'quarter', 'older'], true);
        $commit = in_array($a['product_commit'] ?? null, ['money', 'time'], true);

        return $talked && $commit
            ? ['product_mvp', 'paid_discovery', ['Potential customers have committed ' . ($a['product_commit'] === 'money' ? 'money' : 'time or resources') . ', which is evidence of demand.', 'Build only the one task a user must be able to do.']]
            : ['further_discovery', 'nurture', [$talked ? 'They have spoken to potential customers, but nobody has committed anything yet.' : 'They haven’t spoken to potential customers yet.', 'Test demand before paying for a build.']];
    }
}
