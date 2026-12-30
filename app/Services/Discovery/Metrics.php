<?php

namespace App\Services\Discovery;

/**
 * The sums in a report. Each needs every one of its inputs: a missing or "not sure" answer gives no
 * figure, never a zero or a guess. `basis` is 'exact' only when every input was.
 */
class Metrics
{
    /** weeks in a month: 52 / 12 */
    private const WEEKS = 52 / 12;

    /** @return array<string, array{label: string, value: float, display: string, basis: string, how: string}> */
    public static function from(array $a, ?float $hourlyCost = null): array
    {
        $v = fn (string $k) => isset($a[$k]['basis']) && $a[$k]['basis'] !== 'unknown' ? (float) $a[$k]['value'] : null;
        $basis = fn (string ...$ks) => collect($ks)->every(fn ($k) => ($a[$k]['basis'] ?? '') === 'exact') ? 'exact' : 'estimate';
        $n = fn ($x, $d = 0) => rtrim(rtrim(number_format($x, $d, '.', ' '), $d ? '0' : ''), $d ? '.' : '');
        $r = fn ($x) => 'R' . number_format($x, 0, '.', ' ');
        $out = [];

        [$all, $won, $missed, $sale] = [$v('enquiries'), $v('enquiries_won'), $v('enquiries_missed'), $v('sale_value')];

        if ($all > 0 && $missed !== null) {
            $out['unanswered_rate'] = ['label' => 'Enquiries with no reply', 'value' => $missed / $all * 100, 'display' => $n($missed / $all * 100, 1) . '%',
                'basis' => $basis('enquiries', 'enquiries_missed'), 'how' => "{$n($missed)} of {$n($all)} enquiries last month"];
        }
        if ($all > 0 && $won !== null) {
            $out['conversion_rate'] = ['label' => 'Enquiries that became customers', 'value' => $won / $all * 100, 'display' => $n($won / $all * 100, 1) . '%',
                'basis' => $basis('enquiries', 'enquiries_won'), 'how' => "{$n($won)} of {$n($all)} enquiries last month"];
        }
        if ($missed > 0 && $sale > 0) {
            $out['potential_value'] = ['label' => 'Value of the unanswered enquiries, if every one had bought', 'value' => $missed * $sale, 'display' => $r($missed * $sale),
                'basis' => 'estimate', 'how' => "{$n($missed)} unanswered × {$r($sale)} a sale. A ceiling, not lost income"];
            if ($all > 0 && $won !== null) {
                $out['recoverable_value'] = ['label' => 'What might have been won at their usual rate', 'value' => $missed * $sale * $won / $all, 'display' => $r($missed * $sale * $won / $all) . ' a month',
                    'basis' => 'estimate', 'how' => "{$n($missed)} unanswered × {$n($won / $all * 100, 1)}% usually buy × {$r($sale)}. Not confirmed income"];
            }
        }

        [$people, $times, $minutes] = [$v('task_people'), $v('task_times'), $v('task_minutes')];
        if ($people !== null && $times !== null && $minutes !== null) {
            $hours = $minutes * $times * self::WEEKS * $people / 60;
            $out['task_hours'] = ['label' => 'Time spent on the task', 'value' => $hours, 'display' => $n($hours, 1) . ' hours a month',
                'basis' => $basis('task_people', 'task_times', 'task_minutes'), 'how' => "{$n($minutes)} min × {$n($times, 1)} a week × {$n($people)} people × 4.33 weeks"];
            if ($hourlyCost > 0) {
                $out['labour_cost'] = ['label' => 'Cost of that time', 'value' => $hours * $hourlyCost, 'display' => $r($hours * $hourlyCost) . ' a month',
                    'basis' => 'estimate', 'how' => "{$n($hours, 1)} hours × {$r($hourlyCost)} an hour (hourly figure entered by staff)"];
            }
        }

        [$normal, $busy] = [$v('volume_normal'), $v('volume_busy')];
        if ($normal > 0 && $busy !== null) {
            $out['peak'] = ['label' => 'Busy week against a normal one', 'value' => $busy / $normal, 'display' => $n($busy / $normal, 1) . ' times',
                'basis' => $basis('volume_normal', 'volume_busy'), 'how' => "{$n($busy)} against {$n($normal)} a week"];
        }

        return $out;
    }
}
