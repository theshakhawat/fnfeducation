<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageBlockRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PageBlockController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/PageBlocks/Edit', [
            'blocks' => collect(config('blocks'))->map(fn (array $block, string $name): array => [
                'name' => $name,
                'label' => $block['label'],
                'description' => $block['description'] ?? null,
                'fields' => $this->fieldsForForm($block['fields']),
                'values' => Setting::block($name),
            ])->values(),
        ]);
    }

    public function update(PageBlockRequest $request, string $block): RedirectResponse
    {
        $current = Setting::block($block);
        $values = [];

        foreach ($request->fields() as $key => $field) {
            $values[$key] = $field['type'] === 'image'
                ? $this->imageValue($request, $key, $field, $current[$key])
                : $request->validated($key, $field['type'] === 'toggle' ? false : null);
        }

        Setting::saveBlock($block, $values);

        return back()->with('success', config("blocks.{$block}.label").' saved.');
    }

    /**
     * Keep, replace or reset an image. Bundled default photos are never deleted.
     *
     * @param  array<string, mixed>  $field
     */
    private function imageValue(PageBlockRequest $request, string $key, array $field, ?string $current): ?string
    {
        $uploaded = $current !== ($field['default'] ?? null) ? $current : null;

        if ($request->hasFile($key)) {
            $this->deleteImage($uploaded);

            return $request->file($key)->store('blocks', 'public');
        }

        if ($request->boolean("remove_{$key}")) {
            $this->deleteImage($uploaded);

            return $field['default'] ?? null;
        }

        return $current;
    }

    /**
     * Field definitions for the admin form, with the default image URL for image fields.
     *
     * @param  array<string, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    private function fieldsForForm(array $fields): array
    {
        return collect($fields)->map(function (array $field, string $key): array {
            $field['key'] = $key;

            if ($field['type'] === 'image') {
                $field['default_url'] = $field['default'] ? Storage::disk('public')->url($field['default']) : null;
            }

            if ($field['type'] === 'items') {
                $field['item'] = collect($field['item'])->map(fn (array $sub, string $subKey): array => [...$sub, 'key' => $subKey])->values()->all();
            }

            unset($field['default']);

            return $field;
        })->values()->all();
    }
}
