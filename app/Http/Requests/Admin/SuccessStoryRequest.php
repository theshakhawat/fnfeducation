<?php

namespace App\Http\Requests\Admin;

use App\Models\SuccessStory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SuccessStoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sort_order' => $this->filled('sort_order') ? $this->input('sort_order') : 0,
            'is_featured' => $this->boolean('is_featured'),
            'featured_order' => $this->filled('featured_order') ? $this->input('featured_order') : 0,
            'is_active' => $this->boolean('is_active'),
            'remove_video' => $this->boolean('remove_video'),
            'remove_gallery' => array_values((array) $this->input('remove_gallery', [])),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $creating = ! $this->route('success_story');

        return [
            'student_name' => ['required', 'string', 'max:255'],
            'country_id' => ['nullable', 'integer', Rule::exists('countries', 'id')],
            'university_id' => [
                'nullable', 'integer', 'required_with:course_id',
                Rule::exists('universities', 'id')->where('country_id', (int) $this->input('country_id')),
            ],
            'course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')->where('university_id', (int) $this->input('university_id'))],
            'university' => ['nullable', 'string', 'max:255'],
            'program' => ['nullable', 'string', 'max:255'],
            'intake' => ['nullable', 'string', 'max:50'],
            'headline' => ['required', 'string', 'max:200'],
            'story' => ['nullable', 'string', 'max:10000'],
            'photo' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery' => ['nullable', 'array', 'max:'.SuccessStory::MAX_GALLERY],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_gallery' => ['array'],
            'remove_gallery.*' => ['string'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:102400'],
            'remove_video' => ['boolean'],
            'video_url' => ['nullable', 'url', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                if (! SuccessStory::embedUrl($value)) {
                    $fail('Please paste a YouTube or Vimeo video link.');
                }
            }],
            'is_featured' => ['boolean'],
            'featured_order' => ['integer', 'min:0', 'max:65000'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:65000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var SuccessStory|null $story */
                $story = $this->route('success_story');
                $kept = array_diff($story?->gallery ?? [], $this->input('remove_gallery', []));
                $total = count($kept) + count($this->file('gallery', []));

                if ($total > SuccessStory::MAX_GALLERY) {
                    $validator->errors()->add('gallery', 'A story can have at most '.SuccessStory::MAX_GALLERY.' gallery photos.');
                }

                if ($this->boolean('is_featured') && ! $story?->is_featured && SuccessStory::featuredLimitReached()) {
                    $validator->errors()->add('is_featured', 'The homepage already shows '.SuccessStory::MAX_FEATURED.' stories. Remove one before adding another.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'university_id.exists' => 'Choose a university from the selected country.',
            'university_id.required_with' => 'Choose a university before choosing a program.',
            'course_id.exists' => 'Choose a program offered by the selected university.',
            'video.max' => 'The video may not be larger than 100 MB.',
            'video.mimetypes' => 'The video must be an MP4, WEBM or MOV file.',
            'gallery.*.image' => 'Each gallery file must be an image.',
            'gallery.*.max' => 'Each gallery photo may not be larger than 4 MB.',
        ];
    }
}
