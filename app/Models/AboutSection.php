<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AboutSection extends Model
{
    protected $fillable = [
        'key',
        'eyebrow',
        'title',
        'description',
        'image',
        'button_text',
        'button_link',
        'extra_title',
        'extra_text',
        'status',
    ];

    protected $casts = ['status' => 'boolean'];

    protected $appends = ['image_url'];

    /**
     * Admin definition of every block.
     * fields: column => [label, type (text|textarea|image), hint?]
     * items : label, the AboutItem fields it uses, optional max count
     */
    public const SECTIONS = [
        'banner' => [
            'label' => 'Banner',
            'fields' => [
                'title' => ['Page title', 'text'],
                'description' => ['Sub title', 'text'],
                'image' => ['Banner image', 'image'],
            ],
        ],
        'who' => [
            'label' => 'Who We Are',
            'fields' => [
                'image' => ['Image', 'image'],
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraphs', 'textarea', 'Leave a blank line between paragraphs.'],
                'extra_title' => ['Philosophy label', 'text'],
                'extra_text' => ['Philosophy text', 'textarea'],
            ],
            'items' => ['label' => 'Highlights', 'fields' => ['icon', 'title']],
        ],
        'stats' => [
            'label' => 'Journey in Numbers',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
            ],
            'items' => ['label' => 'Stats', 'fields' => ['icon', 'number', 'suffix', 'title', 'text']],
        ],
        'expertise' => [
            'label' => 'What We Do',
            'fields' => [
                'image' => ['Image', 'image'],
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
                'extra_title' => ['List label', 'text'],
                'button_text' => ['Button text', 'text'],
                'button_link' => ['Button link', 'text', 'e.g. /products'],
            ],
            'items' => ['label' => 'Areas of expertise', 'fields' => ['icon', 'title', 'text']],
        ],
        'vision' => [
            'label' => 'Vision & Mission',
            'fields' => [
                'title' => ['Heading', 'text'],
            ],
            'items' => ['label' => 'Vision / Mission cards', 'fields' => ['icon', 'eyebrow', 'title', 'text'], 'max' => 2],
        ],
        'advantage' => [
            'label' => 'Advantage',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
            ],
            'items' => ['label' => 'Advantage cards', 'fields' => ['icon', 'title', 'text']],
        ],
        'process' => [
            'label' => 'Our Process',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
                'button_text' => ['Button text (opens the enquiry form)', 'text'],
            ],
            'items' => ['label' => 'Steps', 'fields' => ['icon', 'title', 'text']],
        ],
        'certificates' => [
            'label' => 'Certifications Slider',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
                'button_text' => ['Button text', 'text'],
                'button_link' => ['Button link', 'text', 'e.g. /certifications'],
            ],
            'link' => ['label' => 'Manage certificates', 'route' => 'admin.certifications.index'],
        ],
        'bulk' => [
            'label' => 'Wholesale & Bulk Orders',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
                'extra_title' => ['Bottom panel title', 'text'],
                'extra_text' => ['Bottom panel text', 'textarea'],
                'button_text' => ['Bottom panel button (opens the enquiry form)', 'text'],
            ],
            'items' => ['label' => 'Steps', 'fields' => ['icon', 'title', 'text']],
        ],
        'cta' => [
            'label' => 'Bottom CTA Banner',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
                'button_text' => ['Main button text', 'text'],
                'button_link' => ['Main button link', 'text', 'e.g. /products'],
                'extra_title' => ['"Call Our Team" note', 'text'],
                'extra_text' => ['"Request a Bulk Quote" note', 'text'],
            ],
        ],
        'cert_banner' => [
            'label' => 'Banner',
            'fields' => [
                'title' => ['Page title', 'text'],
                'description' => ['Sub title', 'text'],
                'image' => ['Banner image', 'image'],
            ],
        ],
        'cert_intro' => [
            'label' => 'Intro',
            'fields' => [
                'image' => ['Image', 'image'],
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraphs', 'textarea', 'Leave a blank line between paragraphs.'],
                'extra_title' => ['Promise label', 'text'],
                'extra_text' => ['Promise text', 'textarea'],
                // the badge on the image reuses these two columns
                'button_text' => ['Image badge title', 'text'],
                'button_link' => ['Image badge text', 'text'],
            ],
        ],
        'cert_list' => [
            'label' => 'Certificates Grid',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
            ],
            'link' => ['label' => 'Manage certificates', 'route' => 'admin.certifications.index'],
        ],
        'cert_standards' => [
            'label' => 'Standards',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
            ],
            'items' => ['label' => 'Standards cards', 'fields' => ['icon', 'title', 'text']],
        ],
        'cert_cta' => [
            'label' => 'Bottom CTA Banner',
            'fields' => [
                'eyebrow' => ['Small heading', 'text'],
                'title' => ['Heading', 'text'],
                'description' => ['Paragraph', 'textarea'],
                'button_text' => ['Main button text', 'text'],
                'button_link' => ['Main button link', 'text', 'e.g. /contact'],
                'extra_title' => ['"Call Our Team" note', 'text'],
                'extra_text' => ['"Chat on WhatsApp" note', 'text'],
            ],
        ],
    ];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    public static function pageOf(string $key): string
    {
        return str_starts_with($key, 'cert_') ? 'certifications' : 'about';
    }

}
