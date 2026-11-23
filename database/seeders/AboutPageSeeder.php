<?php

namespace Database\Seeders;

use App\Models\AboutItem;
use App\Models\AboutSection;
use Illuminate\Database\Seeder;

class AboutPageSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            'banner' => [
                'title' => 'About Us',
                'description' => 'Celebrating Craftsmanship. Creating Timeless Beauty.',
            ],
            'who' => [
                'eyebrow' => 'OUR STORY & HERITAGE',
                'title' => 'More Than Handicrafts. A Celebration of Indian Heritage.',
                'description' => implode("\n\n", [
                    'Parijaat Handicraft is dedicated to bringing the beauty of traditional Indian craftsmanship into modern living. We offer a thoughtfully curated range of decorative and functional products that reflect artistic heritage, intricate detailing and timeless appeal.',
                    'From elegant brass décor and religious artefacts to distinctive home accessories and handcrafted treasures, our collections celebrate the creativity and skill behind every design.',
                    'Our focus is on connecting customers and businesses with distinctive handicraft products through quality-conscious sourcing, careful selection and a commitment to customer satisfaction.',
                ]),
                'extra_title' => 'Our Philosophy',
                'extra_text' => 'We believe every handcrafted creation carries a story – of creativity, culture and the hands that bring it to life.',
            ],
            'stats' => [
                'eyebrow' => 'OUR JOURNEY IN NUMBERS',
                'title' => 'Growing Through Craftsmanship & Trust.',
            ],
            'expertise' => [
                'eyebrow' => 'WHAT WE DO',
                'title' => 'Bringing Traditional Artistry Into Modern Spaces.',
                'description' => 'At Parijaat Handicraft, we celebrate the versatility of Indian handicrafts through a diverse collection of decorative, spiritual and functional products. Our focus is on distinctive designs that combine cultural inspiration with everyday usability.',
                'extra_title' => 'Our Areas of Expertise',
                'button_text' => 'Explore Our Collections',
                'button_link' => '/products',
            ],
            'vision' => [
                'title' => 'Our Vision & Mission',
            ],
            'advantage' => [
                'eyebrow' => 'THE PARIJAAT ADVANTAGE',
                'title' => 'Crafted With Care. Chosen With Confidence.',
                'description' => 'We bring together distinctive collections, thoughtful product selection and a customer-focused approach to make every business relationship meaningful.',
            ],
            'process' => [
                'eyebrow' => 'OUR PROCESS',
                'title' => 'From Product Selection to Delivery.',
                'description' => 'We follow a thoughtful process to help customers and business buyers find the right products and move forward with confidence.',
                'button_text' => 'Start Your Enquiry',
            ],
            'certificates' => [
                'eyebrow' => 'TRUST & CREDIBILITY',
                'title' => 'Recognized Credentials. Responsible Business.',
                'description' => 'We value transparency and professional business practices. Explore our official registrations and certifications.',
                'button_text' => 'View All Certifications',
                'button_link' => '/certifications',
            ],
            'bulk' => [
                'eyebrow' => 'WHOLESALE & BULK ORDERS',
                'title' => 'Looking for Handicrafts in Bulk?',
                'description' => 'From retail businesses and wholesalers to corporate buyers and international importers, we welcome enquiries for larger product requirements. Tell us what you need, and our team will help you explore the possibilities.',
                'extra_title' => 'Have a Bulk Requirement?',
                'extra_text' => 'Get in touch with our team to discuss your business needs and request a quotation.',
                'button_text' => 'Request a Bulk Quote',
            ],
            'cta' => [
                'eyebrow' => 'STILL HAVE QUESTIONS?',
                'title' => "Let's Bring Handcrafted Beauty to You.",
                'description' => "Explore our collections, request a bulk quote or chat with our team. We're here to help you find the right pieces.",
                'button_text' => 'Explore Collections',
                'button_link' => '/products',
                'extra_title' => 'Mon – Sat, 10 AM – 7 PM',
                'extra_text' => 'Reply within 1–2 business days',
            ],
        ];

        foreach ($sections as $key => $data) {
            AboutSection::firstOrCreate(['key' => $key], $data + ['status' => true]);
        }

        $map = fn(array $cols, array $rows) => array_map(fn($r) => array_combine($cols, $r), $rows);

        $items = [
            'who' => $map(['icon', 'title'], [
                ['fa-solid fa-palette', 'Traditional Artistry'],
                ['fa-solid fa-gem', 'Distinctive Collections'],
                ['fa-solid fa-award', 'Quality Focus'],
                ['fa-solid fa-globe', 'Global Outlook'],
            ]),
            // placeholder figures from the original page: replace with verified numbers in the admin
            'stats' => $map(['icon', 'number', 'suffix', 'title', 'text'], [
                ['fa-solid fa-calendar-check', '15', '+', 'Years of Experience', 'Our journey in the handicraft industry'],
                ['fa-solid fa-shapes', '500', '+', 'Product Designs', 'Distinctive products and creations'],
                ['fa-solid fa-globe', '10', '+', 'Countries Served', 'Verified international markets'],
                ['fa-solid fa-layer-group', '5', '+', 'Product Categories', 'A diverse range of collections'],
            ]),
            'expertise' => $map(['icon', 'title', 'text'], [
                ['fa-solid fa-house', 'Home & Kitchen Décor', 'Thoughtfully selected decorative and functional pieces that add character to everyday spaces.'],
                ['fa-solid fa-om', 'Religious & Spiritual Products', "Traditional artefacts and devotional accessories inspired by India's rich cultural heritage."],
                ['fa-solid fa-briefcase', 'Office & Decorative Products', 'Distinctive handcrafted accents designed to bring elegance and personality to professional spaces.'],
                ['fa-solid fa-screwdriver-wrench', 'Tools, Hardware & Lifestyle Accessories', 'A diverse selection of traditional and decorative accessories for different applications.'],
            ]),
            'vision' => $map(['icon', 'eyebrow', 'title', 'text'], [
                ['fa-solid fa-earth-asia', 'OUR VISION', 'Taking Indian Craftsmanship to the World.', 'To become a trusted name in the handicraft and decorative products industry by showcasing the richness of Indian artistry and making distinctive creations accessible to customers across the globe.'],
                ['fa-solid fa-hands-holding', 'OUR MISSION', 'Quality, Creativity & Lasting Relationships.', 'To offer thoughtfully curated handicraft collections, focus on quality-conscious business practices, support meaningful customer relationships and create valuable opportunities for buyers and business partners.'],
            ]),
            'advantage' => $map(['icon', 'title', 'text'], [
                ['fa-solid fa-gem', 'Distinctive Collections', 'A diverse selection of traditional and decorative products.'],
                ['fa-solid fa-award', 'Quality Focus', 'Attention to product selection, finishing and presentation.'],
                ['fa-solid fa-box-open', 'Careful Packaging', 'Packaging considerations to help protect products during transit.'],
                ['fa-solid fa-headset', 'Customer-Focused Support', 'Assistance for product selection and business enquiries.'],
                ['fa-solid fa-table-cells-large', 'Diverse Product Range', 'Multiple categories for different customer and business needs.'],
                ['fa-solid fa-users', 'Business Partnerships', 'Opportunities to connect with retailers, wholesalers and buyers.'],
            ]),
            'process' => $map(['icon', 'title', 'text'], [
                ['fa-solid fa-magnifying-glass', 'Discover & Select', 'Explore our diverse handicraft collections and identify the products that match your needs.'],
                ['fa-solid fa-comments', 'Enquiry & Consultation', 'Share your product preferences, quantities and customization requirements with our team.'],
                ['fa-solid fa-clipboard-check', 'Confirmation & Preparation', 'Discuss product availability, pricing, packaging and delivery arrangements before order confirmation.'],
                ['fa-solid fa-truck-fast', 'Dispatch & Delivery', 'Once the order is finalized, products are prepared and dispatched according to the agreed arrangements.'],
            ]),
            'bulk' => $map(['icon', 'title', 'text'], [
                ['fa-solid fa-clipboard-list', 'Share Your Requirements', 'Tell us which products you need, the required quantities and your delivery destination.'],
                ['fa-solid fa-file-invoice', 'Receive a Custom Quotation', 'Our team reviews your enquiry and discusses availability, pricing and shipping requirements.'],
                ['fa-solid fa-handshake', 'Confirm Your Order', 'Finalize the products, quantities, pricing and agreed order terms.'],
                ['fa-solid fa-truck-fast', 'Order Preparation & Dispatch', 'Your order moves forward according to the confirmed packaging and delivery arrangements.'],
            ]),
        ];

        foreach ($items as $section => $rows) {
            if (AboutItem::where('section', $section)->exists()) {
                continue;   // never duplicate or overwrite what the admin has edited
            }

            foreach ($rows as $i => $row) {
                AboutItem::create($row + ['section' => $section, 'sort_order' => $i + 1, 'status' => true]);
            }
        }
    }
}