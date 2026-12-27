<?php

namespace Tests\Feature\Admin;

use App\Enums\CourseLevel;
use App\Models\Course;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_index_filters_by_level(): void
    {
        Course::factory()->create(['level' => CourseLevel::Master]);
        Course::factory()->create(['level' => CourseLevel::Bachelor]);

        $this->actingAs($this->admin)
            ->get('/admin/courses?level=master')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Courses/Index')
                ->has('courses.data', 1)
                ->where('courses.data.0.level', 'master'));
    }

    public function test_admin_can_create_a_course(): void
    {
        $university = University::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/courses', [
                'university_id' => $university->id,
                'title' => 'MSc Data Science',
                'level' => 'master',
                'duration' => '1 year',
                'tuition_fee' => 25000,
                'currency' => 'gbp',
                'intakes' => ['January', 'September'],
                'language_tests' => [['test' => 'ielts', 'score' => 6.5], ['test' => 'duolingo', 'score' => '120'], ['test' => 'moi', 'score' => '']],
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.courses.index'));

        $course = Course::where('slug', 'msc-data-science')->firstOrFail();
        $this->assertSame(CourseLevel::Master, $course->level);
        $this->assertSame('GBP', $course->currency);
        $this->assertSame(['January', 'September'], $course->intakes);
        $this->assertSame(['IELTS 6.5+', 'Duolingo 120+', 'MOI certificate'], $course->language_requirements);
    }

    public function test_admin_can_update_a_course(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)
            ->put("/admin/courses/{$course->id}", [
                'university_id' => $course->university_id,
                'title' => 'Updated Course',
                'slug' => $course->slug,
                'level' => 'phd',
                'currency' => 'USD',
                'intakes' => [],
                'is_active' => false,
            ])
            ->assertRedirect(route('admin.courses.index'));

        $course->refresh();
        $this->assertSame('Updated Course', $course->title);
        $this->assertSame(CourseLevel::Phd, $course->level);
        $this->assertFalse($course->is_active);
    }

    public function test_validation_rejects_invalid_level_and_intake(): void
    {
        $university = University::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/courses', [
                'university_id' => $university->id,
                'title' => 'Bad course',
                'level' => 'kindergarten',
                'currency' => 'USD',
                'intakes' => ['Smarch'],
            ])
            ->assertSessionHasErrors(['level', 'intakes.0']);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function languageRequirements(): array
    {
        return [
            'TOEFL old scale' => [['test' => 'toefl', 'score' => '90'], 'TOEFL iBT 90+'],
            'TOEFL new scale' => [['test' => 'toefl', 'score' => '4.5'], 'TOEFL iBT 4.5+'],
            'whole IELTS band' => [['test' => 'ielts', 'score' => '6'], 'IELTS 6.0+'],
            'accepted without a minimum' => [['test' => 'pte', 'score' => ''], 'PTE Academic'],
            'German level' => [['test' => 'goethe', 'score' => 'B2'], 'Goethe-Zertifikat B2'],
            'a test not in the list' => [['test' => 'other', 'name' => 'Tisus', 'score' => 'Pass'], 'Tisus Pass'],
        ];
    }

    /**
     * @param  array<string, mixed>  $languageTest
     */
    #[DataProvider('languageRequirements')]
    public function test_admin_can_choose_the_language_test_students_see(array $languageTest, string $shown): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)
            ->put("/admin/courses/{$course->id}", [...$course->only(['university_id', 'title', 'slug', 'currency']), 'level' => 'master', 'is_active' => true, 'language_tests' => [$languageTest]])
            ->assertSessionHasNoErrors();

        $this->get('/courses')->assertInertia(fn (Assert $page) => $page->where('courses.data.0.language_requirements', [$shown]));
    }

    /**
     * @return array<string, array{mixed, string, string}>
     */
    public static function invalidLanguageTests(): array
    {
        return [
            'unknown test' => [[['test' => 'sat']], 'language_tests.0.test', 'The selected test is invalid.'],
            'score too high' => [[['test' => 'ielts', 'score' => '12']], 'language_tests.0.score', 'The IELTS score must be from 1 to 9, in steps of 0.5.'],
            'score between steps' => [[['test' => 'duolingo', 'score' => '113']], 'language_tests.0.score', 'The Duolingo score must be from 10 to 160, in steps of 5.'],
            'unknown level' => [[['test' => 'jlpt', 'score' => 'N9']], 'language_tests.0.score', 'Choose a JLPT level from the list.'],
            'same test twice' => [[['test' => 'pte', 'score' => '58'], ['test' => 'pte', 'score' => '65']], 'language_tests.1.test', 'This test is already in the list.'],
            'other test without a name' => [[['test' => 'other', 'score' => 'B2']], 'language_tests.0.name', 'Write the name of the test.'],
            'not a list' => ['ielts', 'language_tests', 'The language tests field must be an array.'],
        ];
    }

    #[DataProvider('invalidLanguageTests')]
    public function test_wrong_language_tests_are_rejected(mixed $languageTests, string $field, string $message): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/courses', ['university_id' => University::factory()->create()->id, 'title' => 'MSc', 'level' => 'master', 'currency' => 'USD', 'language_tests' => $languageTests])
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseEmpty('courses');
    }

    public function test_saved_ielts_scores_survive_the_change_to_language_tests(): void
    {
        $migration = require glob(database_path('migrations/*_replace_ielts_score_with_language_tests_on_courses_table.php'))[0];
        $withIelts = Course::factory()->create();
        $without = Course::factory()->create(['language_tests' => null]);

        $migration->down();
        DB::table('courses')->where('id', $withIelts->id)->update(['ielts_score' => 6]);
        $migration->up();

        $this->assertSame(['IELTS 6.0+'], $withIelts->fresh()->language_requirements);
        $this->assertSame([], $without->fresh()->language_requirements);
    }

    public function test_admin_can_delete_a_course(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/courses/{$course->id}")->assertRedirect(route('admin.courses.index'));

        $this->assertModelMissing($course);
    }
}
