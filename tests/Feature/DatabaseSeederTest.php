<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\Course;
use App\Models\NavItem;
use App\Models\Service;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\SuccessStory;
use App\Models\University;
use App\Models\User;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\SiteAssetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_create_demo_data_and_copy_files_into_storage(): void
    {
        Storage::fake('public');

        $this->seed();

        $this->assertSame(1, User::count());
        $this->assertTrue(User::where('email', 'admin@fnfeducation.com')->first()->is_active);
        $this->assertSame(7, Country::count());
        $this->assertGreaterThan(0, University::count());
        $this->assertGreaterThan(0, Course::count());
        $this->assertSame(8, Service::count());
        $this->assertSame(4, SocialLink::count());
        $this->assertSame(6, NavItem::count());
        $this->assertSame(2, ContactMessage::count());
        $this->assertTrue(Setting::values()['topbar_enabled']);

        foreach (SiteAssetSeeder::FILES as $file) {
            Storage::disk('public')->assertExists("site/{$file}");
        }

        Country::all()->each(fn (Country $country) => Storage::disk('public')->assertExists($country->cover_image));
        Service::all()->each(fn (Service $service) => Storage::disk('public')->assertExists($service->image));

        $this->assertSame(8, SuccessStory::count());
        $this->assertSame(12, Consultation::count());
        SuccessStory::all()->each(fn (SuccessStory $story) => Storage::disk('public')->assertExists($story->photo));
    }

    public function test_service_seeder_can_run_again_without_overwriting_uploaded_images(): void
    {
        Storage::fake('public');

        $this->seed(ServiceSeeder::class);
        $service = Service::firstOrFail();
        $service->update(['image' => 'services/custom-upload.jpg']);

        $this->seed(ServiceSeeder::class);

        $this->assertSame(8, Service::count());
        $this->assertSame('services/custom-upload.jpg', $service->fresh()->image);
    }
}
