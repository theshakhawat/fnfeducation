<?php

namespace Database\Seeders;

use App\Models\NavItem;
use Illuminate\Database\Seeder;

class NavItemSeeder extends Seeder
{
    /**
     * The website's default menu. Admins change it from Admin → Navbar.
     *
     * @var array<int, array{label: string, url: string}>
     */
    private const ITEMS = [
        ['label' => 'Find a Course', 'url' => '/courses'],
        ['label' => 'Universities', 'url' => '/universities'],
        ['label' => 'Our Services', 'url' => '/services'],
        ['label' => 'Success Stories', 'url' => '/success-stories'],
        ['label' => 'About Us', 'url' => '/about'],
        ['label' => 'Contact Us', 'url' => '/contact'],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $index => $item) {
            NavItem::firstOrCreate(['url' => $item['url']], ['label' => $item['label'], 'sort_order' => ($index + 1) * 10, 'is_active' => true]);
        }
    }
}
