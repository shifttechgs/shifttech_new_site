<?php

namespace App\Services\Discovery;

use App\Jobs\AnalyseDiscovery;
use App\Models\Discovery;
use App\Models\DiscoveryReport;
use Illuminate\Support\Facades\DB;

/**
 * The internal qualification report, built from the submitted answers by fixed rules. Every line
 * says what kind it is: stated (by the client), estimate (by the client), calculated or inferred.
 */
class ReportBuilder
{
    /** questions worth asking on the call when the answer is missing or "not sure" */
    private const GAPS = [
        'enquiries' => 'How many enquiries came in last month? Can we look at the inbox together?',
        'enquiries_missed' => 'Which of last month’s enquiries never got a reply?',
        'enquiries_won' => 'How many of last month’s enquiries turned into paying customers?',
        'sale_value' => 'What was the value of the last few sales?',
        'task_times' => 'How often was the task done last week, and by whom?',
        'task_minutes' => 'How long did it take the last time? Can they show us?',
        'double_entry' => 'Where does the same information get typed in more than once?',
        'volume_busy' => 'What were the numbers in the busiest week?',
        'struggled' => 'What gave way first in the busiest week?',
        'product_heard' => 'What exactly did potential customers say or do?',
        'last_time' => 'What happened the last time this went wrong, step by step?',
        'last_result' => 'What did that cost in time, money or customers?',
        'measure_now' => 'How is this measured today, and what is the figure?',
        'measure_target' => 'What result would make it worth paying for?',
        'why_now' => 'Why deal with this now and not in six months?',
        'budget_range' => 'What have they set aside, or spent on this before?',
        'approver' => 'Who else has to agree, and how did the last approval go?',
    ];

    public function __construct(private OfferEngine $offers, private DiscoveryService $service) {}

    public function store(Discovery $d, ?int $userId = null): DiscoveryReport
    {
        $body = $this->build($d);
        $ai = config('discovery.ai.provider') !== 'none';

        $report = DB::transaction(function () use ($d, $body, $userId, $ai) {
            Discovery::lockForUpdate()->find($d->id);
            $r = $d->reports()->create(['version' => (int) $d->reports()->max('version') + 1, 'body' => $body, 'created_by' => $userId, 'ai_status' => $ai ? 'pending' : 'off']);
            Discovery::whereKey($d->id)->update(['offer' => $body['recommendation']['offer']]);

            return $r;
        });
        if ($ai) $this->service->dispatch(new AnalyseDiscovery($report->id));

        return $report;
    }

