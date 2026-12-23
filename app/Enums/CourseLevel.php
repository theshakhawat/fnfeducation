<?php

namespace App\Enums;

enum CourseLevel: string
{
    case Foundation = 'foundation';
    case Diploma = 'diploma';
    case Bachelor = 'bachelor';
    case Master = 'master';
    case Phd = 'phd';

    public function label(): string
    {
        return match ($this) {
            self::Foundation => 'Foundation',
            self::Diploma => 'Diploma',
            self::Bachelor => "Bachelor's",
            self::Master => "Master's",
            self::Phd => 'PhD',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
