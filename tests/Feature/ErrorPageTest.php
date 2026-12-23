<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_pages_show_the_branded_404_page_with_site_data(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 404)
                ->where('inAdmin', false)
                ->has('site.navigation'));
    }

    public function test_missing_records_show_the_404_page(): void
    {
        $this->get('/success-stories/999999')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    }

    public function test_admin_404_offers_the_way_back_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/countries/999999/edit')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('inAdmin', true));
    }

    public function test_server_errors_show_the_branded_500_page_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_test/broken', fn () => throw new RuntimeException('Boom'));

        $this->get('/_test/broken')
            ->assertInternalServerError()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500))
            ->assertDontSee('Boom');
    }

    public function test_server_errors_keep_the_debug_page_while_debugging(): void
    {
        config(['app.debug' => true]);
        Route::middleware('web')->get('/_test/broken', fn () => throw new RuntimeException('Boom'));

        $response = $this->get('/_test/broken')->assertInternalServerError();

        $this->assertStringNotContainsString('&quot;component&quot;:&quot;Error&quot;', $response->getContent());
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function otherStatuses(): array
    {
        return ['forbidden' => [403], 'page expired' => [419], 'too many requests' => [429], 'maintenance' => [503]];
    }

    #[DataProvider('otherStatuses')]
    public function test_other_common_errors_use_the_error_page(int $status): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_test/abort', fn () => abort($status));

        $this->get('/_test/abort')
            ->assertStatus($status)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', $status));
    }

    public function test_json_requests_still_get_json_errors(): void
    {
        $this->getJson('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
