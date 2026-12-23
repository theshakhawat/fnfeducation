<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Website settings that admins can change, stored as key/value rows.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const CACHE_KEY = 'site_settings';

    /**
     * Uploadable General Settings images and the bundled file used until one is uploaded.
     *
     * @var array<string, string>
     */
    public const GENERAL_IMAGES = [
        'logo' => 'site/logo.png',
        'favicon' => 'site/favicon.png',
        'og_image' => 'site/campus.jpg',
    ];

    /**
     * Characters admins can put between the page name and the website name in the browser tab.
     *
     * @var array<int, string>
     */
    public const TITLE_SEPARATORS = ['|', '-', '–', '·', '•', '/'];

    /**
     * Mail settings saved from Admin → Mail Settings. They are never shared with
     * the website, and the password is stored encrypted.
     *
     * @var array<string, mixed>
     */
    public const MAIL_DEFAULTS = [
        'mail_mailer' => 'smtp',
        'mail_host' => '',
        'mail_port' => 587,
        'mail_encryption' => 'tls',
        'mail_username' => '',
        'mail_password' => null,
        'mail_from_address' => '',
        'mail_from_name' => 'FNF Education',
        'mail_notify_bookings' => false,
        'mail_notify_messages' => false,
    ];

    /**
     * Mailers admins can choose.
     *
     * @var array<string, string>
     */
    public const MAILERS = [
        'smtp' => 'SMTP server',
        'sendmail' => 'Sendmail (the web server sends it)',
        'log' => 'Do not send — write emails to the log file',
    ];

    /**
     * SMTP encryption choices.
     *
     * @var array<string, string>
     */
    public const MAIL_ENCRYPTIONS = [
        'tls' => 'TLS / STARTTLS (usually port 587)',
        'ssl' => 'SSL (usually port 465)',
        'none' => 'None (usually port 25 or 2525)',
    ];

    /**
     * Settings stored as "1"/"0" and returned as booleans.
     *
     * @var array<int, string>
     */
    public const BOOLEANS = ['logo_show_name', 'topbar_enabled', 'header_button_enabled', 'hero_badge_enabled', 'hero_search_enabled', 'hero_popular_enabled'];

    /**
     * Settings stored as JSON lists.
     *
     * @var array<int, string>
     */
    public const LISTS = ['extra_phones', 'hero_popular', 'home_sections'];

    /**
     * How many phone numbers can be added besides the main one.
     */
    public const MAX_EXTRA_PHONES = 5;

    /**
     * Homepage sections, top to bottom. "limit" is how many items a section shows (null when fixed).
     *
     * @var array<string, array{label: string, enabled: bool, eyebrow?: string, title?: string, text?: string, limit?: int, max_limit?: int}>
     */
    public const HOME_SECTIONS = [
        'stats' => ['label' => 'Numbers strip', 'enabled' => true],
        'destinations' => [
            'label' => 'Study destinations',
            'enabled' => true,
            'eyebrow' => 'Study destinations',
            'title' => 'Where would you like to study?',
            'text' => 'Explore popular countries for Bangladeshi students and find courses that fit you.',
        ],
        'services' => [
            'label' => 'Services',
            'enabled' => true,
            'eyebrow' => 'How we help',
            'title' => 'Everything you need, in one place',
            'text' => 'From your first question to your first day on campus, our team is with you at every step.',
            'limit' => 6,
            'max_limit' => 12,
        ],
        'universities' => [
            'label' => 'Universities',
            'enabled' => true,
            'eyebrow' => 'Partner universities',
            'title' => 'Study at top-ranked universities',
            'text' => 'Highly ranked institutions offering programs for international students.',
        ],
        'courses' => [
            'label' => 'Courses',
            'enabled' => true,
            'eyebrow' => 'Featured courses',
            'title' => 'Popular courses right now',
            'text' => 'A selection of programs students are applying for this intake.',
        ],
        'stories' => [
            'label' => 'Success stories',
            'enabled' => true,
            'eyebrow' => 'Success stories',
            'title' => 'Our students, now studying abroad',
            'text' => 'Hear from students who started their journey with FNF Education.',
        ],
        'journey' => ['label' => 'Study abroad in 4 steps', 'enabled' => true],
        'why_us' => ['label' => 'Why choose us', 'enabled' => true],
        'cta' => ['label' => 'Call-to-action banner', 'enabled' => true],
    ];

    /**
     * Default values, used until an admin saves them.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'site_name' => 'FNF Education',
            'site_tagline' => 'Study Abroad Experts',
            'logo' => null,
            'logo_show_name' => true,
            'favicon' => null,
            'title_separator' => '|',
            'meta_description' => 'FNF Education helps Bangladeshi students study abroad: free counselling, course and university selection, applications and visa support.',
            'meta_keywords' => 'study abroad, study abroad consultancy Bangladesh, student visa, scholarships, UK, Canada, Australia, universities',
            'og_image' => null,
            'google_analytics_id' => '',

            'topbar_enabled' => true,
            'topbar_note' => 'A sister concern of FNF Tourism',
            'topbar_note_url' => 'https://fnftourism.com/',
            'phone' => config('site.phone'),
            'extra_phones' => [],
            'email' => config('site.email'),
            'address' => config('site.address'),
            'office_hours' => config('site.office_hours'),

            'header_button_enabled' => true,
            'header_button_label' => 'Book a free consultation',
            'header_button_url' => '/book-consultation',

            'hero_image' => null,
            'hero_badge_enabled' => true,
            'hero_badge' => '{universities}+ partner universities in {countries} countries',
            'hero_title' => 'Your study abroad journey',
            'hero_highlight' => 'starts here',
            'hero_subtitle' => 'Find the right course and university, then let our expert counsellors guide your application and visa, free of charge.',
            'hero_search_enabled' => true,
            'hero_search_title' => 'Find a course',
            'hero_search_placeholder' => 'Course or university',
            'hero_popular_enabled' => true,
            'hero_popular' => ['Computer Science', 'MBA', 'Business', 'Engineering'],

            'home_sections' => [],
        ];
    }

    /**
     * Every setting with saved values merged over the defaults.
     *
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        $saved = static::stored();

        $values = array_merge(static::defaults(), array_intersect_key($saved, static::defaults()));

        foreach (self::BOOLEANS as $key) {
            $values[$key] = filter_var($values[$key], FILTER_VALIDATE_BOOLEAN);
        }

        foreach (self::LISTS as $key) {
            $values[$key] = is_array($values[$key]) ? $values[$key] : (json_decode((string) $values[$key], true) ?: []);
        }

        return $values;
    }

    /**
     * Site-wide settings shared with every page (the homepage banner is left out).
     *
     * @return array<string, mixed>
     */
    public static function shared(): array
    {
        return array_filter(
            static::values(),
            fn (string $key): bool => ! str_starts_with($key, 'hero_') && ! str_starts_with($key, 'home_') && ! array_key_exists($key, static::general()),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * The homepage banner settings, with the image as a public URL (null means the default photo).
     *
     * @return array<string, mixed>
     */
    public static function hero(): array
    {
        $hero = array_filter(static::values(), fn (string $key): bool => str_starts_with($key, 'hero_'), ARRAY_FILTER_USE_KEY);
        $hero['hero_image_url'] = $hero['hero_image'] ? Storage::disk('public')->url($hero['hero_image']) : null;

        return $hero;
    }

    /**
     * Every homepage section with its saved options merged over the defaults.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function homeSections(): array
    {
        $saved = static::values()['home_sections'];
        $sections = [];

        foreach (self::HOME_SECTIONS as $key => $defaults) {
            $section = array_merge($defaults, array_intersect_key((array) ($saved[$key] ?? []), $defaults));
            $section['enabled'] = (bool) $section['enabled'];

            if (isset($defaults['limit'])) {
                $section['limit'] = max(1, min((int) $section['limit'], $defaults['max_limit']));
            }

            $sections[$key] = $section;
        }

        return $sections;
    }

    /**
     * Every stored row as key => raw text, cached until a setting changes.
     *
     * @return array<string, string|null>
     */
    public static function stored(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => static::query()->pluck('value', 'key')->all());
    }

    /**
     * A page block (config/blocks.php) with saved values over its defaults.
     * Image fields also get a "{field}_url" entry.
     *
     * @return array<string, mixed>
     */
    public static function block(string $name): array
    {
        $fields = config("blocks.{$name}.fields", []);
        $saved = json_decode((string) (static::stored()["block_{$name}"] ?? ''), true) ?: [];
        $values = [];

        foreach ($fields as $key => $field) {
            $value = array_key_exists($key, $saved) ? $saved[$key] : ($field['default'] ?? null);

            $values[$key] = match ($field['type']) {
                'toggle' => (bool) $value,
                'list', 'items' => is_array($value) ? array_values($value) : [],
                default => $value,
            };

            if ($field['type'] === 'image') {
                $values["{$key}_url"] = $value ? Storage::disk('public')->url($value) : null;
            }
        }

        return $values;
    }

    /**
     * Blocks marked "shared" in config/blocks.php, sent with every page.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function sharedBlocks(): array
    {
        return collect(config('blocks'))
            ->filter(fn (array $block): bool => $block['shared'] ?? false)
            ->keys()
            ->mapWithKeys(fn (string $name): array => [$name => static::block($name)])
            ->all();
    }

    /**
     * Save a page block's values (only its own fields) and refresh the cache.
     *
     * @param  array<string, mixed>  $values
     */
    public static function saveBlock(string $name, array $values): void
    {
        $values = array_intersect_key($values, config("blocks.{$name}.fields", []));

        static::updateOrCreate(['key' => "block_{$name}"], ['value' => json_encode($values)]);
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Save several settings at once and refresh the cache.
     *
     * @param  array<string, mixed>  $values
     */
    public static function saveMany(array $values): void
    {
        foreach (array_intersect_key($values, static::defaults()) as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => static::serialize($value)]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Turn a setting value into the text stored in the database.
     */
    public static function serialize(mixed $value): ?string
    {
        return match (true) {
            is_bool($value) => (string) (int) $value,
            is_array($value) => json_encode($value),
            $value === null => null,
            default => (string) $value,
        };
    }

    /**
     * Whether an admin has saved mail settings (otherwise the .env values are used).
     */
    public static function hasMailSettings(): bool
    {
        return array_key_exists('mail_mailer', static::stored());
    }

    /**
     * Whether alert emails can be attempted: an SMTP mailer needs a real host,
     * not an empty one or the "yourdomain.com" example, which would only hang
     * until the connection times out.
     */
    public static function canSendMail(): bool
    {
        $mail = static::mail();

        if ($mail['mail_mailer'] !== 'smtp') {
            return true;
        }

        return $mail['mail_host'] !== '' && ! self::isPlaceholderHost($mail['mail_host']);
    }

    /**
     * Whether the host is still the example from the Mail Settings presets.
     */
    public static function isPlaceholderHost(string $host): bool
    {
        return (bool) preg_match('/(^|\.)yourdomain\.com$/i', trim($host));
    }

    /**
     * The saved mail settings over their defaults. The password is decrypted;
     * it is null when none is saved or it can no longer be decrypted.
     *
     * @return array{mail_mailer: string, mail_host: string, mail_port: int, mail_encryption: string, mail_username: string, mail_password: string|null, mail_from_address: string, mail_from_name: string, mail_notify_bookings: bool, mail_notify_messages: bool}
     */
    public static function mail(): array
    {
        $values = array_merge(self::MAIL_DEFAULTS, array_intersect_key(static::stored(), self::MAIL_DEFAULTS));

        try {
            $password = $values['mail_password'] ? Crypt::decryptString($values['mail_password']) : null;
        } catch (DecryptException) {
            $password = null;
        }

        return [
            ...$values,
            'mail_host' => (string) $values['mail_host'],
            'mail_port' => (int) $values['mail_port'],
            'mail_username' => (string) $values['mail_username'],
            'mail_password' => $password,
            'mail_from_address' => (string) $values['mail_from_address'],
            'mail_from_name' => (string) $values['mail_from_name'],
            'mail_notify_bookings' => filter_var($values['mail_notify_bookings'], FILTER_VALIDATE_BOOLEAN),
            'mail_notify_messages' => filter_var($values['mail_notify_messages'], FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * Save the mail settings. A null password keeps the saved one; an empty string removes it.
     *
     * @param  array<string, mixed>  $values
     */
    public static function saveMail(array $values): void
    {
        $values = array_intersect_key($values, self::MAIL_DEFAULTS);

        if (array_key_exists('mail_password', $values)) {
            if ($values['mail_password'] === null) {
                unset($values['mail_password']);
            } else {
                $values['mail_password'] = $values['mail_password'] === '' ? null : Crypt::encryptString($values['mail_password']);
            }
        }

        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => static::serialize($value)]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Mail config built from the saved settings, as config keys => values.
     *
     * @return array<string, mixed>
     */
    public static function mailConfig(): array
    {
        $mail = static::mail();

        return [
            'mail.default' => $mail['mail_mailer'],
            'mail.mailers.smtp' => [
                ...config('mail.mailers.smtp', []),
                'transport' => 'smtp',
                'url' => null,
                'scheme' => $mail['mail_encryption'] === 'ssl' ? 'smtps' : 'smtp',
                'host' => $mail['mail_host'],
                'port' => $mail['mail_port'],
                'username' => $mail['mail_username'] ?: null,
                'password' => $mail['mail_password'],
                'auto_tls' => $mail['mail_encryption'] !== 'none',
                'require_tls' => $mail['mail_encryption'] === 'tls',
                'timeout' => 5,
            ],
            'mail.from.address' => $mail['mail_from_address'] ?: config('mail.from.address'),
            'mail.from.name' => $mail['mail_from_name'] ?: config('mail.from.name'),
        ];
    }

    /**
     * General Settings (name, logo, favicon, title and SEO) with public image URLs.
     * An image that was never uploaded uses the bundled default.
     *
     * @return array<string, mixed>
     */
    public static function general(): array
    {
        $values = static::values();
        $general = array_intersect_key($values, array_flip([
            'site_name', 'site_tagline', 'logo', 'logo_show_name', 'favicon', 'title_separator',
            'meta_description', 'meta_keywords', 'og_image', 'google_analytics_id',
        ]));

        foreach (self::GENERAL_IMAGES as $key => $default) {
            $general["{$key}_url"] = Storage::disk('public')->url($general[$key] ?: $default);
            $general["{$key}_default_url"] = Storage::disk('public')->url($default);
        }

        return $general;
    }
}
