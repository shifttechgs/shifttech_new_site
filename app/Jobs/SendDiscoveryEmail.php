<?php

namespace App\Jobs;

use App\Mail\DiscoveryMail;
use App\Models\DiscoveryMessage;
use App\Services\Discovery\DiscoveryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Sends one discovery email once. The queue holds only the message id, never the link. */
class SendDiscoveryEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(public int $messageId) {}

    public function handle(DiscoveryService $service): void
    {
        // claim it, so two workers can never both send it
        if (! DiscoveryMessage::whereKey($this->messageId)->where('status', 'queued')->update(['status' => 'sending', 'updated_at' => now()])) return;

        $m = DiscoveryMessage::with('discovery.lead')->findOrFail($this->messageId);
        $d = $m->discovery;

        if (in_array($m->kind, ['invitation', 'reminder_1', 'reminder_2'], true) && $d->linkState() !== 'open') {
            $m->update(['status' => 'skipped']);

            return;
        }

        try {
            $mail = Mail::to($m->to);
            if ($m->kind === 'internal') {
                $mail->cc(array_values(array_filter((array) config('mail.contact_cc'), fn ($a) => strcasecmp($a, $m->to) !== 0)));
            }
            $mail->send(new DiscoveryMail($d, $m->kind));
        } catch (\Throwable $e) {
            $m->update(['status' => 'queued', 'error' => Str::limit(class_basename($e) . ': ' . $e->getMessage(), 180)]);
            throw $e;
        }

        $m->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        if ($m->kind === 'invitation') $service->markInvited($d);
    }

    public function failed(?\Throwable $e): void
    {
        DiscoveryMessage::whereKey($this->messageId)->where('status', '!=', 'sent')->update(['status' => 'failed']);
    }
}
