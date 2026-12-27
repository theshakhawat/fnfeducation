<?php

namespace Tests\Unit;

use App\Support\ReferrerSource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class ReferrerSourceTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string}>
     */
    public static function referrers(): array
    {
        return [
            'none' => [null, 'Direct'],
            'empty' => ['', 'Direct'],
            'not an address' => ['hello', 'Direct'],
            'Google' => ['https://www.google.com/', 'Google'],
            'Google Bangladesh' => ['https://www.google.com.bd/search?q=study', 'Google'],
            'Google UK' => ['https://google.co.uk/', 'Google'],
            'Google Germany' => ['https://www.google.de/', 'Google'],
            'Facebook mobile' => ['https://m.facebook.com/', 'Facebook'],
            'Facebook short link' => ['https://fb.me/abc', 'Facebook'],
            'Messenger link' => ['https://m.me/fnf', 'Facebook'],
            'Instagram' => ['https://l.instagram.com/', 'Instagram'],
            'YouTube' => ['https://youtu.be/abc', 'YouTube'],
            'Bing' => ['https://www.bing.com/', 'Bing'],
            'LinkedIn' => ['https://bd.linkedin.com/', 'LinkedIn'],
            'X short link' => ['https://t.co/abc', 'X'],
            'Twitter' => ['https://mobile.twitter.com/', 'X'],
            'X' => ['https://x.com/', 'X'],
            'Reddit contains t.co' => ['https://www.reddit.com/r/study', 'reddit.com'],
            'Pinterest contains t.co' => ['https://pinterest.com/', 'pinterest.com'],
            'Netflix contains x.com' => ['https://netflix.com/', 'netflix.com'],
            'fake Google' => ['https://google.com.evil.example/', 'google.com.evil.example'],
        ];
    }

    #[DataProvider('referrers')]
    public function test_source_is_named_after_the_referring_website(?string $referrer, string $name): void
    {
        $this->assertSame($name, ReferrerSource::name($referrer));
    }

    #[TestWith(['https://example.com/a', 'https://example.com/a'])]
    #[TestWith(['javascript://example.com/%0Aalert(1)', null])]
    #[TestWith([null, null])]
    public function test_only_web_addresses_can_be_linked(?string $referrer, ?string $link): void
    {
        $this->assertSame($link, ReferrerSource::link($referrer));
    }
}