    public function build(Discovery $d): array
    {
        $q = $d->questionnaire();
        $a = $q->relevant($d->answers ?? []);
        $say = fn (string $k) => $q->say($q->field($k), $a[$k] ?? null) ?: null;
        $metrics = Metrics::from($a, $d->hourly_cost);
        $lead = $d->lead;
        $request = trim(implode(' ', array_filter([$lead?->message, implode(', ', $lead?->services_interested ?? [])])));
        $rec = $this->offers->recommend($a, $metrics, $request);

        // only questions this client was shown
        $asked = array_merge([], ...array_values(array_map(fn ($s) => array_keys($s['fields']), $q->visible($a))));
        $unknown = array_values(array_filter(array_intersect(array_keys(self::GAPS), $asked),
            fn ($k) => blank($a[$k] ?? null) || (is_array($a[$k]) ? ($a[$k]['basis'] ?? '') === 'unknown' || ! empty($a[$k]['undecided']) : $a[$k] === 'unsure')));

        return [
            'focus'          => Questionnaire::focus($a),
            'overview'       => array_filter(['What they do' => $say('business_does'), 'Type' => $say('business_type'), 'Customers' => $say('customers'), 'How they are found' => $say('find_you')]),
            'request'        => $request ?: null,
            'problem'        => array_filter(['What prompted this' => $say('trigger'), 'The last time' => $say('last_time'), 'What it led to' => $say('last_result'), 'In their words' => $say('own_words')]),
            'workflow'       => array_filter(['How it works today' => $say('journey'), 'The task' => $say('task'), 'Tools' => $say('task_tools'), 'Typed twice in' => $say('double_entry_where'), 'Enquiries kept' => $say('enquiries_tracked')]),
            'attempts'       => array_filter(['Tried' => $say('tried_what'), 'Result' => $say('tried_result')]),
            'inferences'     => $this->inferences($a, $metrics),
            'goal'           => array_filter(['Fix first' => $say('first_fix'), 'Why now' => $say('why_now'), 'Today' => $say('measure_now'), 'Target' => $say('measure_target'), 'Check' => $say('measure_when')]),
            'metrics'        => $metrics,
            'readiness'      => array_filter(['Budget' => $say('budget_state'), 'Range' => $say('budget_range'), 'Payment' => $say('budget_kind'), 'Who approves' => $say('approver'), 'How approval works' => $say('approval_how'),
                'Needed by' => $say('deadline') ?? $say('has_deadline'), 'What sets the date' => $say('deadline_why')]),
            'unknown'        => array_map(fn ($k) => $q->field($k)['q'] ?? $q->screens[collect($q->screens)->search(fn ($s) => isset($s['fields'][$k]))]['title'], $unknown),
            'risks'          => $this->risks($a, $rec, $unknown),
            'questions'      => array_slice(array_merge(array_map(fn ($k) => self::GAPS[$k], $unknown), ['Can they show us a recent example? A blank form or a copy with names removed is enough.']), 0, 7),
            'recommendation' => $rec,
            'confidence'     => $rec['offer'] === 'further_discovery' || count($unknown) > 5 ? 'low' : (count($unknown) > 2 ? 'medium' : 'high'),
            'next'           => $this->next($a, $rec, $unknown),
        ];
    }

    private function inferences(array $a, array $m): array
    {
        return array_values(array_filter([
            in_array($a['enquiries_tracked'] ?? '', ['inbox', 'paper', 'none'], true) ? 'Nobody can see at a glance which enquiries still need a reply.' : null,
            in_array($a['double_entry'] ?? '', ['two', 'more'], true) ? 'The tools don’t share information, so people carry it between them.' : null,
            ($m['peak']['value'] ?? 0) >= 2 ? 'The way things run is sized for a normal week, not a busy one.' : null,
            ($a['find_you'] ?? null) === ['referrals'] ? 'New work depends on referrals alone.' : null,
        ]));
    }

    private function risks(array $a, array $rec, array $unknown): array
    {
        $offer = config("discovery-offers.offers.{$rec['offer']}");
        $range = $a['budget_range'] ?? [];
        $cur = strtolower($range['currency'] ?? '');
        $max = isset($range['band']) ? (int) $range['band'] : ($range['amount'] ?? null);
        $from = $offer[$cur][0] ?? null;

        return array_values(array_filter([
            $max && $from && $max < $from && ($a['budget_kind'] ?? '') !== 'monthly' ? 'Their range is below where this offer starts. Look at the cheaper option first.' : null,
            ($a['budget_state'] ?? '') === 'none' ? 'No budget yet. That is not a reason to drop them; find out what would release one.' : null,
            in_array($a['approver'] ?? '', ['other', 'unsure', 'me_plus'], true) ? 'Someone else has a say. Get them on the call.' : null,
            isset($a['deadline']) && now()->diffInDays($a['deadline']) < 21 ? 'The date is less than three weeks away.' : null,
            ($a['has_deadline'] ?? '') === 'no' ? 'No rush on their side, so this may drift.' : null,
            count($unknown) > 4 ? 'Many figures are missing. Don’t quote until the call has filled them in.' : null,
        ]));
    }

    private function next(array $a, array $rec, array $unknown): string
    {
        return match (true) {
            $rec['offer'] === 'further_discovery' => 'Have a 30-minute call to find the problem and what it costs. Don’t suggest an offer yet.',
            count($unknown) > 2                   => 'Have the call and fill in the missing figures before suggesting an offer.',
            default                               => 'Confirm the figures on the call, then agree scope and how success is measured.',
        };
    }
}
