<?php

/*
|--------------------------------------------------------------------------
| Editable Page Blocks
|--------------------------------------------------------------------------
|
| Content admins edit from Admin → Page Blocks. Each block lists its fields:
|
|   type     text | textarea | link | toggle | image | list (of strings) | items (of sub-fields)
|   default  the value used until an admin saves the block
|   group    heading the field is shown under in the admin form
|
| Images default to a bundled photo on the public disk (storage/app/public/site).
| "shared" blocks are sent with every page; others only with their own page.
|
*/

$button = fn (string $label, string $url, string $group, string $prefix): array => [
    "{$prefix}_label" => ['type' => 'text', 'label' => 'Button text', 'default' => $label, 'max' => 40, 'group' => $group],
    "{$prefix}_url" => ['type' => 'link', 'label' => 'Button link', 'default' => $url, 'group' => $group],
];

return [

    'journey' => [
        'label' => 'Study abroad steps',
        'description' => 'The numbered "how it works" steps on the Home, Services and About pages.',
        'shared' => true,
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'default' => 'Your journey', 'max' => 60],
            'title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Study abroad in 4 simple steps', 'max' => 120, 'required' => true],
            'steps' => [
                'type' => 'items',
                'label' => 'Steps',
                'max_items' => 6,
                'item' => [
                    'title' => ['type' => 'text', 'label' => 'Step title', 'max' => 60, 'required' => true],
                    'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 200],
                ],
                'default' => [
                    ['title' => 'Book a free session', 'text' => 'Visit our office and talk to a counsellor about your study plans.'],
                    ['title' => 'Choose your course', 'text' => 'Shortlist the right course, university and destination.'],
                    ['title' => 'Apply & get an offer', 'text' => 'We handle your application and track it to an offer letter.'],
                    ['title' => 'Visa & fly', 'text' => 'Get visa support and pre-departure guidance, then take off.'],
                ],
            ],
        ],
    ],

    'why_us' => [
        'label' => 'Why choose us (homepage)',
        'description' => 'The photo with reasons to choose FNF Education on the homepage.',
        'shared' => false,
        'fields' => [
            'image' => ['type' => 'image', 'label' => 'Photo', 'default' => 'site/students.jpg'],
            'show_badge' => ['type' => 'toggle', 'label' => 'Show the "courses across countries" card on the photo', 'default' => true],
            'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'default' => 'Why FNF Education', 'max' => 60],
            'title' => ['type' => 'text', 'label' => 'Title', 'default' => 'A partner you can trust with your future', 'max' => 120, 'required' => true],
            'text' => [
                'type' => 'textarea',
                'label' => 'Description',
                'default' => 'Choosing where and what to study is a big decision. Our counsellors give honest, personalised advice so you can make it with confidence.',
                'max' => 400,
            ],
            'points' => [
                'type' => 'list',
                'label' => 'Reasons (with tick marks)',
                'max_items' => 8,
                'max' => 120,
                'default' => [
                    'Counsellors who know each destination and its entry requirements',
                    'Transparent guidance with no hidden charges for counselling',
                    'Regular updates on your application from your own counsellor',
                    'Support from first enquiry until you settle in abroad',
                ],
            ],
            ...$button('Talk to a counsellor', '/book-consultation', 'Button', 'button'),
        ],
    ],

    'cta' => [
        'label' => 'Call-to-action banner',
        'description' => 'The red "Ready to start…" banner near the bottom of most pages.',
        'shared' => true,
        'fields' => [
            'image' => ['type' => 'image', 'label' => 'Background photo', 'default' => 'site/campus.jpg'],
            'title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Ready to start your study abroad journey?', 'max' => 120, 'required' => true],
            'text' => ['type' => 'textarea', 'label' => 'Text', 'default' => 'Book a free counselling session today and get a personalised plan for your studies abroad.', 'max' => 300],
            ...$button('Book a free consultation', '/book-consultation', 'First button', 'primary'),
            ...$button('Explore courses', '/courses', 'Second button (leave the text empty to hide it)', 'secondary'),
        ],
    ],

    'footer' => [
        'label' => 'Footer',
        'description' => 'The dark section at the bottom of every page. Contact details come from Site Settings, icons from Social Links.',
        'shared' => true,
        'fields' => [
            'about' => [
                'type' => 'textarea',
                'label' => 'Text under the logo',
                'default' => 'We guide Bangladeshi students to the right course, university and country, from the first counselling session to the day they fly.',
                'max' => 300,
                'group' => 'About',
            ],
            'show_social' => ['type' => 'toggle', 'label' => 'Show social media icons', 'default' => true, 'group' => 'About'],
            'destinations_enabled' => ['type' => 'toggle', 'label' => 'Show the destinations column', 'default' => true, 'group' => 'Destinations column'],
            'destinations_title' => ['type' => 'text', 'label' => 'Column title', 'default' => 'Study destinations', 'max' => 40, 'group' => 'Destinations column'],
            'links_enabled' => ['type' => 'toggle', 'label' => 'Show the links column', 'default' => true, 'group' => 'Links column'],
            'links_title' => ['type' => 'text', 'label' => 'Column title', 'default' => 'Quick links', 'max' => 40, 'group' => 'Links column'],
            'links' => [
                'type' => 'items',
                'label' => 'Links',
                'max_items' => 10,
                'group' => 'Links column',
                'item' => [
                    'label' => ['type' => 'text', 'label' => 'Text', 'max' => 40, 'required' => true],
                    'url' => ['type' => 'link', 'label' => 'Link', 'required' => true],
                ],
                'default' => [
                    ['label' => 'Find a course', 'url' => '/courses'],
                    ['label' => 'Universities', 'url' => '/universities'],
                    ['label' => 'Our services', 'url' => '/services'],
                    ['label' => 'Success stories', 'url' => '/success-stories'],
                    ['label' => 'About us', 'url' => '/about'],
                    ['label' => 'Contact us', 'url' => '/contact'],
                    ['label' => 'Book a free consultation', 'url' => '/book-consultation'],
                ],
            ],
            'contact_enabled' => ['type' => 'toggle', 'label' => 'Show the contact column', 'default' => true, 'group' => 'Contact column'],
            'contact_title' => ['type' => 'text', 'label' => 'Column title', 'default' => 'Get in touch', 'max' => 40, 'group' => 'Contact column'],
            'copyright' => [
                'type' => 'text',
                'label' => 'Copyright line',
                'default' => '© {year} FNF Education. All rights reserved.',
                'max' => 120,
                'hint' => '{year} is replaced with the current year.',
                'group' => 'Bottom line',
            ],
            'tagline' => ['type' => 'text', 'label' => 'Right-hand text', 'default' => 'Your trusted study abroad partner in Bangladesh', 'max' => 120, 'group' => 'Bottom line'],
        ],
    ],

    'services_page' => [
        'label' => 'Services page',
        'description' => 'The banner and headings of the Our Services page. The services themselves are managed under Services.',
        'shared' => false,
        'fields' => [
            'hero_image' => ['type' => 'image', 'label' => 'Banner photo', 'default' => 'site/graduates.jpg', 'group' => 'Banner'],
            'hero_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Support at', 'max' => 120, 'required' => true, 'group' => 'Banner'],
            'hero_highlight' => ['type' => 'text', 'label' => 'Highlighted words (red)', 'default' => 'every step', 'max' => 60, 'group' => 'Banner'],
            'hero_title_end' => ['type' => 'text', 'label' => 'Title ending', 'default' => 'of your journey', 'max' => 60, 'group' => 'Banner'],
            'hero_text' => [
                'type' => 'textarea',
                'label' => 'Text',
                'default' => 'From choosing a course to settling in abroad, our counsellors take care of the details so you can focus on your future.',
                'max' => 300,
                'group' => 'Banner',
            ],
            ...$button('Book a free consultation', '/book-consultation', 'Banner', 'hero_primary'),
            ...$button('Find a course', '/courses', 'Banner', 'hero_secondary'),
            'list_eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'default' => 'What we offer', 'max' => 60, 'group' => 'Services list'],
            'list_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Our services', 'max' => 120, 'required' => true, 'group' => 'Services list'],
            'list_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => 'Everything you need to study abroad, under one roof.', 'max' => 300, 'group' => 'Services list'],
            ...$button('Get started', '/book-consultation', 'Button under each service', 'detail'),
            'journey_enabled' => ['type' => 'toggle', 'label' => 'Show the study abroad steps', 'default' => true, 'group' => 'More sections'],
            'cta_enabled' => ['type' => 'toggle', 'label' => 'Show the call-to-action banner', 'default' => true, 'group' => 'More sections'],
        ],
    ],

    'about_page' => [
        'label' => 'About page',
        'description' => 'Everything on the About Us page. Contact details come from Site Settings.',
        'shared' => false,
        'fields' => [
            'hero_image' => ['type' => 'image', 'label' => 'Banner photo', 'default' => 'site/campus.jpg', 'group' => 'Banner'],
            'hero_title' => ['type' => 'text', 'label' => 'Title', 'default' => "Helping Bangladeshi students study at the world's best universities", 'max' => 160, 'required' => true, 'group' => 'Banner'],
            'hero_text' => [
                'type' => 'textarea',
                'label' => 'Text',
                'default' => 'FNF Education is a study abroad consultancy based in Dhaka. We guide students through every step — choosing a course, applying, securing scholarships and getting their visa.',
                'max' => 400,
                'group' => 'Banner',
            ],
            ...$button('Book a free consultation', '/book-consultation', 'Banner', 'hero_primary'),
            ...$button('Read success stories', '/success-stories', 'Banner', 'hero_secondary'),

            'who_eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'default' => 'Who we are', 'max' => 60, 'group' => 'Who we are'],
            'who_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Your trusted partner for studying abroad', 'max' => 120, 'required' => true, 'group' => 'Who we are'],
            'who_text' => [
                'type' => 'textarea',
                'label' => 'Text',
                'default' => "Studying abroad is one of the biggest decisions of your life. At FNF Education, our counsellors sit down with every student to understand their academic background, goals and budget — and then build a plan that fits.\n\nWe work with universities in {countries}. From the first counselling session to pre-departure briefing, one dedicated team stays with you all the way.",
                'max' => 2000,
                'rows' => 6,
                'hint' => 'Leave a blank line between paragraphs. {countries} is replaced with your active countries.',
                'group' => 'Who we are',
            ],
            'who_numbers' => ['type' => 'toggle', 'label' => 'Show the number cards (destinations, universities…)', 'default' => true, 'group' => 'Who we are'],
            'who_image' => ['type' => 'image', 'label' => 'Main photo', 'default' => 'site/students.jpg', 'group' => 'Who we are'],
            'who_small_image' => ['type' => 'image', 'label' => 'Small overlapping photo', 'default' => 'site/graduates.jpg', 'group' => 'Who we are'],

            'mission_title' => ['type' => 'text', 'label' => 'Mission title', 'default' => 'Our mission', 'max' => 60, 'group' => 'Mission & vision'],
            'mission_text' => [
                'type' => 'textarea',
                'label' => 'Mission text',
                'default' => 'To make international education accessible to every ambitious student in Bangladesh through honest advice, transparent processes and personal support.',
                'max' => 500,
                'group' => 'Mission & vision',
            ],
            'vision_title' => ['type' => 'text', 'label' => 'Vision title', 'default' => 'Our vision', 'max' => 60, 'group' => 'Mission & vision'],
            'vision_text' => [
                'type' => 'textarea',
                'label' => 'Vision text',
                'default' => 'To be the most trusted study abroad partner in Bangladesh — known for students who succeed at their universities and in their careers.',
                'max' => 500,
                'group' => 'Mission & vision',
            ],

            'values_eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'default' => 'Our values', 'max' => 60, 'group' => 'Values'],
            'values_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'What we stand for', 'max' => 120, 'group' => 'Values'],
            'values' => [
                'type' => 'items',
                'label' => 'Values',
                'max_items' => 8,
                'group' => 'Values',
                'item' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60, 'required' => true],
                    'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 200],
                ],
                'default' => [
                    ['title' => 'Honesty first', 'text' => 'Realistic advice about your chances, costs and options — never false promises.'],
                    ['title' => 'Student-centred', 'text' => 'Your goals, budget and background shape every recommendation we make.'],
                    ['title' => 'End-to-end support', 'text' => 'One team from your first question to your first day on campus.'],
                    ['title' => 'Free counselling', 'text' => 'Expert guidance with no counselling fee and no obligation.'],
                ],
            ],

            'services_enabled' => ['type' => 'toggle', 'label' => 'Show this section', 'default' => true, 'group' => 'Services & countries'],
            'services_eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'default' => 'What we do', 'max' => 60, 'group' => 'Services & countries'],
            'services_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Services under one roof', 'max' => 120, 'group' => 'Services & countries'],
            'countries_title' => ['type' => 'text', 'label' => 'Countries box title', 'default' => 'Countries we work with', 'max' => 60, 'group' => 'Services & countries'],

            'journey_enabled' => ['type' => 'toggle', 'label' => 'Show the study abroad steps', 'default' => true, 'group' => 'More sections'],
            'stories_enabled' => ['type' => 'toggle', 'label' => 'Show success stories', 'default' => true, 'group' => 'More sections'],
            'stories_eyebrow' => ['type' => 'text', 'label' => 'Stories small heading', 'default' => 'Success stories', 'max' => 60, 'group' => 'More sections'],
            'stories_title' => ['type' => 'text', 'label' => 'Stories title', 'default' => 'Students who made it', 'max' => 120, 'group' => 'More sections'],
            'cta_enabled' => ['type' => 'toggle', 'label' => 'Show the call-to-action banner', 'default' => true, 'group' => 'More sections'],

            'contact_enabled' => ['type' => 'toggle', 'label' => 'Show this section', 'default' => true, 'group' => 'Contact'],
            'contact_eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'default' => 'Contact us', 'max' => 60, 'group' => 'Contact'],
            'contact_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Visit our office', 'max' => 120, 'group' => 'Contact'],
            'contact_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => 'Walk in during office hours or book a time so a counsellor is ready for you.', 'max' => 300, 'group' => 'Contact'],
            'contact_map' => ['type' => 'toggle', 'label' => 'Show the Google map of the office address', 'default' => true, 'group' => 'Contact'],
            ...$button('Book a free consultation', '/book-consultation', 'Contact', 'contact_button'),
        ],
    ],

    'contact_page' => [
        'label' => 'Contact Us page',
        'description' => 'The Contact Us page. Phone, email, address and office hours come from Site Settings.',
        'fields' => [
            'hero_image' => ['type' => 'image', 'label' => 'Header background photo', 'default' => 'site/campus.jpg', 'group' => 'Page header'],
            'hero_eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'default' => 'Contact us', 'max' => 60, 'group' => 'Page header'],
            'hero_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'We would love to hear from you', 'max' => 120, 'required' => true, 'group' => 'Page header'],
            'hero_text' => [
                'type' => 'textarea',
                'label' => 'Text',
                'default' => 'Questions about universities, scholarships or visas? Send us a message, call us or visit our office in Dhaka — a counsellor will get back to you within one working day.',
                'max' => 400,
                'group' => 'Page header',
            ],

            'info_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Office details', 'max' => 80, 'group' => 'Contact details'],
            'office_name' => ['type' => 'text', 'label' => 'Office name', 'default' => 'FNF Education — Head office', 'max' => 100, 'group' => 'Contact details'],
            'whatsapp_enabled' => ['type' => 'toggle', 'label' => 'Show a "Chat on WhatsApp" button (uses the phone number)', 'default' => true, 'group' => 'Contact details'],
            'hours' => [
                'type' => 'items',
                'label' => 'Opening hours',
                'max_items' => 7,
                'group' => 'Contact details',
                'item' => [
                    'days' => ['type' => 'text', 'label' => 'Days', 'max' => 40, 'required' => true],
                    'time' => ['type' => 'text', 'label' => 'Time', 'max' => 40],
                ],
                'default' => [
                    ['days' => 'Saturday – Thursday', 'time' => '10:00 AM – 7:00 PM'],
                    ['days' => 'Friday', 'time' => 'Closed'],
                ],
            ],

            'form_title' => ['type' => 'text', 'label' => 'Title', 'default' => 'Send us a message', 'max' => 80, 'required' => true, 'group' => 'Message form'],
            'form_text' => ['type' => 'textarea', 'label' => 'Text', 'default' => 'Fill in the form and our team will call or email you back.', 'max' => 300, 'group' => 'Message form'],
            'form_button' => ['type' => 'text', 'label' => 'Send button text', 'default' => 'Send message', 'max' => 40, 'required' => true, 'group' => 'Message form'],
            'success_message' => ['type' => 'text', 'label' => 'Message shown after sending', 'default' => 'Thank you! Your message has been sent. We will get back to you soon.', 'max' => 200, 'required' => true, 'group' => 'Message form'],

            'map_enabled' => ['type' => 'toggle', 'label' => 'Show the Google map of the office address', 'default' => true, 'group' => 'More sections'],
            'cta_enabled' => ['type' => 'toggle', 'label' => 'Show the call-to-action banner', 'default' => false, 'group' => 'More sections'],
        ],
    ],

];
