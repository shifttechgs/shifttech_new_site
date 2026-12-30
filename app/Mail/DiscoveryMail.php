<?php

namespace App\Mail;

use App\Models\Discovery;
use App\Services\Discovery\Questionnaire;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The five discovery emails. Queued by App\Jobs\SendDiscoveryEmail, so this class itself is not. */
class DiscoveryMail extends Mailable
{
    public function __construct(public Discovery $discovery, public string $kind) {}

    public function envelope(): Envelope
    {
        $first = $this->discovery->firstName();

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: $this->kind === 'internal'
                ? ($this->discovery->email ? [new Address($this->discovery->email, $this->discovery->name)] : [])
                : [new Address(config('mail.contact_to') ?: config('mail.from.address'), 'ShiftTech')],
            subject: match ($this->kind) {
                'invitation'   => "Let’s understand your business, {$first}",
                'reminder_1'   => "Your answers are waiting, {$first}",
                'reminder_2'   => 'Would a quick call be easier?',
                'confirmation' => "We’ve got your answers, {$first}",
                'internal'     => 'Discovery completed: ' . $this->discovery->name . ($this->discovery->company ? ' · ' . $this->discovery->company : ''),
            },
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.discovery', text: 'emails.discovery-text', with: ['m' => $this->message()]);
    }

    /** @return array{pre: string, paras: string[], button: ?array, after: string[], rows: array, sign: bool} */
    private function message(): array
    {
        $d = $this->discovery;
        $until = $d->expires_at->tz('Africa/Johannesburg')->format('j F');
        $c = config('discovery.contact');
        $base = ['button' => null, 'after' => [], 'rows' => [], 'sign' => true];
        $hi = "Hi {$d->firstName()},";

        return match ($this->kind) {
            'invitation' => array_merge($base, [
                'pre'    => 'A short questionnaire before we talk. It takes about 5–8 minutes.',
                'paras'  => [$hi, 'Thank you for reaching out to ShiftTech.',
                    'Before our conversation, we’d like to understand how your business works, the challenges you’re facing and what you’re hoping to achieve.',
                    'We’ve prepared a short questionnaire that takes approximately 5–8 minutes to complete.',
                    'Your answers will help us prepare and recommend the most appropriate next step for your business.'],
                'button' => ['Start your discovery', $d->link()],
                'after'  => ["You can save your progress and return at any time before the link expires on {$until}."],
            ]),
            'reminder_1' => array_merge($base, [
                'pre'    => 'Pick up where you left off.',
                'paras'  => [$hi, $d->answers ? 'You’ve started your discovery questionnaire. Everything you filled in is saved, so you can pick up where you left off.' : 'A short reminder about the questionnaire we sent. It takes about 5–8 minutes and helps us prepare for our conversation.'],
                'button' => [$d->answers ? 'Carry on' : 'Start your discovery', $d->link()],
                'after'  => ["The link works until {$until}."],
            ]),
            'reminder_2' => array_merge($base, [
                'pre'    => 'No form needed. Reply and we’ll call you.',
                'paras'  => [$hi, 'If filling in a form isn’t for you, that’s fine. Reply with a time that suits you and we’ll talk it through instead.',
                    "You can also WhatsApp or call us on {$c['phone']}.", "Your questionnaire stays open until {$until}. This is the last reminder we’ll send."],
                'button' => [$d->answers ? 'Carry on' : 'Open the questionnaire', $d->link()],
            ]),
            'confirmation' => array_merge($base, [
                'pre'    => 'Thank you. Here is what happens next.',
                'paras'  => [$hi, 'Thank you. We’ve received your answers.', 'We’ll read them before we talk, so the conversation can start with what matters most to your business. We’ll be in touch within 24 hours.',
                    'If you have a recent example of the problem, keep it at hand: a blank form or a copy with names removed is enough.'],
                'button' => config('discovery.booking_url') ? ['Book a discovery call', config('discovery.booking_url')] : null,
                'after'  => ["Anything to add? Reply to this email or call {$c['phone']}."],
            ]),
            'internal' => array_merge($base, [
                'pre'    => 'The report is in the CRM.',
                'paras'  => ["{$d->name} has completed the discovery questionnaire."],
                'rows'   => array_filter(['Client' => $d->name, 'Company' => $d->company, 'Reference' => $d->reference,
                    'Submitted' => $d->completed_at?->tz('Africa/Johannesburg')->format('j F Y, H:i'),
                    'Main challenge' => $this->area()]),
                'button' => ['Open the report', route('crm.discovery.show', $d)],
                'sign'   => false,
            ]),
        };
    }

    private function area(): ?string
    {
        $q = $this->discovery->questionnaire();
        $f = Questionnaire::focus($this->discovery->answers ?? []);

        return $f ? $q->field('areas')['options'][$f] : null;
    }
}
