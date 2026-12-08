<?php

// One-pixel line drawings on a shared axis (y = 50); 'k' marks the single accent shape.
// Used by the home page's How we work steps, and as the art for Insights posts (home + /blog).
return [
    'sketches' => [
        '<svg class="ap__art2" viewBox="0 0 200 100"><circle class="k" cx="52" cy="50" r="3"/><path d="M70 38a14 14 0 0 1 0 24M80 30a24 24 0 0 1 0 40M90 22a34 34 0 0 1 0 56"/><circle class="m" cx="144" cy="50" r="17"/><circle class="k" cx="144" cy="50" r="4"/></svg>',
        '<svg class="ap__art2" viewBox="0 0 200 100"><rect class="m" x="70" y="22" width="84" height="9" rx="4.5"/><rect class="m" x="70" y="38" width="64" height="9" rx="4.5"/><rect class="m" x="70" y="54" width="46" height="9" rx="4.5"/><rect class="m" x="70" y="70" width="28" height="9" rx="4.5"/><circle class="k" cx="58" cy="26.5" r="3.5"/></svg>',
        '<svg class="ap__art2" viewBox="0 0 200 100"><rect class="m" x="34" y="27" width="22" height="18" rx="3"/><rect class="m" x="34" y="55" width="22" height="18" rx="3"/><path d="M56 36h14v14h22M56 64h14V50"/><rect class="m" x="96" y="22" width="74" height="56" rx="4"/><path d="M96 34h74M104 58h50M104 66h34"/><circle cx="102" cy="28" r="1.3"/><circle cx="107" cy="28" r="1.3"/><circle cx="112" cy="28" r="1.3"/><rect class="k" x="104" y="42" width="40" height="7" rx="3.5"/></svg>',
        '<svg class="ap__art2" viewBox="0 0 200 100"><path d="M36 82h138"/><path d="M36 76h30V64h30V50h30V34h30"/><circle class="k" cx="156" cy="34" r="4"/></svg>',
    ],

    // which drawing stands for each post topic (others: 1)
    'topics' => ['Process' => 2, 'Engineering' => 2, 'AI' => 3, 'Company' => 0],
];
