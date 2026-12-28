<?php

// One-pixel line drawings on a shared axis (y = 50); 'k' marks the single accent shape.
// Used by the home page's How we work steps, and as the art for Insights posts (home + /blog).
return [
    'sketches' => [
        '<svg class="ap__art2" viewBox="0 0 200 100"><circle class="k" cx="52" cy="50" r="3"/><path d="M70 38a14 14 0 0 1 0 24M80 30a24 24 0 0 1 0 40M90 22a34 34 0 0 1 0 56"/><circle class="m" cx="144" cy="50" r="17"/><circle class="k" cx="144" cy="50" r="4"/></svg>',
        '<svg class="ap__art2" viewBox="0 0 200 100"><rect class="m" x="70" y="22" width="84" height="9" rx="4.5"/><rect class="m" x="70" y="38" width="64" height="9" rx="4.5"/><rect class="m" x="70" y="54" width="46" height="9" rx="4.5"/><rect class="m" x="70" y="70" width="28" height="9" rx="4.5"/><circle class="k" cx="58" cy="26.5" r="3.5"/></svg>',
        '<svg class="ap__art2" viewBox="0 0 200 100"><rect class="m" x="34" y="27" width="22" height="18" rx="3"/><rect class="m" x="34" y="55" width="22" height="18" rx="3"/><path d="M56 36h14v14h22M56 64h14V50"/><rect class="m" x="96" y="22" width="74" height="56" rx="4"/><path d="M96 34h74M104 58h50M104 66h34"/><circle cx="102" cy="28" r="1.3"/><circle cx="107" cy="28" r="1.3"/><circle cx="112" cy="28" r="1.3"/><rect class="k" x="104" y="42" width="40" height="7" rx="3.5"/></svg>',
        '<svg class="ap__art2" viewBox="0 0 200 100"><path d="M36 82h138"/><path d="M36 76h30V64h30V50h30V34h30"/><circle class="k" cx="156" cy="34" r="4"/></svg>',
        // 4: visitors move along a path through four checkpoints; one drops out at each, and a
        //    single visitor (the accent) gets through to the enquiry (the envelope)
        '<svg class="ap__art2" viewBox="0 0 200 100"><circle cx="12" cy="42" r="2"/><circle cx="19" cy="36" r="2"/><circle cx="17" cy="50" r="2"/><circle cx="24" cy="45" r="2"/><circle cx="12" cy="58" r="2"/><circle cx="22" cy="57" r="2"/><path d="M30 50h130"/><circle cx="36" cy="50" r="2"/><circle cx="42" cy="50" r="2"/><circle cx="48" cy="50" r="2"/><circle cx="68" cy="50" r="2"/><circle cx="75" cy="50" r="2"/><circle cx="100" cy="50" r="2"/><path d="M57 63q1 11 8 16M87 63q1 11 8 16M117 63q1 11 8 16M147 63q1 11 8 16"/><circle cx="66" cy="80" r="2"/><circle cx="96" cy="80" r="2"/><circle cx="126" cy="80" r="2"/><circle cx="156" cy="80" r="2"/><rect class="m" x="54" y="37" width="6" height="26" rx="3"/><rect class="m" x="84" y="37" width="6" height="26" rx="3"/><rect class="m" x="114" y="37" width="6" height="26" rx="3"/><rect class="m" x="144" y="37" width="6" height="26" rx="3"/><rect class="m" x="164" y="38" width="30" height="24" rx="3"/><path d="M164 41l15 11l15-11"/><circle class="k" cx="157" cy="50" r="3.5"/></svg>',
        // 5: a pipe with five holes, each covered by a patch (the five fixes), so every visitor
        //    flowing in reaches the target (the accent) instead of leaking out on the way
        '<svg class="ap__art2" viewBox="0 0 200 100"><circle cx="14" cy="50" r="2"/><circle cx="21" cy="50" r="2"/><path d="M28 43h132M28 57h132"/><circle cx="36" cy="50" r="2"/><circle cx="60" cy="50" r="2"/><circle cx="82" cy="50" r="2"/><circle cx="104" cy="50" r="2"/><circle cx="126" cy="50" r="2"/><circle cx="148" cy="50" r="2"/><rect class="m" x="44" y="53" width="10" height="8" rx="2"/><rect class="m" x="66" y="53" width="10" height="8" rx="2"/><rect class="m" x="88" y="53" width="10" height="8" rx="2"/><rect class="m" x="110" y="53" width="10" height="8" rx="2"/><rect class="m" x="132" y="53" width="10" height="8" rx="2"/><circle class="m" cx="177" cy="50" r="15"/><circle class="k" cx="177" cy="50" r="4"/></svg>',
    ],

    // which drawing stands for each post topic (others: 1)
    'topics' => ['Process' => 2, 'Engineering' => 2, 'AI' => 3, 'Company' => 0],

    // a post with a drawing of its own, by slug (wins over its topic's drawing)
    'posts' => ['website-traffic-but-no-enquiries' => 4, 'how-to-get-more-clients-in-2027' => 5],
];
