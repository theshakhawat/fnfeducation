<?php

namespace Tests\Feature\Admin;

use App\Enums\ConsultationStatus;
use App\Enums\CourseLevel;
use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 21 December 2026, 09:00 in Dhaka.
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Dhaka'));
        $this->admin = User::factory()->create();
    }

    /**
     * A booking received at a Dhaka date and time.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function bookingReceived(string $receivedAt, array $attributes = []): Consultation
    {
        $consultation = Consultation::factory()->create($attributes);
        $consultation->forceFill(['created_at' => CarbonImmutable::parse($receivedAt, 'Asia/Dhaka')->utc()])->save();

        return $consultation;
    }

    public function test_guests_cannot_see_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_key_numbers_for_the_default_30_days(): void
    {
        $this->bookingReceived('2026-12-20 10:00', ['status' => ConsultationStatus::Completed]);
        $this->bookingReceived('2026-12-01 10:00', ['status' => ConsultationStatus::Cancelled]);
        $this->bookingReceived('2026-11-25 10:00', ['status' => ConsultationStatus::Pending]);
        $this->bookingReceived('2026-11-10 10:00');
        $this->bookingReceived('2026-10-01 10:00');
        ContactMessage::factory()->count(2)->create();
        ContactMessage::factory()->read()->create();

        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('range', '30d')
                ->where('period', ['from' => '2026-11-22', 'to' => '2026-12-21'])
                ->where('kpis.bookings', 3)
                ->where('kpis.previous_bookings', 1)
                ->where('kpis.bookings_change', 200)
                ->where('kpis.completed', 1)
                ->where('kpis.completion_rate', 50)
                ->where('kpis.unread_messages', 2)
                ->where('kpis.messages', 3)
                ->where('kpis.pending', 3)
                ->has('trend', 30)
                ->where('trend.29', ['key' => '2026-12-21', 'label' => '21 Dec', 'tooltip' => 'Monday, 21 Dec 2026', 'total' => 0])
                ->where('trend.28.total', 1)
                ->where('byStatus.2', ['value' => 'completed', 'label' => 'Completed', 'total' => 1])
                ->has('latestMessages', 3));
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: string}>
     */
    public static function ranges(): array
    {
        return [
            'week' => ['7d', 7, '2026-12-15'],
            'quarter, by week' => ['90d', 14, '2026-09-23'],
            'year, by month' => ['12m', 12, '2026-01-01'],
        ];
    }

    #[DataProvider('ranges')]
    public function test_other_periods_group_the_trend(string $range, int $points, string $from): void
    {
        $this->bookingReceived('2026-12-20 10:00');
        $this->bookingReceived('2026-03-15 10:00');

        $this->actingAs($this->admin)->get("/admin?range={$range}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('range', $range)
                ->where('period.from', $from)
                ->has('trend', $points)
                ->where('kpis.bookings', $range === '12m' ? 2 : 1));
    }

    public function test_an_unknown_period_falls_back_to_30_days(): void
    {
        $this->actingAs($this->admin)->get('/admin?range=forever')->assertInertia(fn (Assert $page) => $page->where('range', '30d'));
    }

    public function test_today_and_awaiting_confirmation_lists(): void
    {
        $today = Consultation::factory()->create(['preferred_date' => '2026-12-21', 'preferred_time' => '15:00', 'status' => ConsultationStatus::Confirmed]);
        $earlierToday = Consultation::factory()->create(['preferred_date' => '2026-12-21', 'preferred_time' => '10:30', 'status' => ConsultationStatus::Pending]);
        $tomorrow = Consultation::factory()->create(['preferred_date' => '2026-12-22', 'status' => ConsultationStatus::Pending]);
        Consultation::factory()->create(['preferred_date' => '2026-12-23', 'status' => ConsultationStatus::Confirmed]);
        Consultation::factory()->create(['preferred_date' => '2026-12-10', 'status' => ConsultationStatus::Pending]);

        $this->actingAs($this->admin)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.today', 2)
                ->has('todayVisits', 2)
                ->where('todayVisits.0.id', $earlierToday->id)
                ->where('todayVisits.1.id', $today->id)
                ->has('awaitingConfirmation', 1)
                ->where('awaitingConfirmation.0.id', $tomorrow->id)
                ->where('missedPending', 1));
    }

    public function test_top_destinations_and_study_levels(): void
    {
        $uk = Country::factory()->create(['name' => 'United Kingdom']);
        $canada = Country::factory()->create(['name' => 'Canada']);
        $this->bookingReceived('2026-12-20 10:00', ['country_id' => $uk->id, 'study_level' => CourseLevel::Master]);
        $this->bookingReceived('2026-12-19 10:00', ['country_id' => $uk->id, 'study_level' => CourseLevel::Master]);
        $this->bookingReceived('2026-12-18 10:00', ['country_id' => $canada->id, 'study_level' => CourseLevel::Bachelor]);

        $this->actingAs($this->admin)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->has('topDestinations', 2)
                ->where('topDestinations.0.name', 'United Kingdom')
                ->where('topDestinations.0.total', 2)
                ->where('topDestinations.1.name', 'Canada')
                ->where('byLevel.2', ['value' => 'bachelor', 'label' => "Bachelor's", 'total' => 1])
                ->where('byLevel.3', ['value' => 'master', 'label' => "Master's", 'total' => 2]));
    }

    public function test_content_counts_show_live_and_total(): void
    {
        Country::factory()->create();
        Country::factory()->create(['is_active' => false]);

        $this->actingAs($this->admin)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('content.countries', ['active' => 1, 'total' => 2]));
    }

    public function test_admin_can_change_a_booking_status_from_the_dashboard(): void
    {
        $booking = Consultation::factory()->create(['full_name' => 'Rahim', 'email' => null, 'status' => ConsultationStatus::Pending, 'admin_note' => 'Keep me']);

        $this->actingAs($this->admin)
            ->from('/admin')
            ->patch("/admin/consultations/{$booking->id}/status", ['status' => 'confirmed'])
            ->assertRedirect('/admin')
            ->assertSessionHas('success', "Rahim's booking marked as confirmed. This booking has no email address — please let them know on WhatsApp.");

        $this->assertSame(ConsultationStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame('Keep me', $booking->fresh()->admin_note);
    }

    public function test_quick_status_change_is_validated_and_protected(): void
    {
        $booking = Consultation::factory()->create(['status' => ConsultationStatus::Pending]);

        $this->patch("/admin/consultations/{$booking->id}/status", ['status' => 'confirmed'])->assertRedirect(route('login'));
        $this->actingAs($this->admin)->patch("/admin/consultations/{$booking->id}/status", ['status' => 'archived'])->assertSessionHasErrors('status');

        $this->assertSame(ConsultationStatus::Pending, $booking->fresh()->status);
    }

    public function test_consultations_can_be_filtered_to_today(): void
    {
        Consultation::factory()->create(['preferred_date' => '2026-12-21']);
        Consultation::factory()->create(['preferred_date' => '2026-12-22']);

        $this->actingAs($this->admin)->get('/admin/consultations?when=today')
            ->assertInertia(fn (Assert $page) => $page->has('consultations.data', 1)->where('consultations.data.0.preferred_date', '2026-12-21'));
    }
}
