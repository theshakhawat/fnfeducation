<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Course;
use App\Models\SuccessStory;
use App\Models\University;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Sample success stories for development. Replace them with real students from the admin panel.
 */
class SuccessStorySeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, country: string, university: string, program: string, intake: string, headline: string, story: string, photo: int, gallery: array<int, int>, featured: bool}>
     */
    private const STORIES = [
        [
            'name' => 'Tasnim Rahman', 'country' => 'GB', 'university' => 'University of Manchester', 'program' => 'MSc Data Science', 'intake' => 'September 2025',
            'headline' => 'From Dhaka to Manchester with a 50% scholarship — FNF made every step simple.',
            'story' => "I always dreamed of studying data science in the UK, but I didn't know where to start. My counsellor at FNF Education helped me shortlist universities that matched my CGPA and budget.\n\nThey reviewed my statement of purpose three times, helped me apply for a scholarship and prepared me for the visa interview. Today I'm studying in Manchester and working part-time on campus.",
            'photo' => 1, 'gallery' => [4, 5], 'featured' => true,
        ],
        [
            'name' => 'Arif Hossain', 'country' => 'CA', 'university' => 'University of Toronto', 'program' => 'MEng Electrical Engineering', 'intake' => 'January 2025',
            'headline' => 'My Canadian study permit was approved in five weeks.',
            'story' => "Canada's study permit process felt complicated, especially the financial documents. The FNF team gave me a clear checklist and checked every paper before submission.\n\nMy permit came through in five weeks. They even connected me with other Bangladeshi students in Toronto before I flew.",
            'photo' => 2, 'gallery' => [6], 'featured' => true,
        ],
        [
            'name' => 'Nusrat Jahan', 'country' => 'AU', 'university' => 'Monash University', 'program' => 'Master of Public Health', 'intake' => 'February 2025',
            'headline' => 'Honest advice, no pressure — and an offer from my first-choice university.',
            'story' => "What I liked most was the honesty. My counsellor told me which universities were realistic and which were a stretch.\n\nI received offers from three universities and chose Monash. FNF also helped me find accommodation near campus.",
            'photo' => 6, 'gallery' => [], 'featured' => true,
        ],
        [
            'name' => 'Mahmudul Hasan', 'country' => 'US', 'university' => 'Arizona State University', 'program' => 'MS Computer Science', 'intake' => 'August 2024',
            'headline' => 'The mock visa interviews gave me the confidence I needed.',
            'story' => "The F-1 visa interview was my biggest worry. FNF ran two mock interviews with me and helped me explain my study plan clearly.\n\nMy visa was approved on the first attempt and I'm now in my second semester.",
            'photo' => 3, 'gallery' => [], 'featured' => false,
        ],
        [
            'name' => 'Farhana Akter', 'country' => 'NZ', 'university' => 'University of Auckland', 'program' => 'Master of Business Analytics', 'intake' => 'July 2025',
            'headline' => 'I found a course in New Zealand I had never even heard of — and it was perfect.',
            'story' => "I came in thinking only about the UK, but my counsellor suggested New Zealand based on my profile and budget.\n\nThe Business Analytics program at Auckland was exactly what I wanted, with post-study work rights too.",
            'photo' => 5, 'gallery' => [], 'featured' => false,
        ],
        [
            'name' => 'Sakib Chowdhury', 'country' => 'IE', 'university' => 'University College Dublin', 'program' => 'MSc Finance', 'intake' => 'September 2024',
            'headline' => 'From IELTS preparation to landing in Dublin, they were with me all the way.',
            'story' => "My first IELTS score wasn't enough. FNF guided my preparation and I improved to 7.0 on my second attempt.\n\nAfter that, the application and visa went smoothly. Dublin feels like home now.",
            'photo' => 7, 'gallery' => [], 'featured' => false,
        ],
        [
            'name' => 'Rafiq Islam', 'country' => 'MY', 'university' => "Taylor's University", 'program' => 'BSc Computer Science', 'intake' => 'March 2025',
            'headline' => 'An affordable degree abroad, right after HSC.',
            'story' => "I wanted to study abroad right after HSC without a huge budget. FNF showed me great options in Malaysia.\n\nThe whole process, from application to visa, took less than two months.",
            'photo' => 8, 'gallery' => [], 'featured' => false,
        ],
        [
            'name' => 'Sumaiya Karim', 'country' => 'GB', 'university' => 'University of Leeds', 'program' => 'MA International Relations', 'intake' => 'September 2024',
            'headline' => 'Graduation day in Leeds — a dream that started in FNF’s office.',
            'story' => "Last year I sat in FNF's office not sure if studying abroad was possible for me. This year I graduated from the University of Leeds.\n\nThank you to the whole team for believing in me.",
            'photo' => 4, 'gallery' => [5, 1], 'featured' => false,
        ],
    ];

    public function run(): void
    {
        $countries = Country::pluck('id', 'code');

        foreach (self::STORIES as $index => $data) {
            if (SuccessStory::where('student_name', $data['name'])->exists()) {
                continue;
            }

            $university = University::where('name', $data['university'])->first(['id']);

            SuccessStory::create([
                'student_name' => $data['name'],
                'country_id' => $countries[$data['country']] ?? null,
                'university_id' => $university?->id,
                'course_id' => $university ? Course::where('university_id', $university->id)->where('title', $data['program'])->value('id') : null,
                'university' => $data['university'],
                'program' => $data['program'],
                'intake' => $data['intake'],
                'headline' => $data['headline'],
                'story' => $data['story'],
                'photo' => $this->storePhoto($data['photo']),
                'gallery' => array_values(array_filter(array_map(fn (int $photo): ?string => $this->storePhoto($photo), $data['gallery']))),
                'is_featured' => $data['featured'],
                'featured_order' => ($index + 1) * 10,
                'is_active' => true,
                'sort_order' => ($index + 1) * 10,
            ]);
        }
    }

    /**
     * Copy a bundled photo (resources/images/stories/story-{n}.jpg) into storage.
     */
    private function storePhoto(int $number): ?string
    {
        $source = resource_path("images/stories/story-{$number}.jpg");

        if (! File::exists($source)) {
            return null;
        }

        $path = "stories/story-{$number}.jpg";
        Storage::disk('public')->put($path, File::get($source));

        return $path;
    }
}
