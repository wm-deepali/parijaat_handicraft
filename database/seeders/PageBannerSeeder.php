<?php

namespace Database\Seeders;

use App\Models\PageBanner;
use Illuminate\Database\Seeder;

class PageBannerSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['default', 'Default banner image (used when a page has no image)', null, null, 'assets/images/home/faq.png'],
            ['contact', 'Contact Us', 'Contact Us', "We'd Love to Hear From You.", 'assets/images/home/faq.png'],
            ['faq', 'FAQs', 'Frequently Asked Questions', 'Answers on our handcrafted pieces, orders, delivery and care.', 'assets/images/home/faq.png'],
            ['blogs', 'Blogs', 'The Parijaat Journal', 'Stories, Styling & Craft Inspiration.', 'assets/images/home/blog.png'],
            ['blog-detail', 'Blog Detail (image only)', null, null, 'assets/images/home/blog.png'],
        ];

        foreach ($rows as [$key, $label, $title, $subtitle, $image]) {
            // firstOrCreate: never overwrite what the admin has already edited
            PageBanner::firstOrCreate(
                ['key' => $key],
                ['label' => $label, 'title' => $title, 'subtitle' => $subtitle, 'image' => $image]
            );
        }
    }
}