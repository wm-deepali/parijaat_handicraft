{{-- resources/views/front-pages/certifications.blade.php --}}
@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/sass/certifications/certifications.css') }}" />
@endpush

@section('content')
    @php
        $sec = fn($k) => $sections[$k] ?? null;
        $its = fn($k) => $items[$k] ?? collect();
        $paras = fn($t) => preg_split('/\R{2,}/', trim((string) $t), -1, PREG_SPLIT_NO_EMPTY);
        $href = fn($link, $fallback = '#') => filled($link)
            ? (preg_match('/^(https?:|tel:|mailto:|\/\/|#)/i', $link) ? $link : url($link))
            : $fallback;

        $banner = $sec('cert_banner');
        $pageTitle = $banner?->title ?: 'Certifications & Registrations';
    @endphp

    <main>
        {{-- ============ BANNER ============ --}}
      @include('partials.page-banner', [
    'key'      => 'certifications',
    'default'  => 'Certifications & Registrations',
    'title'    => $banner?->title,
    'subtitle' => $banner?->description,
    'image'    => $banner?->image_url,
])

        {{-- ============ INTRO ============ --}}
        @if ($s = $sec('cert_intro'))
            <section class="cert-secA">
                <div class="container">
                    <div class="intro-grid">
                        <div class="intro-content">
                            <div class="heading left">
                                @if ($s->eyebrow)
                                    <small class="eyebrow">{{ $s->eyebrow }}</small>
                                @endif
                                <h3>{{ $s->title }}</h3>
                                @foreach ($paras($s->description) as $p)
                                    <p>{{ $p }}</p>
                                @endforeach
                            </div>

                            @if ($s->extra_text)
                                <div class="intro-note">
                                    <small>{{ $s->extra_title }}</small>
                                    <p>{{ $s->extra_text }}</p>
                                </div>
                            @endif
                        </div>

                        <div class="intro-media">
                            <figure>
                                <img src="{{ $s->image_url ?: asset('assets/images/home/pro30.jpg') }}"
                                    alt="{{ $s->title }}" loading="lazy" />
                            </figure>
                            @if ($s->button_text)
                                <div class="intro-badge">
                                    <span class="intro-badge-ic"><i class="fa-solid fa-shield-halved"></i></span>
                                    <span class="intro-badge-text">
                                        <b>{{ $s->button_text }}</b>
                                        @if ($s->button_link)
                                            <small>{{ $s->button_link }}</small>
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ CERTIFICATES GRID ============ --}}
        @if (($s = $sec('cert_list')) && $certificates->isNotEmpty())
            <section class="cert-secB">
                <div class="container">
                    <div class="heading">
                        @if ($s->eyebrow)
                            <small class="eyebrow">{{ $s->eyebrow }}</small>
                        @endif
                        <h3>{{ $s->title }}</h3>
                        @if ($s->description)
                            <p>{{ $s->description }}</p>
                        @endif
                    </div>

                    <div class="cert-grid">
                        @foreach ($certificates as $c)
                            @php $cImg = $c->image_url ?: asset('assets/images/home/demo1.jpg'); @endphp
                            <a href="{{ $cImg }}" class="cert-card glightbox" data-gallery="certs"
                                data-glightbox="title: {{ $c->title }}" aria-label="View {{ $c->title }}">
                                <span class="cert-img">
                                    <img src="{{ $cImg }}" alt="{{ $c->title }}" loading="lazy" />
                                    <span class="cert-zoom"><i class="fa-solid fa-magnifying-glass-plus"></i></span>
                                </span>
                                <h4>{{ $c->title }}</h4>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ STANDARDS ============ --}}
        @if (($s = $sec('cert_standards')) && $its('cert_standards')->isNotEmpty())
            <section class="cert-secC">
                <div class="container">
                    <div class="heading">
                        @if ($s->eyebrow)
                            <small class="eyebrow">{{ $s->eyebrow }}</small>
                        @endif
                        <h3>{{ $s->title }}</h3>
                        @if ($s->description)
                            <p>{{ $s->description }}</p>
                        @endif
                    </div>

                    <ul class="std-grid">
                        @foreach ($its('cert_standards') as $st)
                            <li>
                                <span class="std-ic"><i class="{{ $st->icon }}"></i></span>
                                <h4>{{ $st->title }}</h4>
                                <p>{{ $st->text }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- ============ CTA ============ --}}
        @if ($s = $sec('cert_cta'))
            <section class="contact-secE">
                <div class="container">
                    <div class="cta-box">
                        <span class="cta-orb cta-orb-1" aria-hidden="true"></span>
                        <span class="cta-orb cta-orb-2" aria-hidden="true"></span>
                        <i class="fa-solid fa-file-shield cta-mark" aria-hidden="true"></i>

                        <div class="cta-left">
                            @if ($s->eyebrow)
                                <small class="eyebrow">{{ $s->eyebrow }}</small>
                            @endif
                            <h3>{{ $s->title }}</h3>
                            @if ($s->description)
                                <p>{{ $s->description }}</p>
                            @endif

                            <div class="cta-btns">
                                @if ($s->button_text)
                                    <a href="{{ $href($s->button_link, route('contact')) }}" class="btn btn-white">
                                        {{ $s->button_text }} <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                @endif
                                <button type="button" class="btn cta-line" data-model=".enquiry-pop">
                                    <i class="fa-solid fa-boxes-stacked"></i> Bulk Enquiry
                                </button>
                            </div>
                        </div>

                        <ul class="cta-actions">
                            @if ($general->phone_link)
                                <li>
                                    <a href="tel:{{ $general->phone_link }}" class="cta-action">
                                        <span class="cta-action-ic"><i class="fa-solid fa-phone"></i></span>
                                        <span class="cta-action-text">
                                            <b>Call Our Team</b>
                                            <small>{{ $s->extra_title ?: $general->phone }}</small>
                                        </span>
                                        <i class="fa-solid fa-arrow-right cta-action-go"></i>
                                    </a>
                                </li>
                            @endif
                            @if ($general->whatsapp_url)
                                <li>
                                    <a href="{{ $general->whatsapp_url }}" target="_blank" rel="noopener"
                                        class="cta-action">
                                        <span class="cta-action-ic"><i class="fa-brands fa-whatsapp"></i></span>
                                        <span class="cta-action-text">
                                            <b>Chat on WhatsApp</b>
                                            <small>{{ $s->extra_text }}</small>
                                        </span>
                                        <i class="fa-solid fa-arrow-right cta-action-go"></i>
                                    </a>
                                </li>
                            @endif
                            @if ($general->contact_email)
                                <li>
                                    <a href="mailto:{{ $general->contact_email }}" class="cta-action">
                                        <span class="cta-action-ic"><i class="fa-solid fa-envelope"></i></span>
                                        <span class="cta-action-text">
                                            <b>Email Us</b>
                                            <small>{{ $general->contact_email }}</small>
                                        </span>
                                        <i class="fa-solid fa-arrow-right cta-action-go"></i>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </section>
        @endif
    </main>
@endsection