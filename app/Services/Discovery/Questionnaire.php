<?php

namespace App\Services\Discovery;

use Carbon\Carbon;
use InvalidArgumentException;

/**
 * One version of the questionnaire: which screens apply, whether answers are valid, and how they
 * read in words. discovery.js evaluates the same `if` rules to pick the next screen; this class has
 * the last word on what is saved and submitted.
 */
class Questionnaire
{
    public readonly array $sections;
    public readonly array $screens;

    public function __construct(public readonly int $version)
    {
        $def = config("discovery-questions.$version") ?? throw new InvalidArgumentException("Unknown questionnaire version $version");
        [$this->sections, $this->screens] = [$def['sections'], $def['screens']];
    }

    /** The area that matters most: the one picked, or the only one there is. */
    public static function focus(array $a): ?string
    {
        $areas = (array) ($a['areas'] ?? []);

        return count($areas) === 1 ? $areas[0] : (in_array($a['primary_area'] ?? null, $areas, true) ? $a['primary_area'] : null);
    }

    private function holds(array $rules, array $a): bool
    {
        foreach ($rules as $rule) {
            [$key, $op] = $rule;
            $want = $rule[2] ?? null;
            $v = $key === 'focus' ? self::focus($a) : ($a[$key] ?? null);
            $ok = match ($op) {
                'in'     => in_array($v, $want, true),
                'has'    => (bool) array_intersect((array) $v, $want),
                'many'   => count((array) $v) > 1,
                'filled' => ! blank($v),
            };
            if (! $ok) return false;
        }

        return true;
    }

    /** @return array<string, array> the screens that apply, each with only the fields that apply */
    public function visible(array $a): array
    {
        $out = [];
        foreach ($this->screens as $key => $s) {
            if (! $this->holds($s['if'] ?? [], $a)) continue;
            $s['fields'] = array_filter($s['fields'], fn ($f) => $this->holds($f['if'] ?? [], $a));
            $out[$key] = $s;
        }

        return $out;
    }

    /**
     * Answers without the ones that no longer apply. Repeats until stable, because dropping one
     * answer can hide the question after it.
     */
    public function relevant(array $a): array
    {
        do {
            $before = $a;
            $keys = array_merge([], ...array_values(array_map(fn ($s) => array_keys($s['fields']), $this->visible($a))));
            $a = array_intersect_key($a, array_flip($keys));
        } while ($a !== $before);

        return $a;
    }

    public function field(string $key): ?array
    {
        foreach ($this->screens as $s) if (isset($s['fields'][$key])) return $s['fields'][$key];

        return null;
    }

    /** Put raw input into the stored shape; null when it is empty or not a possible answer. */
    public function clean(string $key, mixed $v): mixed
    {
        $f = $this->field($key);
        if (! $f) return null;
        $text = fn ($x, $max) => is_scalar($x) ? (mb_substr(trim(str_replace("\r\n", "\n", (string) $x)), 0, $max) ?: null) : null;
        // "1 200,50" and "1,200.50" both mean 1200.5
        $num = function ($x) {
            if (! is_scalar($x) || is_bool($x)) return null;
            $x = preg_replace('/[\s\x{00A0}R€$]/u', '', (string) $x);
            $x = preg_match('/^\d+,\d{1,2}$/', $x) ? str_replace(',', '.', $x) : str_replace(',', '', $x);

            return is_numeric($x) && $x >= 0 && $x < 1e10 ? $x + 0 : null;
        };

        switch ($f['type']) {
            case 'text': case 'textarea':
                return $text($v, $f['max'] ?? 1000);
            case 'choice':
                return is_scalar($v) && isset($f['options'][(string) $v]) ? (string) $v : null;
            case 'multi':
                $v = array_values(array_unique(array_filter((array) $v, fn ($x) => is_scalar($x) && isset($f['options'][(string) $x]))));

                return $v ?: null;
            case 'number':
                if (! is_array($v)) return null;
                if (($v['basis'] ?? null) === 'unknown') return ['basis' => 'unknown', 'value' => null];
                $n = $num($v['value'] ?? null);
                if ($n === null) return null;

                return ['basis' => ($v['basis'] ?? null) === 'exact' ? 'exact' : 'estimate', 'value' => ! empty($f['decimal']) || ! empty($f['money']) ? $n : (int) round($n)];
            case 'money':
                if (! is_array($v)) return null;
                if (! empty($v['undecided'])) return ['undecided' => true];
                $cur = in_array($v['currency'] ?? null, ['ZAR', 'USD', 'EUR', 'other'], true) ? $v['currency'] : 'ZAR';
                $band = (string) (is_scalar($v['band'] ?? null) ? $v['band'] : '');
                if (config("discovery-offers.budget_bands.$cur.$band")) return ['currency' => $cur, 'band' => $band];
                $n = $num($v['amount'] ?? null);

                return $n ? ['currency' => $cur, 'amount' => $n] + ($cur === 'other' ? ['currency_name' => $text($v['currency_name'] ?? '', 20)] : []) : null;
            case 'date':
                try {
                    $d = is_string($v) && preg_match('/^\d{4}-\d\d-\d\d$/', $v) ? Carbon::createFromFormat('!Y-m-d', $v) : null;
                } catch (\Throwable) { return null; }

                return $d && $d->format('Y-m-d') === $v ? $v : null;
        }

        return null;
    }

