<?php

namespace Database\Seeders;

use App\Models\AboutItem;
use App\Models\AboutSection;
use App\Models\Certification;
use Illuminate\Database\Seeder;

class CertificationSeeder extends Seeder
{
    public function run(): void
    {
        // certificate documents (images are uploaded from the admin; a placeholder shows until then)
        if (!Certification::exists()) {
            foreach (['ISO Certification', 'GST Registration', 'Import Export Code', 'Udyam Registration'] as $i => $title) {
                Certification::create(['title' => $title, 'sort_order' => $i + 1, 'status' => true]);
            }
        }

        $sections = [
            'cert_banner' => [
                'title' => 'Certifications & Registrations',
                'description' => 'Built on Trust. Backed by Credentials.',
            ],
            'cert_intro' => [
                'eyebrow' => 'TRUST & TRANSPARENCY',
                'title' => 'A Commitment to Standards. A Foundation of Trust.',
                'description' => implode("\n\n", [
                    'At Parijaat Handicraft, we believe that trust is built through transparency, responsible business practices and a commitment to professional standards.',
                    'Our company registrations and certifications reflect the credentials we hold as a business and give our customers and business partners greater confidence when working with us.',
                ]),
                'extra_title' => 'Our Promise',
                'extra_text' => 'We maintain transparency and make relevant business documentation accessible whenever required.',
                'button_text' => 'Verified Credentials',
                'button_link' => 'Available on request',
            ],
            'cert_list' => [
                'eyebrow' => 'VERIFIED BUSINESS CREDENTIALS',
                'title' => 'Our Official Certifications & Registrations.',
                'description' => 'Explore our available business registrations, certificates and official credentials. Each document represents an important part of our business identity and professional compliance.',
            ],
            'cert_standards' => [
                'eyebrow' => 'OUR BUSINESS COMMITMENT',
                'title' => 'Standards That Support Better Business.',
                'description' => 'We value responsible business practices, transparent communication and a quality-conscious approach in every business interaction.',
            ],
            'cert_cta' => [
                'eyebrow' => 'HERE TO HELP',
                'title' => 'Need More Information About Our Credentials?',
                'description' => 'For business verification, documentation requests or partnership-related enquiries, our team will be happy to assist you.',
                'button_text' => 'Contact Our Team',
                'button_link' => '/contact',
                'extra_title' => 'Mon – Sat, 10 AM – 7 PM',
                'extra_text' => 'Request documents directly',
            ],
        ];

        foreach ($sections as $key => $data) {
            AboutSection::firstOrCreate(['key' => $key], $data + ['status' => true]);
        }

        if (!AboutItem::where('section', 'cert_standards')->exists()) {
            $rows = [
                ['fa-solid fa-eye', 'Business Transparency', 'Clear and accessible business credentials.'],
                ['fa-solid fa-scale-balanced', 'Professional Standards', 'Commitment to applicable business requirements.'],
                ['fa-solid fa-award', 'Quality Consciousness', 'Attention to product selection and presentation.'],
                ['fa-solid fa-handshake', 'Trusted Relationships', 'Building lasting relationships with customers and partners.'],
            ];

            foreach ($rows as $i => [$icon, $title, $text]) {
                AboutItem::create([
                    'section' => 'cert_standards', 'icon' => $icon, 'title' => $title, 'text' => $text,
                    'sort_order' => $i + 1, 'status' => true,
                ]);
            }
        }
    }
}