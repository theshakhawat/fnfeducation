<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Storage;

/**
 * An email in the website's own design (resources/views/mail). Works like
 * MailMessage, plus a badge, tables of details and a quoted message. All text
 * is shown as typed: no Markdown or HTML, so visitors' input is safe to use.
 */
class BrandedMailMessage extends MailMessage
{
    /**
     * @var array<string, string>
     */
    public $view = ['html' => 'mail.branded', 'text' => 'mail.branded-text'];

    /**
     * The small label above the heading.
     */
    public ?string $badge = null;

    /**
     * @var list<array{title: string, rows: array<string, array{text: string, url: string|null}>}>
     */
    public array $tables = [];

    /**
     * @var array{title: string, text: string}|null
     */
    public ?array $quote = null;

    public function badge(string $badge): static
    {
        $this->badge = $badge;

        return $this;
    }

    /**
     * Add a table of label => value rows. Empty values are left out; a value
     * can also be [text, link].
     *
     * @param  array<string, string|array{0: string|null, 1: string}|null>  $rows
     */
    public function table(string $title, array $rows): static
    {
        $rows = collect($rows)
            ->map(fn (string|array|null $value): array => is_array($value) ? ['text' => $value[0], 'url' => $value[1]] : ['text' => $value, 'url' => null])
            ->filter(fn (array $value): bool => filled($value['text']))
            ->all();

        if ($rows !== []) {
            $this->tables[] = ['title' => $title, 'rows' => $rows];
        }

        return $this;
    }

    public function quote(string $title, string $text): static
    {
        $this->quote = ['title' => $title, 'text' => $text];

        return $this;
    }

    /**
     * A wa.me link; local Bangladeshi numbers (01XXXXXXXXX) get the 880 country code.
     */
    public static function whatsAppUrl(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return 'https://wa.me/'.(str_starts_with($digits, '0') ? '88'.$digits : $digits);
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $general = Setting::general();
        $logo = $general['logo'] ?: Setting::GENERAL_IMAGES['logo'];
        $disk = Storage::disk('public');

        return [
            ...parent::data(),
            'badge' => $this->badge,
            'tables' => $this->tables,
            'quote' => $this->quote,
            'siteName' => $general['site_name'],
            'siteTagline' => $general['site_tagline'],
            'showName' => filter_var($general['logo_show_name'], FILTER_VALIDATE_BOOLEAN),
            'logoPath' => $disk->exists($logo) ? $disk->path($logo) : null,
            'logoUrl' => $disk->url($logo),
            'contact' => Setting::values(),
        ];
    }
}
