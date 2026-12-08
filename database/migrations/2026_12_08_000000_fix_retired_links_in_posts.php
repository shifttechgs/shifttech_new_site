<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two blog posts linked to pages that now only redirect: the retired /services/ai page and the
 * hidden Ribbon Plumbing case study. Point them at live pages, so crawlers and readers don't hit a
 * redirect. Safe to run twice: it only replaces the old links.
 */
return new class extends Migration
{
    private array $swaps = [
        '<a href="/services/ai">' => '<a href="/services/custom-software-development">',
        '<a href="/work/ribbon-plumbing">Read the case study &rarr;</a>' => '<a href="/services/custom-software-development">How we build systems like this &rarr;</a>',
    ];

    public function up(): void
    {
        foreach (DB::table('posts')->select('id', 'body')->get() as $post) {
            $body = strtr((string) $post->body, $this->swaps);
            if ($body !== (string) $post->body) {
                DB::table('posts')->where('id', $post->id)->update(['body' => $body]);
            }
        }
    }

    public function down(): void
    {
        // the old targets only redirect, so there is nothing worth restoring
    }
};
