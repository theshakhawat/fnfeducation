<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseLevel;
use App\Enums\LanguageTest;
use App\Http\Controllers\Concerns\TogglesHomepageFeature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseRequest;
use App\Models\Course;
use App\Models\University;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    use TogglesHomepageFeature;

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'level', 'university', 'status']);

        $courses = Course::query()
            ->with(['university:id,name,country_id', 'university.country:id,name'])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('title', 'like', "%{$search}%"))
            ->when(CourseLevel::tryFrom($filters['level'] ?? ''), fn ($query, CourseLevel $level) => $query->where('level', $level))
            ->when($filters['university'] ?? null, fn ($query, $universityId) => $query->where('university_id', $universityId))
            ->when(($filters['status'] ?? null) === 'featured', fn ($query) => $query->where('is_featured', true))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Course $course): Course => $course->append('language_requirements'));

        return Inertia::render('Admin/Courses/Index', [
            'courses' => $courses,
            'filters' => $filters,
            'levels' => CourseLevel::options(),
            'universities' => $this->universityOptions(),
            ...$this->featuredInfo(Course::class),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Courses/Form', [
            'course' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        Course::create($request->validated());

        return redirect()->route('admin.courses.index')->with('success', 'Course created successfully.');
    }

    public function edit(Course $course): Response
    {
        return Inertia::render('Admin/Courses/Form', [
            'course' => $course,
            ...$this->formOptions(),
        ]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        return redirect()->route('admin.courses.index')->with('success', 'Course updated successfully.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $course->delete();

        return redirect()->route('admin.courses.index')->with('success', 'Course deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'universities' => $this->universityOptions(),
            'levels' => CourseLevel::options(),
            'languageTests' => LanguageTest::options(),
            'intakeMonths' => CourseRequest::INTAKE_MONTHS,
            ...$this->featuredInfo(Course::class),
        ];
    }

    /**
     * Add the course to, or remove it from, the homepage "Popular courses" section.
     */
    public function toggleFeatured(Course $course): RedirectResponse
    {
        return $this->toggleHomepageFeature($course, 'courses');
    }

    /**
     * @return Collection<int, University>
     */
    private function universityOptions(): Collection
    {
        return University::orderBy('name')->get(['id', 'name'])->makeHidden(['logo_url', 'cover_image_url']);
    }
}
