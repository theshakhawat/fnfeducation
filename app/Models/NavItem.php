<?php

namespace App\Models;

use Database\Factories\NavItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A link in the public website's main navigation bar.
 */
#[Fillable(['label', 'url', 'open_in_new_tab', 'sort_order', 'is_active'])]
class NavItem extends Model
{
    /** @use HasFactory<NavItemFactory> */
    use HasFactory;

    /**
     * Website pages an admin can pick from when adding a menu link.
     *
     * @var array<string, string> url => label
     */
    public const PAGES = [
        '/' => 'Home',
        '/courses' => 'Find a Course',
        '/universities' => 'Universities',
        '/services' => 'Our Services',
        '/success-stories' => 'Success Stories',
        '/about' => 'About Us',
        '/contact' => 'Contact Us',
        '/book-consultation' => 'Book a Consultation',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'open_in_new_tab' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
