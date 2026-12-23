<?php

namespace Tests\Feature\Admin;

use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\Course;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Main Admin']);
    }

    public function test_guests_cannot_search(): void
    {
        $this->getJson('/admin/search?q=rahim')->assertUnauthorized();
    }

    public function test_short_queries_return_nothing(): void
    {
        Consultation::factory()->create(['full_name' => 'Rahim']);

        $this->actingAs($this->admin)->getJson('/admin/search?q=r')
            ->assertOk()
            ->assertExactJson(['query' => 'r', 'groups' => []]);
    }

    public function test_search_finds_bookings_messages_and_content(): void
    {
        $booking = Consultation::factory()->create(['full_name' => 'Rahim Uddin', 'phone' => '01711111111']);
        $message = ContactMessage::factory()->create(['name' => 'Karim', 'subject' => 'Rahimafrooz scholarship']);
        $country = Country::factory()->create(['name' => 'Rahimland']);
        Consultation::factory()->create(['full_name' => 'Somebody Else']);

        $response = $this->actingAs($this->admin)->getJson('/admin/search?q=rahim')->assertOk();

        $groups = collect($response->json('groups'))->keyBy('key');
        $this->assertSame(['consultations', 'messages', 'countries'], $groups->keys()->all());

        $this->assertSame([[
            'title' => 'Rahim Uddin',
            'subtitle' => '01711111111 · '.$booking->country->name.' · '.$booking->preferred_date->format('j M Y').' · Pending',
            'url' => "/admin/consultations/{$booking->id}",
        ]], $groups['consultations']['items']);
        $this->assertSame('/admin/consultations?search=rahim', $groups['consultations']['all_url']);
        $this->assertSame("/admin/messages/{$message->id}", $groups['messages']['items'][0]['url']);
        $this->assertSame("/admin/countries/{$country->id}/edit", $groups['countries']['items'][0]['url']);
    }

    public function test_bookings_are_found_by_phone_number(): void
    {
        $booking = Consultation::factory()->create(['phone' => '01999123456']);

        $this->actingAs($this->admin)->getJson('/admin/search?q=999123')
            ->assertJsonPath('groups.0.key', 'consultations')
            ->assertJsonPath('groups.0.items.0.url', "/admin/consultations/{$booking->id}");
    }

    public function test_universities_courses_and_admins_are_found(): void
    {
        $university = University::factory()->create(['name' => 'Monash University', 'city' => 'Melbourne']);
        $course = Course::factory()->for($university)->create(['title' => 'Master of Monash Studies']);

        $groups = collect($this->actingAs($this->admin)->getJson('/admin/search?q=monash')->json('groups'))->keyBy('key');
        $this->assertSame("/admin/universities/{$university->id}/edit", $groups['universities']['items'][0]['url']);
        $this->assertSame("/admin/courses/{$course->id}/edit", $groups['courses']['items'][0]['url']);

        $this->actingAs($this->admin)->getJson('/admin/search?q=main adm')
            ->assertJsonPath('groups.0.key', 'admins')
            ->assertJsonPath('groups.0.items.0.url', "/admin/users/{$this->admin->id}/edit");
    }

    public function test_each_group_shows_at_most_five_results(): void
    {
        Consultation::factory()->count(7)->create(['full_name' => 'Same Name']);

        $this->actingAs($this->admin)->getJson('/admin/search?q=same name')
            ->assertJsonCount(5, 'groups.0.items');
    }

    public function test_like_wildcards_in_the_query_are_treated_as_text(): void
    {
        Consultation::factory()->create(['full_name' => 'Anyone']);

        $this->actingAs($this->admin)->getJson('/admin/search?q=%25%25')
            ->assertExactJson(['query' => '%%', 'groups' => []]);
    }
}
