<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\TogglesHomepageFeature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SuccessStoryRequest;
use App\Models\Country;
use App\Models\Course;
use App\Models\SuccessStory;
use App\Models\University;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class SuccessStoryController extends Controller
{
    use TogglesHomepageFeature;

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'country']);

        $stories = SuccessStory::query()
            ->with('country:id,name,code')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($q) => $q
                ->where('student_name', 'like', "%{$search}%")
                ->orWhere('university', 'like', "%{$search}%")))
            ->when(in_array($filters['status'] ?? null, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when(($filters['status'] ?? null) === 'featured', fn ($query) => $query->where('is_featured', true))
            ->when($filters['country'] ?? null, fn ($query, string $country) => $query->where('country_id', $country))
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/SuccessStories/Index', [
            'stories' => $stories,
            'filters' => $filters,
            'countries' => $this->countryOptions(),
            ...$this->featuredInfo(SuccessStory::class),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/SuccessStories/Form', [
            'story' => null,
            ...$this->catalogOptions(),
            ...$this->featuredInfo(SuccessStory::class),
            'maxGallery' => SuccessStory::MAX_GALLERY,
            'nextSortOrder' => (int) SuccessStory::max('sort_order') + 10,
        ]);
    }

    public function store(SuccessStoryRequest $request): RedirectResponse
    {
        $data = $this->details($request);
        $data['photo'] = $this->storeImage($request, 'photo', 'stories');
        $data['video'] = $this->storeImage($request, 'video', 'stories/videos');
        $data['gallery'] = $this->storeGallery($request);

        SuccessStory::create($data);

        return redirect()->route('admin.success-stories.index')->with('success', 'Success story created successfully.');
    }

    public function edit(SuccessStory $successStory): Response
    {
        return Inertia::render('Admin/SuccessStories/Form', [
            'story' => $successStory,
            ...$this->catalogOptions(),
            ...$this->featuredInfo(SuccessStory::class),
            'maxGallery' => SuccessStory::MAX_GALLERY,
            'nextSortOrder' => $successStory->sort_order,
        ]);
    }

    public function update(SuccessStoryRequest $request, SuccessStory $successStory): RedirectResponse
    {
        $data = $this->details($request);
        $data['photo'] = $this->storeImage($request, 'photo', 'stories', $successStory->photo);

        $video = $successStory->video;
        if ($request->boolean('remove_video') && ! $request->hasFile('video')) {
            $this->deleteImage($video);
            $video = null;
        }
        $data['video'] = $this->storeImage($request, 'video', 'stories/videos', $video);

        $removed = array_intersect($successStory->gallery ?? [], $request->input('remove_gallery', []));
        foreach ($removed as $path) {
            $this->deleteImage($path);
        }
        $data['gallery'] = [...array_values(array_diff($successStory->gallery ?? [], $removed)), ...$this->storeGallery($request)];

        $successStory->update($data);

        return redirect()->route('admin.success-stories.index')->with('success', 'Success story updated successfully.');
    }

    public function destroy(SuccessStory $successStory): RedirectResponse
    {
        foreach ($successStory->storedFiles() as $path) {
            $this->deleteImage($path);
        }

        $successStory->delete();

        return redirect()->route('admin.success-stories.index')->with('success', 'Success story deleted successfully.');
    }

    /**
     * Add the story to, or remove it from, the homepage "Success stories" section.
     */
    public function toggleFeatured(SuccessStory $successStory): RedirectResponse
    {
        return $this->toggleHomepageFeature($successStory, 'stories');
    }

    /**
     * @return array<string, mixed>
     */
    private function details(SuccessStoryRequest $request): array
    {
        $data = $request->safe()->except(['photo', 'video', 'gallery', 'remove_gallery', 'remove_video']);

        // Names are kept as a snapshot so the story still reads well if the catalog entry is removed later.
        if ($data['university_id'] ?? null) {
            $data['university'] = University::whereKey($data['university_id'])->value('name');
        }

        if ($data['course_id'] ?? null) {
            $data['program'] = Course::whereKey($data['course_id'])->value('title');
        }

        return $data;
    }

    /**
     * @return array<int, string>
     */
    private function storeGallery(SuccessStoryRequest $request): array
    {
        return array_map(
            fn (UploadedFile $file): string => $file->store('stories/gallery', 'public'),
            $request->file('gallery', []),
        );
    }

    /**
     * Countries, universities and programs for the form's linked dropdowns.
     *
     * @return array{countries: array<int, array{value: string, label: string}>, universities: array<int, array{value: string, label: string, country_id: string}>, courses: array<int, array{value: string, label: string, university_id: string, intakes: array<int, string>}>}
     */
    private function catalogOptions(): array
    {
        return [
            'countries' => $this->countryOptions(),
            'universities' => University::orderBy('name')->get(['id', 'name', 'country_id'])
                ->map(fn (University $university): array => [
                    'value' => (string) $university->id,
                    'label' => $university->name,
                    'country_id' => (string) $university->country_id,
                ])->all(),
            'courses' => Course::orderBy('title')->get(['id', 'title', 'university_id', 'intakes'])
                ->map(fn (Course $course): array => [
                    'value' => (string) $course->id,
                    'label' => $course->title,
                    'university_id' => (string) $course->university_id,
                    'intakes' => $course->intakes ?? [],
                ])->all(),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function countryOptions(): array
    {
        return Country::orderBy('name')->get(['id', 'name'])
            ->map(fn (Country $country): array => ['value' => (string) $country->id, 'label' => $country->name])
            ->all();
    }
}
