<?php

namespace App\Enums;

/**
 * Language tests (and alternatives to them) a university can accept for a course.
 */
enum LanguageTest: string
{
    case Ielts = 'ielts';
    case Toefl = 'toefl';
    case Duolingo = 'duolingo';
    case Pte = 'pte';
    case Cambridge = 'cambridge';
    case LanguageCert = 'languagecert';
    case Oet = 'oet';
    case Toeic = 'toeic';
    case Moi = 'moi';
    case TestDaf = 'testdaf';
    case Goethe = 'goethe';
    case Telc = 'telc';
    case Dsh = 'dsh';
    case Delf = 'delf';
    case Tcf = 'tcf';
    case Dele = 'dele';
    case Cils = 'cils';
    case Jlpt = 'jlpt';
    case Topik = 'topik';
    case Hsk = 'hsk';
    case Other = 'other';

    private const CEFR_LEVELS = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

    public function label(): string
    {
        return match ($this) {
            self::Ielts => 'IELTS',
            self::Toefl => 'TOEFL iBT',
            self::Duolingo => 'Duolingo',
            self::Pte => 'PTE Academic',
            self::Cambridge => 'Cambridge English',
            self::LanguageCert => 'LanguageCert',
            self::Oet => 'OET',
            self::Toeic => 'TOEIC',
            self::Moi => 'MOI certificate',
            self::TestDaf => 'TestDaF',
            self::Goethe => 'Goethe-Zertifikat',
            self::Telc => 'telc Deutsch',
            self::Dsh => 'DSH',
            self::Delf => 'DELF / DALF',
            self::Tcf => 'TCF',
            self::Dele => 'DELE',
            self::Cils => 'CILS',
            self::Jlpt => 'JLPT',
            self::Topik => 'TOPIK',
            self::Hsk => 'HSK',
            self::Other => 'Other test',
        };
    }

    /**
     * Heading the test is listed under in the admin form.
     */
    public function group(): string
    {
        return match ($this) {
            self::TestDaf, self::Goethe, self::Telc, self::Dsh => 'German',
            self::Delf, self::Tcf => 'French',
            self::Dele => 'Spanish',
            self::Cils => 'Italian',
            self::Jlpt => 'Japanese',
            self::Topik => 'Korean',
            self::Hsk => 'Chinese',
            self::Other => 'Other',
            default => 'English',
        };
    }

    /**
     * Lowest score, highest score and step, for tests with a number score.
     *
     * @return array{min: int, max: int, step: float|int}|null
     */
    public function scoreRange(): ?array
    {
        return match ($this) {
            self::Ielts => ['min' => 1, 'max' => 9, 'step' => 0.5],
            // Covers both the 1–6 scale used since January 2026 and the older 0–120 scale.
            self::Toefl => ['min' => 1, 'max' => 120, 'step' => 0.5],
            self::Duolingo => ['min' => 10, 'max' => 160, 'step' => 5],
            self::Pte => ['min' => 10, 'max' => 90, 'step' => 1],
            self::Cambridge => ['min' => 80, 'max' => 230, 'step' => 1],
            self::LanguageCert => ['min' => 0, 'max' => 100, 'step' => 1],
            self::Oet => ['min' => 0, 'max' => 500, 'step' => 10],
            self::Toeic => ['min' => 10, 'max' => 990, 'step' => 5],
            default => null,
        };
    }

    /**
     * Levels to choose from, for tests that have levels instead of a score.
     *
     * @return list<string>
     */
    public function levels(): array
    {
        return match ($this) {
            self::TestDaf => ['TDN 3', 'TDN 4', 'TDN 5'],
            self::Dsh => ['1', '2', '3'],
            self::Goethe, self::Telc, self::Delf, self::Tcf, self::Dele, self::Cils => self::CEFR_LEVELS,
            self::Jlpt => ['N5', 'N4', 'N3', 'N2', 'N1'],
            self::Topik => ['Level 1', 'Level 2', 'Level 3', 'Level 4', 'Level 5', 'Level 6'],
            self::Hsk => ['Level 1', 'Level 2', 'Level 3', 'Level 4', 'Level 5', 'Level 6', 'Level 7', 'Level 8', 'Level 9'],
            default => [],
        };
    }

    /**
     * Why a score cannot be used for this test, or null when it can.
     */
    public function scoreError(string $score): ?string
    {
        $range = $this->scoreRange();

        if ($range !== null) {
            $isValid = is_numeric($score)
                && $score >= $range['min']
                && $score <= $range['max']
                && fmod((float) $score, $range['step']) === 0.0;

            return $isValid ? null : "The {$this->label()} score must be from {$range['min']} to {$range['max']}, in steps of {$range['step']}.";
        }

        return match (true) {
            $this === self::Other => null,
            $this === self::Moi => 'An MOI certificate has no score.',
            in_array($score, $this->levels(), true) => null,
            default => "Choose a {$this->label()} level from the list.",
        };
    }

    /**
     * The test's name; "Other test" shows the name that was typed in.
     */
    public function displayName(?string $name = null): string
    {
        return $this === self::Other && filled($name) ? $name : $this->label();
    }

    /**
     * A course requirement as students see it, e.g. "IELTS 6.5+", "JLPT N2" or "MOI certificate".
     */
    public function requirement(?string $score, ?string $name = null): string
    {
        return $this->result($score, $name).(filled($score) && $this->scoreRange() !== null ? '+' : '');
    }

    /**
     * A student's result, e.g. "IELTS 6.5".
     */
    public function result(?string $score, ?string $name = null): string
    {
        return trim("{$this->displayName($name)} {$this->formatScore($score)}");
    }

    private function formatScore(?string $score): string
    {
        return match (true) {
            blank($score) => '',
            $this === self::Ielts => number_format((float) $score, 1),
            $this->scoreRange() !== null => (string) (float) $score,
            default => trim($score),
        };
    }

    /**
     * @return list<array{value: string, label: string, group: string, range: array{min: int, max: int, step: float|int}|null, levels: list<string>}>
     */
    public static function options(): array
    {
        return array_map(fn (self $test): array => [
            'value' => $test->value,
            'label' => $test->label(),
            'group' => $test->group(),
            'range' => $test->scoreRange(),
            'levels' => $test->levels(),
        ], self::cases());
    }
}
