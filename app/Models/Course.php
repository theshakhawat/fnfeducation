<?php

namespace App\Models;

use App\Enums\CourseLevel;
use App\Models\Concerns\FeaturedOnHomepage;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['university_id', 'title', 'slug', 'level', 'duration', 'tuition_fee', 'currency', 'intakes', 'ielts_score', 'description', 'is_active', 'is_featured', 'featured_order'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use FeaturedOnHomepage, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => CourseLevel::class,
            'intakes' => 'array',
            'tuition_fee' => 'decimal:2',
            'ielts_score' => 'decimal:1',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<University, $this>
     */
    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    /**
     * Only records that are visible on the public website.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function featuredLabelColumn(): string
    {
        return 'title';
    }
}
