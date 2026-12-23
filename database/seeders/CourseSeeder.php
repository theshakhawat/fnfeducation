<?php

namespace Database\Seeders;

use App\Enums\CourseLevel;
use App\Models\Course;
use App\Models\University;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CourseSeeder extends Seeder
{
    /**
     * @var array<int, array{0: string, 1: CourseLevel, 2: string}> title, level, duration
     */
    private const PROGRAMS = [
        ['MSc Computer Science', CourseLevel::Master, '1 year'],
        ['MBA', CourseLevel::Master, '2 years'],
        ['BSc Business Management', CourseLevel::Bachelor, '3 years'],
        ['BEng Civil Engineering', CourseLevel::Bachelor, '4 years'],
        ['Foundation in Science', CourseLevel::Foundation, '1 year'],
        ['PhD Data Science', CourseLevel::Phd, '3 years'],
    ];

    /**
     * @var array<string, string> country code => currency
     */
    private const CURRENCIES = ['GB' => 'GBP', 'AU' => 'AUD', 'CA' => 'CAD', 'US' => 'USD', 'NZ' => 'NZD', 'IE' => 'EUR', 'MY' => 'USD'];

    public function run(): void
    {
        $universities = University::with('country:id,code')->get();

        foreach ($universities as $university) {
            foreach (fake()->randomElements(self::PROGRAMS, 3) as [$title, $level, $duration]) {
                Course::factory()->for($university)->create([
                    'title' => $title,
                    'slug' => Str::slug($title.' '.$university->name),
                    'level' => $level,
                    'duration' => $duration,
                    'currency' => self::CURRENCIES[$university->country->code] ?? 'USD',
                ]);
            }
        }

        if (! Course::where('is_featured', true)->exists()) {
            Course::active()->orderBy('id')->limit(6)->get()
                ->each(fn (Course $course, int $index) => $course->update(['is_featured' => true, 'featured_order' => ($index + 1) * 10]));
        }
    }
}
