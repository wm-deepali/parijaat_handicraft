@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/sass/about/about.css') }}" />
@endpush

@section('content')
    @php
        $sec = fn($k) => $sections[$k] ?? null;
        $its = fn($k) => $items[$k] ?? collect();
        $paras = fn($t) => preg_split('/\R{2,}/', trim((string) $t), -1, PREG_SPLIT_NO_EMPTY);
        $href = fn($link, $fallback = '#') => filled($link)
            ? (preg_match('/^(https?:|tel:|mailto:|\/\/|#)/i', $link) ? $link : url($link))
            : $fallback;

        $banner = $sec('banner');
    @endphp

    <main>
        {{-- ============ BANNER ============ --}}
        @include('partials.page-banner', [
    'key'      => 'about',
    'default'  => 'About Us',
    'title'    => $banner?->title,
    'subtitle' => $banner?->description,
    'image'    => $banner?->image_url,
])

        {{-- ============ WHO WE ARE ============ --}}
        @if ($s = $sec('who'))
            <section class="about-secA" id="who-we-are">
                <div class="container">
                    <div class="who-grid">
                        <div class="who-media">
                            <figure>
                                <img src="{{ $s->image_url ?: asset('assets/images/home/cat1.png') }}"
                                    alt="{{ $s->title }}" loading="lazy" />
                            </figure>
                        </div>

                        <div class="who-content">
                            <div class="heading">
                                @if ($s->eyebrow)
                                    <small class="eyebrow">{{ $s->eyebrow }}</small>
                                @endif
                                <h3>{{ $s->title }}</h3>
                                @foreach ($paras($s->description) as $p)
                                    <p>{{ $p }}</p>
                                @endforeach
                            </div>

                            @if ($s->extra_text)
                                <div class="who-philosophy">
                                    <small>{{ $s->extra_title }}</small>
                                    <p>{{ $s->extra_text }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($its('who')->isNotEmpty())
                        <ul class="who-highlights">
                            @foreach ($its('who') as $h)
                                <li>
                                    <span class="who-icon"><i class="{{ $h->icon }}"></i></span>
                                    <h4>{{ $h->title }}</h4>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        @endif

        {{-- ============ NUMBERS ============ --}}
        @if (($s = $sec('stats')) && $its('stats')->isNotEmpty())
            <section class="about-secB">
                <div class="container">
                    <div class="heading">
                        @if ($s->eyebrow)
                            <small class="eyebrow">{{ $s->eyebrow }}</small>
                        @endif
                        <h3>{{ $s->title }}</h3>
                    </div>

                    <div class="swiper-wrap stats-panel">
                        <div class="swiper fourSlider" data-mob="1.4" data-sm="2.2" data-lg="4" data-xl="4">
                            <div class="swiper-wrapper">
                                @foreach ($its('stats') as $st)
                                    <div class="swiper-slide">
                                        <div class="stat-card">
                                            <i class="{{ $st->icon }}"></i>
                                            <h3 class="countNum" data-num="{{ $st->number }}"
                                                data-num-icon="{{ $st->suffix }}">0</h3>
                                            <h4>{{ $st->title }}</h4>
                                            @if ($st->text)
                                                <p>{{ $st->text }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ WHAT WE DO ============ --}}
        @if ($s = $sec('expertise'))
            <section class="about-secC">
                <div class="container">
                    <div class="craft-grid">
                        <figure class="craft-media">
                            <img src="{{ $s->image_url ?: asset('assets/images/home/pro30.jpg') }}"
                                alt="{{ $s->title }}" loading="lazy" />
                        </figure>

                        <div class="craft-content">
                            <div class="heading left">
                                @if ($s->eyebrow)
                                    <small class="eyebrow">{{ $s->eyebrow }}</small>
                                @endif
                                <h3>{{ $s->title }}</h3>
                                @if ($s->description)
                                    <p>{{ $s->description }}</p>
                                @endif
                            </div>

                            @if ($its('expertise')->isNotEmpty())
                                @if ($s->extra_title)
                                    <span class="craft-label">{{ $s->extra_title }}</span>
                                @endif

                                <ul class="craft-points">
                                    @foreach ($its('expertise') as $e)
                                        <li>
                                            <span class="craft-ic"><i class="{{ $e->icon }}"></i></span>
                                            <h4>{{ $e->title }}</h4>
                                            @if ($e->text)
                                                <p>{{ $e->text }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($s->button_text)
                                <div class="craft-btns">
                                    <a href="{{ $href($s->button_link, route('products')) }}"
                                        class="btn btn-primary">{{ $s->button_text }}</a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ VISION & MISSION ============ --}}
        @if (($s = $sec('vision')) && $its('vision')->isNotEmpty())
            <section class="about-secD">
                <div class="container">
                    <div class="heading">
                        <h3>{{ $s->title }}</h3>
                    </div>

                    <div class="vm-grid">
                        @foreach ($its('vision') as $v)
                            <article class="vm-card {{ $loop->first ? 'vm-vision' : 'vm-mission' }}">
                                <i class="{{ $v->icon }} vm-mark" aria-hidden="true"></i>
                                <span class="vm-ic"><i class="{{ $v->icon }}"></i></span>
                                @if ($v->eyebrow)
                                    <small class="eyebrow">{{ $v->eyebrow }}</small>
                                @endif
                                <h4>{{ $v->title }}</h4>
                                <p>{{ $v->text }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ ADVANTAGE ============ --}}
        @if (($s = $sec('advantage')) && $its('advantage')->isNotEmpty())
            <section class="about-secE">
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

                    <div class="swiper-wrap">
                        <div class="swiper fourSlider" data-mob="1.2" data-sm="2" data-lg="3" data-xl="3">
                            <div class="swiper-wrapper">
                                @foreach ($its('advantage') as $a)
                                    <div class="swiper-slide">
                                        <article class="adv-card">
                                            <span class="adv-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                            <span class="adv-ic" aria-hidden="true"><i class="{{ $a->icon }}"></i></span>
                                            <h4>{{ $a->title }}</h4>
                                            <p>{{ $a->text }}</p>
                                        </article>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ PROCESS ============ --}}
        @if (($s = $sec('process')) && $its('process')->isNotEmpty())
            <section class="about-secF">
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

                    <ol class="proc-steps">
                        @foreach ($its('process') as $step)
                            <li>
                                <span class="proc-ic"><i class="{{ $step->icon }}"></i></span>
                                <div class="proc-text">
                                    <h4>{{ $step->title }}</h4>
                                    <p>{{ $step->text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    @if ($s->button_text)
                        <div class="proc-btns">
                            <button type="button" class="btn btn-primary" data-model=".enquiry-pop">
                                {{ $s->button_text }}
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- ============ MARKETPLACES (same cards as the home page) ============ --}}
        @if ($marketCards->isNotEmpty())
            <section class="home-secP">
                <div class="container">
                    <div class="heading">
                        <small class="eyebrow">{{ $marketSection->eyebrow ?? 'ALSO AVAILABLE ON' }}</small>
                        <h3>{{ $marketSection->title ?? 'Find Us on Your Favourite Marketplace.' }}</h3>
                        <p>{{ $marketSection->description ?? 'Shop on our own store or on trusted global marketplaces, wherever you prefer to buy.' }}</p>
                    </div>

                    <div class="swiper-wrap">
                        <div class="swiper fourSlider" data-mob="1.4" data-sm="2.2" data-lg="4" data-xl="4">
                            <div class="swiper-wrapper">
                                {{-- official store (this site) --}}
                                <div class="swiper-slide">
                                    <a href="{{ route('products') }}" class="mp-card mp-official"
                                        aria-label="Continue shopping on {{ $general->brand }}">
                                        <figure class="mp-logo">
                                            @if ($general->header_logo_url)
                                                <img src="{{ $general->header_logo_url }}" alt="{{ $general->brand }}"
                                                    width="160" height="60" loading="lazy" />
                                            @endif
                                        </figure>
                                        <small class="mp-here">You're Shopping Here</small>
                                        <h4>{{ $general->brand }}</h4>
                                        <p>Our official store with exclusive coupons and festive offers.</p>
                                        <span class="mp-link">Continue Shopping <i class="fa-solid fa-arrow-right"></i></span>
                                    </a>
                                </div>

                                @foreach ($marketCards as $mc)
                                    @php $mcLink = $mc->link ?? null; @endphp
                                    <div class="swiper-slide">
                                        <a href="{{ $href($mcLink, 'javascript:void(0)') }}" class="mp-card"
                                            @if (filled($mcLink)) target="_blank" rel="noopener" @endif
                                            aria-label="Visit our {{ $mc->title }} store">
                                            <figure class="mp-logo">
                                                <img src="{{ $mc->image_url ?? '' }}" alt="{{ $mc->title }}" width="160"
                                                    height="60" loading="lazy" />
                                            </figure>
                                            <h4>{{ $mc->title }}</h4>
                                            <p>{{ $mc->text }}</p>
                                            <span class="mp-link">Visit Store <i class="fa-solid fa-arrow-right"></i></span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="swiper-group">
                            <button type="button" class="btn-prev" aria-label="Previous"><i
                                    class="fa-solid fa-chevron-left"></i></button>
                            <button type="button" class="btn-next" aria-label="Next"><i
                                    class="fa-solid fa-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ CERTIFICATIONS ============ --}}
        @if (($s = $sec('certificates')) && $certificates->isNotEmpty())
            <section class="about-secH">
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

                    <div class="swiper-wrap">
                        <div class="swiper fourSlider" data-mob="1.3" data-sm="2.2" data-lg="4" data-xl="4">
                            <div class="swiper-wrapper">
                                @foreach ($certificates as $c)
                                    @php $cImg = $c->image_url ?: asset('assets/images/home/demo1.jpg'); @endphp
                                    <div class="swiper-slide">
                                        <article class="cert-card">
                                            <a href="{{ $cImg }}" class="cert-img glightbox" data-gallery="certs"
                                                data-glightbox="title: {{ $c->title }}"
                                                aria-label="View {{ $c->title }}">
                                                <img src="{{ $cImg }}" alt="{{ $c->title }}" loading="lazy" />
                                            </a>
                                            <h4>{{ $c->title }}</h4>
                                        </article>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="swiper-group">
                            <button type="button" class="btn-prev" aria-label="Previous"><i
                                    class="fa-solid fa-chevron-left"></i></button>
                            <button type="button" class="btn-next" aria-label="Next"><i
                                    class="fa-solid fa-chevron-right"></i></button>
                        </div>
                    </div>

                    @if ($s->button_text)
                        <div class="cert-btns">
                            <a href="{{ $href($s->button_link, route('certifications')) }}"
                                class="btn btn-primary">{{ $s->button_text }}</a>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- ============ BULK ORDERS ============ --}}
        @if (($s = $sec('bulk')) && $its('bulk')->isNotEmpty())
            <section class="about-secI">
                <div class="container">
                    <div class="bulk-grid">
                        <div class="bulk-head">
                            <div class="heading left">
                                @if ($s->eyebrow)
                                    <small class="eyebrow">{{ $s->eyebrow }}</small>
                                @endif
                                <h3>{{ $s->title }}</h3>
                                @if ($s->description)
                                    <p>{{ $s->description }}</p>
                                @endif
                            </div>
                        </div>

                        <ol class="bulk-steps">
                            @foreach ($its('bulk') as $b)
                                <li>
                                    <span class="bulk-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <div class="bulk-text">
                                        <h4>{{ $b->title }}</h4>
                                        <p>{{ $b->text }}</p>
                                    </div>
                                    <span class="bulk-ic"><i class="{{ $b->icon }}"></i></span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    @if ($s->extra_title || $s->button_text)
                        <div class="bulk-cta">
                            <div class="bulk-cta-text">
                                <h4>{{ $s->extra_title }}</h4>
                                <p>{{ $s->extra_text }}</p>
                            </div>
                            @if ($s->button_text)
                                <button type="button" class="btn btn-primary" data-model=".enquiry-pop">
                                    {{ $s->button_text }} <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- ============ GRADIENT CTA ============ --}}
        @if ($s = $sec('cta'))
            <section class="contact-secE">
                <div class="container">
                    <div class="cta-box">
                        <span class="cta-orb cta-orb-1" aria-hidden="true"></span>
                        <span class="cta-orb cta-orb-2" aria-hidden="true"></span>
                        <i class="fa-solid fa-handshake cta-mark" aria-hidden="true"></i>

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
                                    <a href="{{ $href($s->button_link, route('products')) }}" class="btn btn-white">
                                        {{ $s->button_text }} <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                @endif
                                @if ($general->whatsapp_url)
                                    <a href="{{ $general->whatsapp_url }}" target="_blank" rel="noopener"
                                        class="btn cta-line">
                                        <i class="fa-brands fa-whatsapp"></i> WhatsApp Us
                                    </a>
                                @endif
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
                            <li>
                                <button type="button" class="cta-action" data-model=".enquiry-pop">
                                    <span class="cta-action-ic"><i class="fa-solid fa-boxes-stacked"></i></span>
                                    <span class="cta-action-text">
                                        <b>Request a Bulk Quote</b>
                                        <small>{{ $s->extra_text }}</small>
                                    </span>
                                    <i class="fa-solid fa-arrow-right cta-action-go"></i>
                                </button>
                            </li>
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