<?php
/*
 * Prints the link-preview cards as JSON for scripts/og-cards.mjs: the pages in
 * config/og-cards.php, plus one card per published blog post (title, summary, reading time,
 * author and the topic drawing the blog uses).
 */
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$cards = config('og-cards');
$art = config('redesign-art');
foreach (App\Models\Post::published()->get() as $post) {
    $desc = trim((string) ($post->meta_description ?: $post->excerpt));
    $mins = $post->reading_time;   // the same figure the article page shows
    $cards['blog-' . $post->slug] = [
        'kicker' => 'Insights · ' . $post->category,
        'h' => $post->title,
        'lede' => $desc,
        'points' => [['Read', $mins . ' min read'], ['Written by', 'Prosper, founder of ShiftTech']],
        'art' => 'sketch',
        'sketch' => $art['sketches'][$art['posts'][$post->slug] ?? $art['topics'][$post->category] ?? 1],
        'cat' => $post->category,
    ];
}
echo json_encode($cards, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
