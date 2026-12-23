<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\TogglesHomepageFeature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CountryRequest;
use App\Models\Country;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CountryController extends Controller
{
    use TogglesHomepageFeature;

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $countries = Country::query()
            ->withCount('universities')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->when(in_array($filters['status'] ?? null, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when(($filters['status'] ?? null) === 'featured', fn ($query) => $query->featured())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Countries/Index', [
            'countries' => $countries,
            'filters' => $filters,
            ...$this->featuredInfo(Country::class),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Countries/Form', ['country' => null, ...$this->featuredInfo(Country::class)]);
    }

    public function store(CountryRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['flag', 'cover_image']);
        $data['flag'] = $this->storeImage($request, 'flag', 'countries/flags');
        $data['cover_image'] = $this->storeImage($request, 'cover_image', 'countries/covers');

        Country::create($data);

        return redirect()->route('admin.countries.index')->with('success', 'Country created successfully.');
    }

    public function edit(Country $country): Response
    {
        return Inertia::render('Admin/Countries/Form', ['country' => $country, ...$this->featuredInfo(Country::class)]);
    }

    public function update(CountryRequest $request, Country $country): RedirectResponse
    {
        $data = $request->safe()->except(['flag', 'cover_image']);
        $data['flag'] = $this->storeImage($request, 'flag', 'countries/flags', $country->flag);
        $data['cover_image'] = $this->storeImage($request, 'cover_image', 'countries/covers', $country->cover_image);

        $country->update($data);

        return redirect()->route('admin.countries.index')->with('success', 'Country updated successfully.');
    }

    public function destroy(Country $country): RedirectResponse
    {
        if ($country->universities()->exists()) {
            return back()->with('error', 'This country has universities. Delete or move them first.');
        }

        $this->deleteImage($country->flag);
        $this->deleteImage($country->cover_image);
        $country->delete();

        return redirect()->route('admin.countries.index')->with('success', 'Country deleted successfully.');
    }

    /**
     * Add the country to, or remove it from, the homepage "Study destinations" section.
     */
    public function toggleFeatured(Country $country): RedirectResponse
    {
        return $this->toggleHomepageFeature($country, 'countries');
    }
}
