<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    /**
     * @var array<int, array{title: string, icon: string, short: string, description: string}>
     */
    private const SERVICES = [
        [
            'title' => 'Free expert counselling',
            'icon' => 'messages-square',
            'short' => 'One-to-one guidance to match your goals, budget and academic profile with the right options.',
            'description' => "Every journey starts with a conversation. Our counsellors take time to understand your academic background, career goals, budget and preferred destinations.\n\nYou get honest, personalised advice on which countries, universities and courses suit you best — with no counselling fee and no obligation.",
        ],
        [
            'title' => 'Course & university selection',
            'icon' => 'book-open-check',
            'short' => 'Shortlist programs and institutions that fit your grades, interests and career plans.',
            'description' => "Choosing from thousands of programs can be overwhelming. We compare entry requirements, tuition fees, rankings, intakes and graduate outcomes for you.\n\nTogether we build a realistic shortlist that balances ambitious and safe choices, so you apply with confidence.",
        ],
        [
            'title' => 'Application processing',
            'icon' => 'file-check',
            'short' => 'We prepare, review and submit your applications and follow up until you get an offer.',
            'description' => "We help you prepare every document — academic transcripts, statement of purpose, recommendation letters and CV — and check each one before submission.\n\nAfter you apply, we follow up with universities on your behalf and keep you updated until you receive your offer letter.",
        ],
        [
            'title' => 'Scholarship guidance',
            'icon' => 'hand-coins',
            'short' => 'Find scholarships and funding you are eligible for and build a stronger application.',
            'description' => "Many universities offer scholarships and tuition discounts for international students. We identify the ones that match your profile and deadlines.\n\nWe also help you strengthen your scholarship essays and applications to improve your chances.",
        ],
        [
            'title' => 'Visa assistance',
            'icon' => 'stamp',
            'short' => 'Document checklists, financial guidance and interview preparation for your student visa.',
            'description' => "Student visa rules differ for every country. We give you an up-to-date checklist, review your financial documents and guide you through each step of the application.\n\nWhere an interview is required, we run mock interviews so you know exactly what to expect.",
        ],
        [
            'title' => 'Pre-departure support',
            'icon' => 'plane-takeoff',
            'short' => 'Accommodation, travel and arrival briefings so you are ready for life abroad.',
            'description' => "Once your visa is approved, we help you plan the move: finding accommodation, booking travel, arranging health cover and understanding what to pack.\n\nOur pre-departure briefing covers banking, part-time work rules, culture and settling in, so your first weeks abroad go smoothly.",
        ],
        [
            'title' => 'English test preparation',
            'icon' => 'languages',
            'short' => 'Guidance and practice resources for IELTS and other English language tests.',
            'description' => "Most universities require proof of English proficiency. We advise you on which test to take and the score you need for your chosen courses.\n\nWe share preparation resources and practice tips so you can reach your target score.",
        ],
        [
            'title' => 'Accommodation help',
            'icon' => 'house',
            'short' => 'Find safe, affordable student housing close to your campus.',
            'description' => "We explain your options — university halls, private student residences and shared housing — along with typical costs in each city.\n\nWe help you compare and apply early so you have somewhere to stay when you arrive.",
        ],
    ];

    /**
     * Safe to run again: existing services are kept as they are, and an image is
     * only added when the service does not have one yet (never overwrites an upload).
     */
    public function run(): void
    {
        foreach (self::SERVICES as $index => $data) {
            $slug = Str::slug($data['title']);
            $service = Service::firstWhere('slug', $slug);

            if (! $service) {
                $service = Service::create([
                    'title' => $data['title'],
                    'slug' => $slug,
                    'icon' => $data['icon'],
                    'short_description' => $data['short'],
                    'description' => $data['description'],
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ]);
            }

            if (! $service->image && ($image = $this->storeImage($slug))) {
                $service->update(['image' => $image]);
            }
        }
    }

    /**
     * Copy the bundled photo (resources/images/services/{slug}.jpg) into storage.
     */
    private function storeImage(string $slug): ?string
    {
        $source = resource_path("images/services/{$slug}.jpg");

        if (! File::exists($source)) {
            return null;
        }

        $path = "services/{$slug}.jpg";
        Storage::disk('public')->put($path, File::get($source));

        return $path;
    }
}
