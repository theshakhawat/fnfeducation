<?php

namespace Tests\Feature\Admin;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConsultationManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_index_lists_and_filters_consultations(): void
    {
        Consultation::factory()->count(2)->create(['status' => ConsultationStatus::Pending]);
        Consultation::factory()->create(['status' => ConsultationStatus::Completed, 'full_name' => 'Nusrat Jahan']);

        $this->actingAs($this->admin)
            ->get('/admin/consultations')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Consultations/Index')
                ->has('consultations.data', 3)
                ->where('admin.pendingConsultations', 2));

        $this->actingAs($this->admin)
            ->get('/admin/consultations?status=completed')
            ->assertInertia(fn (Assert $page) => $page->has('consultations.data', 1));

        $this->actingAs($this->admin)
            ->get('/admin/consultations?search=Nusrat')
            ->assertInertia(fn (Assert $page) => $page
                ->has('consultations.data', 1)
                ->where('consultations.data.0.full_name', 'Nusrat Jahan'));
    }

    public function test_show_displays_a_consultation(): void
    {
        $consultation = Consultation::factory()->create();

        $this->actingAs($this->admin)
            ->get("/admin/consultations/{$consultation->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Consultations/Show')
                ->where('consultation.id', $consultation->id)
                ->where('consultation.country.name', $consultation->country->name));
    }

    public function test_admin_can_update_status_and_note(): void
    {
        $consultation = Consultation::factory()->create();

        $this->actingAs($this->admin)
            ->put("/admin/consultations/{$consultation->id}", ['status' => 'confirmed', 'admin_note' => 'Confirmed on WhatsApp'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $consultation->refresh();
        $this->assertSame(ConsultationStatus::Confirmed, $consultation->status);
        $this->assertSame('Confirmed on WhatsApp', $consultation->admin_note);
    }

    public function test_update_rejects_invalid_status(): void
    {
        $consultation = Consultation::factory()->create();

        $this->actingAs($this->admin)
            ->put("/admin/consultations/{$consultation->id}", ['status' => 'teleported'])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_can_delete_a_consultation(): void
    {
        $consultation = Consultation::factory()->create();

        $this->actingAs($this->admin)
            ->delete("/admin/consultations/{$consultation->id}")
            ->assertRedirect('/admin/consultations');

        $this->assertModelMissing($consultation);
    }

    public function test_guests_cannot_manage_consultations(): void
    {
        $consultation = Consultation::factory()->create();

        $this->get('/admin/consultations')->assertRedirect('/login');
        $this->delete("/admin/consultations/{$consultation->id}")->assertRedirect('/login');

        $this->assertModelExists($consultation);
    }

    public function test_show_includes_the_selected_course(): void
    {
        $course = Course::factory()->create(['title' => 'MSc Data Science']);
        $consultation = Consultation::factory()->create(['course_id' => $course->id]);

        $this->actingAs($this->admin)
            ->get("/admin/consultations/{$consultation->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('consultation.course.title', 'MSc Data Science')
                ->where('consultation.course.university.name', $course->university->name));
    }

    /**
     * Parse a downloaded CSV into rows (without the UTF-8 BOM).
     *
     * @return list<list<string>>
     */
    private function csvRows(string $content): array
    {
        $this->assertStringStartsWith("\u{FEFF}", $content);
        $lines = preg_split('/\r?\n/', trim(substr($content, 3)));

        return array_map(fn (string $line): array => str_getcsv($line, escape: ''), $lines);
    }

    public function test_guests_cannot_export_consultations(): void
    {
        $this->get('/admin/consultations/export')->assertRedirect(route('login'));
    }

    public function test_admin_can_export_all_consultations_as_csv(): void
    {
        $course = Course::factory()->create(['title' => 'MSc Data Science']);
        $consultation = Consultation::factory()->create([
            'full_name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'email' => 'rahim@example.com',
            'course_id' => $course->id,
            'language_test' => 'ielts',
            'language_test_score' => '6.5',
            'preferred_date' => '2026-12-28',
            'preferred_time' => '15:00',
            'status' => ConsultationStatus::Confirmed,
            'admin_note' => 'Bring transcripts',
        ]);
        Consultation::factory()->create();

        $response = $this->actingAs($this->admin)->get('/admin/consultations/export')->assertOk();

        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression('/attachment; filename=consultations-[\d-]+\.csv/', $response->headers->get('Content-Disposition'));

        $rows = $this->csvRows($response->streamedContent());
        $this->assertCount(3, $rows);
        $this->assertSame('Reference', $rows[0][0]);
        $this->assertCount(17, $rows[0]);

        $row = collect($rows)->first(fn (array $row): bool => $row[1] === 'Rahim Uddin');
        $this->assertSame('FNF-'.str_pad((string) $consultation->id, 5, '0', STR_PAD_LEFT), $row[0]);
        $this->assertSame('="01712345678"', $row[2]);
        $this->assertSame('rahim@example.com', $row[3]);
        $this->assertSame('MSc Data Science', $row[6]);
        $this->assertSame($course->university->name, $row[7]);
        $this->assertSame(['IELTS', '6.5', '2026-12-28', '3:00 PM', 'Confirmed', 'Bring transcripts'], array_slice($row, 10, 6));
    }

    public function test_export_uses_the_current_search_and_filters(): void
    {
        Consultation::factory()->create(['full_name' => 'Karim Pending']);
        Consultation::factory()->create(['full_name' => 'Karim Done', 'status' => ConsultationStatus::Completed]);
        Consultation::factory()->create(['full_name' => 'Salma Done', 'status' => ConsultationStatus::Completed]);

        $response = $this->actingAs($this->admin)->get('/admin/consultations/export?status=completed&search=karim');

        $rows = $this->csvRows($response->streamedContent());
        $this->assertCount(2, $rows);
        $this->assertSame('Karim Done', $rows[1][1]);
    }

    public function test_details_show_the_language_test_in_words(): void
    {
        $duolingo = Consultation::factory()->create(['language_test' => 'duolingo', 'language_test_score' => '120']);
        $none = Consultation::factory()->create();

        $this->actingAs($this->admin)->get("/admin/consultations/{$duolingo->id}")->assertInertia(fn (Assert $page) => $page->where('consultation.language_test_result', 'Duolingo 120'));
        $this->get("/admin/consultations/{$none->id}")->assertInertia(fn (Assert $page) => $page->where('consultation.language_test_result', 'Not taken'));
    }

    public function test_saved_ielts_scores_survive_the_change_to_language_tests(): void
    {
        $migration = require glob(database_path('migrations/*_replace_ielts_with_language_test_on_consultations_table.php'))[0];
        $withIelts = Consultation::factory()->create();
        $without = Consultation::factory()->create();

        $migration->down();
        DB::table('consultations')->where('id', $withIelts->id)->update(['has_ielts' => true, 'ielts_score' => 7]);
        $migration->up();

        $this->assertSame('IELTS 7.0', $withIelts->fresh()->language_test_result);
        $this->assertSame('Not taken', $without->fresh()->language_test_result);
    }

    public function test_export_neutralises_spreadsheet_formulas(): void
    {
        Consultation::factory()->create(['full_name' => '=HYPERLINK("http://evil.test","Click")', 'admin_note' => '@SUM(A1)', 'language_test' => 'other', 'language_test_name' => '=1+1', 'language_test_score' => '+2']);

        $rows = $this->csvRows($this->actingAs($this->admin)->get('/admin/consultations/export')->streamedContent());

        $this->assertSame('\'=HYPERLINK("http://evil.test","Click")', $rows[1][1]);
        $this->assertSame("'@SUM(A1)", $rows[1][15]);
        $this->assertSame(["'=1+1", "'+2"], array_slice($rows[1], 10, 2));
    }
}
