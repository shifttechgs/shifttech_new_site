<?php

namespace App\Services\AiVisibility;

/**
 * The read-out ring: one tick per check, in area order, a small gap between ticks and a wider gap
 * between areas. Used by the report (coloured by result) and by the landing page's hero and area
 * list (as a scan, and to show each area's share). Each tick is an SVG arc path in a 220 x 220 box.
 */
class Ring
{
    public static function ticks(float $radius = 92): array
    {
        $cfg = config('ai-visibility-check');
        $order = collect($cfg['areas'])->keys()
            ->flatMap(fn ($a) => collect($cfg['checks'])->filter(fn ($d) => $d['area'] === $a)->keys())
            ->values();
        $areas = count($cfg['areas']);
        $tickGap = 2.2;
        $areaGap = 7;
        $tickDeg = (360 - $areas * $areaGap - ($order->count() - $areas) * $tickGap) / max(1, $order->count());
        $pt = fn (float $d) => [round(110 + $radius * sin(deg2rad($d)), 2), round(110 - $radius * cos(deg2rad($d)), 2)];

        $ticks = [];
        $deg = $areaGap / 2;
        $prev = null;
        foreach ($order as $i => $key) {
            $area = $cfg['checks'][$key]['area'];
            if ($prev !== null) $deg += $area === $prev ? $tickGap : $areaGap;
            [$x1, $y1] = $pt($deg);
            [$x2, $y2] = $pt($deg + $tickDeg);
            $ticks[] = ['key' => $key, 'area' => $area, 'label' => $cfg['checks'][$key]['label'], 'i' => $i,
                'd' => "M{$x1} {$y1} A{$radius} {$radius} 0 0 1 {$x2} {$y2}"];
            $deg += $tickDeg;
            $prev = $area;
        }

        return $ticks;
    }
}
