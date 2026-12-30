<?php

namespace App\Services\Discovery\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Claude's Messages API over Laravel's HTTP client, so the project needs no extra package. */
class ClaudeProvider implements AnalysisProvider
{
    public function complete(string $system, string $input, array $schema): array
    {
        $c = config('discovery.ai.claude');
        if (! $c['key']) throw new RuntimeException('ANTHROPIC_API_KEY is not set.');

        $res = Http::withHeaders([
            'x-api-key'         => $c['key'],
            'anthropic-version' => '2026-10-21',
            'anthropic-beta'    => 'server-side-fallback-2026-07-01',
        ])->timeout(config('discovery.ai.timeout'))->post('https://api.anthropic.com/v1/messages', [
            'model'         => $c['model'],
            'max_tokens'    => 16000,
            'fallbacks'     => 'default',
            'system'        => $system,
            'output_config' => ['effort' => $c['effort'], 'format' => ['type' => 'json_schema', 'schema' => $schema]],
            'messages'      => [['role' => 'user', 'content' => $input]],
        ]);

        // the status only: an error body can repeat what was sent
        if ($res->failed()) throw new RuntimeException("Claude returned HTTP {$res->status()}.");
        if ($res->json('stop_reason') !== 'end_turn') throw new RuntimeException('Claude stopped early: ' . $res->json('stop_reason'));

        $text = collect($res->json('content'))->where('type', 'text')->pluck('text')->implode('');
        $data = json_decode($text, true);

        return is_array($data) ? $data : throw new RuntimeException('Claude did not return valid JSON.');
    }
}
