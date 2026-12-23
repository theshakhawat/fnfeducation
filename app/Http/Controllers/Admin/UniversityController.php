<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\TogglesHomepageFeature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UniversityRequest;
use App\Models\Country;
use App\Models\University;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class UniversityController extends Controller
{
    use TogglesHomepageFeature;

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'country', 'status']);

        $universities = University::query()
            ->with('country:id,name')
            ->withCount('courses')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")))
            ->when($filters['country'] ?? null, fn ($query, $countryId) => $query->where('country_id', $countryId))
            ->when(in_array($filters['status'] ?? null, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when(($filters['status'] ?? null) === 'featured', fn ($query) => $query->where('is_featured', true))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Universities/Index', [
            ...$this->featuredInfo(University::class),
            'universities' => $universities,
            'filters' => $filters,
            'countries' => $this->countryOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Universities/Form', [
            ...$this->featuredInfo(University::class),
            'university' => null,
            'countries' => $this->countryOptions(),
        ]);
    }

    public function store(UniversityRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'cover_image']);
        $data['logo'] = $this->storeImage($request, 'logo', 'universities/logos');
        $data['cover_image'] = $this->storeImage($request, 'cover_image', 'universities/covers');

        University::create($data);

        return redirect()->route('admin.universities.index')->with('success', 'University created successfully.');
    }

    public function edit(University $university): Response
    {
        return Inertia::render('Admin/Universities/Form', [
            ...$this->featuredInfo(University::class),
            'university' => $university,
            'countries' => $this->countryOptions(),
        ]);
    }

    public function update(UniversityRequest $request, University $university): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'cover_image']);
        $data['logo'] = $this->storeImage($request, 'logo', 'universities/logos', $university->logo);
        $data['cover_image'] = $this->storeImage($request, 'cover_image', 'universities/covers', $university->cover_image);

        $university->update($data);

        return redirect()->route('admin.universities.index')->with('success', 'University updated successfully.');
    }

    public function destroy(University $university): RedirectResponse
    {
        if ($university->courses()->exists()) {
            return back()->with('error', 'This university has courses. Delete them first.');
        }

        $this->deleteImage($university->logo);
        $this->deleteImage($university->cover_image);
        $university->delete();

        return redirect()->route('admin.universities.index')->with('success', 'University deleted successfully.');
    }

    /**
     * Add the university to, or remove it from, the homepage "Partner universities" section.
     */
    public function toggleFeatured(University $university): RedirectResponse
    {
        return $this->toggleHomepageFeature($university, 'universities');
    }

    /**
     * @return Collection<int, Country>
     */
    private function countryOptions(): Collection
    {
        return Country::orderBy('name')->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']);
    }
}
