<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageBlockManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    /**
     * The block's current values as the admin form would send them.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function payload(string $block, array $changes = []): array
    {
        $values = collect(Setting::block($block))->reject(fn (mixed $value, string $key): bool => str_ends_with($key, '_url') && ! array_key_exists($key, config("blocks.{$block}.fields")));
        foreach (config("blocks.{$block}.fields") as $key => $field) {
            if ($field['type'] === 'image') {
                $values->forget($key);
            }
        }

        return [...$values->all(), ...$changes];
    }

    public function test_guests_cannot_edit_page_blocks(): void
    {
        $this->get('/admin/page-blocks')->assertRedirect(route('login'));
        $this->put('/admin/page-blocks/journey', $this->payload('journey'))->assertRedirect(route('login'));
    }

    public function test_edit_page_lists_every_block_with_fields_and_values(): void
    {
        $this->actingAs($this->admin)->get('/admin/page-blocks')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/PageBlocks/Edit')
                ->has('blocks', count(config('blocks')))
                ->where('blocks.0.name', 'journey')
                ->where('blocks.0.values.title', 'Study abroad in 4 simple steps')
                ->has('blocks.0.values.steps', 4));
    }

    public function test_unknown_blocks_are_not_found(): void
    {
        $this->actingAs($this->admin)->put('/admin/page-blocks/nope', [])->assertNotFound();
    }

    public function test_admin_can_edit_the_journey_steps_and_every_page_receives_them(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/page-blocks/journey', $this->payload('journey', [
                'title' => 'Three easy steps',
                'steps' => [
                    ['title' => 'Talk to us', 'text' => 'Free session.'],
                    ['title' => '', 'text' => ''],
                    ['title' => 'Apply', 'text' => ''],
                    ['title' => 'Fly', 'text' => 'Off you go.'],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $journey = Setting::block('journey');
        $this->assertSame('Three easy steps', $journey['title']);
        $this->assertSame(['Talk to us', 'Apply', 'Fly'], array_column($journey['steps'], 'title'));

        $this->get('/services')->assertInertia(fn (Assert $page) => $page
            ->where('site.blocks.journey.title', 'Three easy steps')
            ->has('site.blocks.journey.steps', 3));
    }

    public function test_footer_links_and_toggles_are_saved_and_shared(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/page-blocks/footer', $this->payload('footer', [
                'about' => 'New footer text.',
                'show_social' => false,
                'destinations_enabled' => false,
                'links' => [['label' => 'Blog', 'url' => 'https://blog.example.com']],
                'copyright' => '© {year} FNF',
            ]))
            ->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('site.blocks.footer.about', 'New footer text.')
            ->where('site.blocks.footer.show_social', false)
            ->where('site.blocks.footer.destinations_enabled', false)
            ->where('site.blocks.footer.links', [['label' => 'Blog', 'url' => 'https://blog.example.com']]));
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: string}>
     */
    public static function invalidBlocks(): array
    {
        return [
            'required title' => ['journey', ['title' => ''], 'title'],
            'unsafe button link' => ['cta', ['primary_url' => 'javascript:alert(1)'], 'primary_url'],
            'step without a title' => ['journey', ['steps' => [['title' => '', 'text' => 'Only text']]], 'steps.0.title'],
            'footer link without a link' => ['footer', ['links' => [['label' => 'Blog', 'url' => '']]], 'links.0.url'],
            'too many reasons' => ['why_us', ['points' => array_fill(0, 9, 'Reason')], 'points'],
            'not an image' => ['cta', ['image' => UploadedFile::fake()->create('file.pdf', 10, 'application/pdf')], 'image'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalidBlocks')]
    public function test_blocks_are_validated(string $block, array $changes, string $field): void
    {
        $this->actingAs($this->admin)
            ->put("/admin/page-blocks/{$block}", $this->payload($block, $changes))
            ->assertSessionHasErrors($field);
    }

    public function test_uploaded_photos_replace_and_reset_without_deleting_the_default(): void
    {
        Storage::disk('public')->put('site/campus.jpg', 'default');

        $this->actingAs($this->admin)->put('/admin/page-blocks/cta', $this->payload('cta', ['image' => UploadedFile::fake()->image('a.jpg')]));
        $first = Setting::block('cta')['image'];
        $this->assertStringStartsWith('blocks/', $first);

        $this->actingAs($this->admin)->put('/admin/page-blocks/cta', $this->payload('cta', ['image' => UploadedFile::fake()->image('b.jpg')]));
        Storage::disk('public')->assertMissing($first);

        $second = Setting::block('cta')['image'];
        $this->actingAs($this->admin)->put('/admin/page-blocks/cta', $this->payload('cta', ['remove_image' => true]))->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($second);
        Storage::disk('public')->assertExists('site/campus.jpg');
        $this->assertSame('site/campus.jpg', Setting::block('cta')['image']);
    }

    public function test_services_and_about_pages_use_their_blocks(): void
    {
        Setting::saveBlock('services_page', [...Setting::block('services_page'), 'hero_title' => 'We help', 'cta_enabled' => false]);
        Setting::saveBlock('about_page', [...Setting::block('about_page'), 'mission_title' => 'Why we exist']);

        $this->get('/services')->assertInertia(fn (Assert $page) => $page
            ->where('page.hero_title', 'We help')
            ->where('page.cta_enabled', false));

        $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('page.mission_title', 'Why we exist'));
    }
}
