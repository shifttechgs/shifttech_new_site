<?php

namespace App\Mail;

use App\Filament\Resources\LeadResource;
use App\Http\Controllers\ContactsController;
use App\Models\Lead;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * The email sales gets for every website enquiry (the contact form, the home page pop-up and the
 * quick audit). Designed to be acted on from the inbox: the subject says who and what, Reply goes
 * straight to the visitor, and the body leads with their words, then one-tap actions.
 * Views: emails/lead-notification (HTML) and emails/lead-notification-text (plain text).
 */
class ContactFormNotification extends Mailable
{
    use Queueable, SerializesModels;

    /** The site promises a reply within one working day (contact page, home page pop-up). */
    private const TZ = 'Africa/Johannesburg';

    public function __construct(
        public array $formData,
        public bool $savedToApi = false,
        public ?Lead $lead = null,
        public string $kind = 'enquiry',      // 'enquiry' (contact form, pop-up), 'audit' (quick audit) or 'check' (potential check) or 'aivis' (AI visibility check)
    ) {}

    public function envelope(): Envelope
    {
        $d = $this->details();
        $bits = array_filter([$d['company'], $d['topic'], $d['budget']]);

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            // Reply in the mail client answers the visitor, not the sales inbox
            replyTo: [new Address($this->formData['email'], $this->formData['name'])],
            subject: match ($this->kind) { 'audit' => 'Audit request: ', 'check' => 'Potential check: ', 'aivis' => 'AI visibility check: ', default => 'New enquiry: ' }
                . $this->formData['name'] . ($bits ? ' · ' . implode(' · ', $bits) : ''),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.lead-notification',
            text: 'emails.lead-notification-text',
            with: ['d' => $this->details()],
        );
    }

    /** Everything the email shows, worked out once for both the HTML and the text version. */
    public function details(): array
    {
        $f = $this->formData;
        $name = trim($f['name']);
        $first = Str::of($name)->explode(' ')->first() ?: $name;

        $received = ($this->lead?->created_at ?? Carbon::now())->copy()->setTimezone(self::TZ);

        $topic = collect($f['services'] ?? [])->filter()->map(fn ($s) => str_replace('_', ' ', $s))->implode(', ') ?: null;

        $budgets = ContactsController::budgetOptions();
        $budget = null;
        if (isset($f['budget']) && $f['budget'] !== '' && $f['budget'] !== null) {
            $key = (string) (int) $f['budget'];
            $budget = $budgets[$key] ?? 'R ' . number_format((float) $f['budget'], 0, '.', ' ');
        }

        $phone = trim((string) ($f['phone'] ?? '')) ?: null;
        $digits = $phone ? preg_replace('/\D+/', '', $phone) : '';
        if ($digits !== '' && str_starts_with($digits, '0')) $digits = '27' . substr($digits, 1);   // local SA number -> international

        $replySubject = match ($this->kind) { 'audit' => 'Your free audit from ShiftTech', 'check' => 'Your potential check from ShiftTech', 'aivis' => 'Your AI visibility check from ShiftTech', default => 'Re: your enquiry to ShiftTech' };
        $replyBody = "Hi {$first},\n\nThanks for getting in touch with ShiftTech.\n\n";

        return [
            'kind'      => $this->kind,
            'label'     => match ($this->kind) { 'audit' => 'Free audit request', 'check' => 'Potential check', 'aivis' => 'AI visibility check', default => 'New enquiry' },
            'name'      => $name,
            'first'     => $first,
            'initials'  => Str::of($name)->explode(' ')->filter()->take(2)->map(fn ($p) => Str::upper(Str::substr($p, 0, 1)))->implode(''),
            'email'     => $f['email'],
            'phone'     => $phone,
            'tel'       => $phone ? 'tel:' . preg_replace('/[^\d+]/', '', $phone) : null,
            'whatsapp'  => strlen($digits) >= 9 ? 'https://wa.me/' . $digits : null,
            'company'   => trim((string) ($f['company'] ?? '')) ?: null,
            'topic'     => $topic,
            'budget'    => $budget,
            'message'   => trim($f['message']),
            'source'    => match ($this->kind) { 'audit' => 'Website, quick audit form', 'check' => 'Website, potential check', 'aivis' => 'Website, AI visibility check', default => 'Website, contact form' },
            'received'  => $received->format('D j M Y, H:i'),
            'replyBy'   => $this->nextWorkingDay($received)->format('D j M, H:i'),
            'leadId'    => $this->lead?->lead_id,
            'crmUrl'    => $this->lead ? $this->crmUrl($this->lead) : null,
            'mailto'    => 'mailto:' . $f['email'] . '?subject=' . rawurlencode($replySubject) . '&body=' . rawurlencode($replyBody),
            'saved'     => $this->savedToApi || $this->lead !== null,
            'logo'      => rtrim(config('app.url'), '/') . '/assets/images/logo/shifttech.png',
            'site'      => rtrim(config('app.url'), '/'),
            'preheader' => Str::limit(preg_replace('/\s+/', ' ', trim($f['message'])), 110),
        ];
    }

    /** The same time on the next working day (Saturday and Sunday skipped), as the site promises. */
    private function nextWorkingDay(CarbonInterface $from): CarbonInterface
    {
        $d = $from->copy()->addDay();
        while ($d->isWeekend()) $d = $d->addDay();
        return $d;
    }

    private function crmUrl(Lead $lead): ?string
    {
        try {
            return LeadResource::getUrl('view', ['record' => $lead]);
        } catch (\Throwable) {
            return rtrim(config('app.url'), '/') . '/useluminii/leads/' . $lead->lead_id;
        }
    }

    public function attachments(): array
    {
        return [];
    }
}
