<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use Illuminate\Database\Seeder;

class ContactMessageSeeder extends Seeder
{
    /**
     * A few sample messages so the admin inbox is not empty on a fresh install.
     *
     * @var array<int, array{name: string, phone: string, email: string|null, subject: string, message: string, read: bool}>
     */
    private const MESSAGES = [
        [
            'name' => 'Rakib Hasan',
            'phone' => '01711000111',
            'email' => 'rakib@example.com',
            'subject' => 'Scholarship for MSc in the UK',
            'message' => 'Assalamu alaikum. I finished my BSc in CSE with CGPA 3.45. Are there scholarships for a UK master\'s in September?',
            'read' => false,
        ],
        [
            'name' => 'Mithila Akter',
            'phone' => '01822000222',
            'email' => null,
            'subject' => 'Office visit on Saturday',
            'message' => 'Can my father and I visit your office this Saturday afternoon to talk about studying in Canada?',
            'read' => true,
        ],
    ];

    public function run(): void
    {
        foreach (self::MESSAGES as $message) {
            ContactMessage::firstOrCreate(
                ['phone' => $message['phone'], 'subject' => $message['subject']],
                [
                    'name' => $message['name'],
                    'email' => $message['email'],
                    'message' => $message['message'],
                    'read_at' => $message['read'] ? now() : null,
                ],
            );
        }
    }
}
