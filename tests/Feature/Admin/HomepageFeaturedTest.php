<?php

namespace Tests\Feature\Admin;

use App\Models\Country;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HomepageFeaturedTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    /**
     * @return array<string, array{0: class-string, 1: string}>
     */
    public static function featuredModels(): array
    {
        return [
            'countries' => [Country::class, 'countries'],
            'universities' => [University::class, 'universities'],
        ];
    }

    /**
     * @param  class-string<Country|University>  $model
     */
    #[DataProvider('featuredModels')]
    public function test_star_adds_and_removes_a_record_from_the_homepage(string $model, string $path): void
    {
        $record = $model::factory()->create();

        $this->actingAs($this->admin)->patch("/admin/{$path}/{$record->id}/featured")->assertSessionHas('success');
        $this->assertTrue($record->fresh()->is_featured);

        $this->actingAs($this->admin)->patch("/admin/{$path}/{$record->id}/featured")->assertSessionHas('success');
        $this->assertFalse($record->fresh()->is_featured);
    }

    /**
     * @param  class-string<Country|University>  $model
     */
    #[DataProvider('featuredModels')]
    public function test_no_more_than_eight_can_be_featured(string $model, string $path): void
    {
        $model::factory()->count($model::MAX_FEATURED)->create(['is_featured' => true]);
        $extra = $model::factory()->create();

        $this->actingAs($this->admin)->patch("/admin/{$path}/{$extra->id}/featured")->assertSessionHas('error');
        $this->assertFalse($extra->fresh()->is_featured);
        $this->assertSame($model::MAX_FEATURED, $model::featuredCount());
    }

    /**
     * @param  class-string<Country|University>  $model
     */
    #[DataProvider('featuredModels')]
    public function test_guests_cannot_feature_records(string $model, string $path): void
    {
        $record = $model::factory()->create();

        $this->patch("/admin/{$path}/{$record->id}/featured")->assertRedirect(route('login'));
        $this->assertFalse($record->fresh()->is_featured);
    }

    public function test_country_form_enforces_the_limit_but_lets_featured_ones_be_edited(): void
    {
        $countries = Country::factory()->count(Country::MAX_FEATURED)->create(['is_featured' => true]);

        $this->actingAs($this->admin)
            ->post('/admin/countries', ['name' => 'Germany', 'is_active' => true, 'is_featured' => true])
            ->assertSessionHasErrors('is_featured');

        $this->actingAs($this->admin)
            ->put("/admin/countries/{$countries[0]->id}", ['name' => 'Renamed', 'is_active' => true, 'is_featured' => true, 'featured_order' => 99])
            ->assertSessionHasNoErrors();

        $this->assertSame(99, $countries[0]->fresh()->featured_order);
    }

    public function test_homepage_shows_only_starred_active_countries_and_universities_in_order(): void
    {
        $second = Country::factory()->create(['name' => 'Second', 'is_featured' => true, 'featured_order' => 20]);
        Country::factory()->create(['name' => 'First', 'is_featured' => true, 'featured_order' => 10]);
        Country::factory()->create(['name' => 'Not starred']);
        Country::factory()->inactive()->create(['name' => 'Inactive', 'is_featured' => true]);

        University::factory()->for($second)->create(['name' => 'Starred Uni', 'is_featured' => true, 'world_ranking' => 500]);
        University::factory()->for($second)->create(['name' => 'Top Ranked Uni', 'world_ranking' => 1]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('destinations', 2)
            ->where('destinations.0.name', 'First')
            ->where('destinations.1.name', 'Second')
            ->has('universities', 1)
            ->where('universities.0.name', 'Starred Uni'));
    }
}