    /** @return array<string, string> field => message, for one screen or (null) every visible one */
    public function errors(array $a, ?string $screen = null): array
    {
        $visible = $this->visible($a);
        $errors = [];
        foreach ($screen ? array_intersect_key($visible, [$screen => 1]) : $visible as $s) {
            foreach ($s['fields'] as $key => $f) {
                $v = $a[$key] ?? null;
                if (! empty($f['required']) && blank($v)) {
                    $errors[$key] = match ($f['type']) {
                        'choice' => 'Please pick one.', 'multi' => 'Please pick at least one.', 'date' => 'Please choose a date.',
                        'number' => 'Add a number, or choose “I’m not sure”.', default => 'Please add a few words here.',
                    };
                } elseif ($v && isset($f['only_from']) && ! in_array($v, (array) ($a[$f['only_from']] ?? []), true)) {
                    $errors[$key] = 'Please pick one.';
                } elseif ($v && $f['type'] === 'date' && $v < now('Africa/Johannesburg')->toDateString()) {
                    $errors[$key] = 'That date has passed.';
                }
            }
        }

        // figures that cannot both be right
        [$all, $won, $missed] = array_map(fn ($k) => $a[$k]['value'] ?? null, ['enquiries', 'enquiries_won', 'enquiries_missed']);
        if (isset($visible['enquiries']) && (! $screen || $screen === 'enquiries') && $all !== null) {
            foreach (['enquiries_won' => $won, 'enquiries_missed' => $missed] as $k => $n) {
                if ($n !== null && $n > $all) $errors[$k] = 'This can’t be more than the total number of enquiries.';
            }
        }

        return $errors;
    }

    public function progress(array $a): int
    {
        $visible = $this->visible($a);
        $done = count(array_filter($visible, fn ($s) => array_filter(array_keys($s['fields']), fn ($k) => ! blank($a[$k] ?? null))));

        return (int) min(95, round($done / max(1, count($visible)) * 95));
    }

    public function wording(array $screen, array $f, array $a): string
    {
        foreach ($f['q_by'] ?? [] as $other => $map) if (isset($map[$a[$other] ?? ''])) return $map[$a[$other]];

        return $f['q'] ?? $screen['title'];
    }

    public function say(array $f, mixed $v): string
    {
        $n = fn ($x) => rtrim(rtrim(number_format($x, 2, '.', ' '), '0'), '.');

        return match (true) {
            blank($v)               => '',
            $f['type'] === 'choice' => $f['options'][$v] ?? '',
            $f['type'] === 'multi'  => implode(', ', array_map(fn ($x) => $f['options'][$x] ?? $x, $v)),
            $f['type'] === 'number' => $v['basis'] === 'unknown' ? 'Not sure'
                : (! empty($f['money']) ? 'R' : '') . $n($v['value']) . (! empty($f['money']) ? '' : rtrim(' ' . ($f['unit'] ?? ''))) . (isset($f['period']) ? ' ' . $f['period'] : '') . ($v['basis'] === 'exact' ? '' : ' (estimate)'),
            $f['type'] === 'money'  => ! empty($v['undecided']) ? 'Not decided yet'
                : (isset($v['band']) ? config("discovery-offers.budget_bands.{$v['currency']}.{$v['band']}") : ($v['currency'] === 'other' ? ($v['currency_name'] ?? 'Other currency') : $v['currency']) . ' ' . $n($v['amount'])),
            $f['type'] === 'date'   => Carbon::parse($v)->format('j F Y'),
            default                 => (string) $v,
        };
    }

    /** The answers as asked and as given, for the review, the CRM and the frozen submission. */
    public function transcript(array $a): array
    {
        $out = [];
        foreach ($this->visible($a) as $sk => $s) {
            foreach ($s['fields'] as $k => $f) {
                if (blank($a[$k] ?? null)) continue;
                $out[] = ['key' => $k, 'screen' => $sk, 'section' => $this->sections[$s['section']], 'question' => $this->wording($s, $f, $a), 'answer' => $this->say($f, $a[$k]),
                    'basis' => is_array($a[$k]) ? ($a[$k]['basis'] ?? null) : null];
            }
        }

        return $out;
    }
}
