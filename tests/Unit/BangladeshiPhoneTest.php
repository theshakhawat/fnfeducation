<?php

namespace Tests\Unit;

use App\Rules\BangladeshiPhone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BangladeshiPhoneTest extends TestCase
{
    private function passes(mixed $value): bool
    {
        $passed = true;
        (new BangladeshiPhone)->validate('phone', $value, function () use (&$passed): void {
            $passed = false;
        });

        return $passed;
    }

    /**
     * @return array<string, array{0: mixed, 1: bool}>
     */
    public static function numbers(): array
    {
        return [
            'Grameenphone' => ['01712345678', true],
            'Teletalk' => ['01512345678', true],
            'Airtel' => ['01612345678', true],
            'Banglalink' => ['01912345678', true],
            'Grameenphone 013' => ['01312345678', true],
            'twelve digits' => ['017123456789', false],
            'ten digits' => ['0171234567', false],
            'with the 880 code' => ['8801712345678', false],
            'with +880' => ['+8801712345678', false],
            'no such operator' => ['01212345678', false],
            'landline' => ['02912345678', false],
            'letters' => ['0171234567a', false],
            'foreign number' => ['+14446221105', false],
            'not a string' => [1712345678, false],
        ];
    }

    #[DataProvider('numbers')]
    public function test_only_eleven_digit_bangladeshi_mobile_numbers_pass(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, $this->passes($value));
    }

    public function test_spaces_and_dashes_are_removed_before_checking(): void
    {
        $this->assertSame('01712345678', BangladeshiPhone::clean(' 01712-345 678 '));
        $this->assertSame('', BangladeshiPhone::clean(null));
    }
}
