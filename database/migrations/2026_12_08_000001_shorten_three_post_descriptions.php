<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Three posts had a meta description (and one a meta title) longer than Google shows, so the
 * snippet was cut off mid-sentence. Shortened to fit (descriptions under 160 characters, titles
 * under 60). A field is only changed while it still holds the old text, so an edit made since in
 * the CRM is never overwritten.
 */
return new class extends Migration
{
    private array $changes = [
        'claude-code-builds-ugly-websites' => [
            'meta_description' => [
                'Your AI-built website looks generic because the direction was generic. What to decide before handing a website to Claude Code, and what to check before calling it done.',
                'Your AI-built website looks generic because the direction was. What to decide before handing a site to Claude Code, and what to check before calling it done.',
            ],
        ],
        'off-the-shelf-vs-custom-software-which-one-do-you-need' => [
            'meta_description' => [
                "Off-the-shelf or custom software? The real test we use with clients, the hidden cost of forcing a business into someone else's workflow, and how it played out for BSL Auction Services.",
                "Off-the-shelf or custom software? The test we use with clients, the hidden cost of bending your business to someone else's workflow, and how it went for BSL.",
            ],
        ],
        'replacing-a-manual-process-with-software-start-to-finish' => [
            'meta_title' => [
                'Replacing a Manual Process With Software: The Real Steps | ShiftTech',
                'Replacing a Manual Process With Software | ShiftTech',
            ],
            'meta_description' => [
                'What actually happens when you replace a manual process with software: mapping it, migrating the data, running old and new side by side, and getting staff to adopt it.',
                'What happens when you replace a manual process with software: mapping it, moving the data, running old and new side by side, and getting staff to use it.',
            ],
        ],
    ];

    public function up(): void
    {
        $this->apply(0, 1);
    }

    public function down(): void
    {
        $this->apply(1, 0);
    }

    private function apply(int $from, int $to): void
    {
        foreach ($this->changes as $slug => $fields) {
            foreach ($fields as $field => $pair) {
                DB::table('posts')->where('slug', $slug)->where($field, $pair[$from])->update([$field => $pair[$to]]);
            }
        }
    }
};
