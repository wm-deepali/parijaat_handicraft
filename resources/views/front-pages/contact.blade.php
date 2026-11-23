@extends('layouts.app')

@php
    $setting = $setting ?? (\App\Models\Setting::current() ?? new \App\Models\Setting);
    $brand = $setting->brand;

    $addr = trim((string) $setting->business_address);
    $mapUrl = trim((string) $setting->google_map_url);

    // admin may paste a full <iframe> snippet, an embed URL or a normal share link
    if (stripos($mapUrl, '<iframe') !== false && preg_match('/src=["\']([^"\']+)["\']/i', $mapUrl, $mm)) {
        $mapUrl = html_entity_decode($mm[1]);
    }
    $isEmbed = $mapUrl !== '' && str_contains($mapUrl, '/embed');

    $mapSrc = $isEmbed
        ? $mapUrl
        : ($addr !== '' ? 'https://www.google.com/maps?q=' . urlencode($addr) . '&output=embed' : null);

    $directions = ($mapUrl !== '' && !$isEmbed)
        ? $mapUrl
        : ($addr !== '' ? 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($addr) : null);

    $phone = $contact['phone'] ?? null;
    $phoneLink = $contact['phone_link'] ?? null;
    $wa = $contact['whatsapp'] ?? null;
    $email = $contact['email'] ?? null;
    $hours = $contact['hours'] ?? null;
    $socials = $setting->socials;

    $hasInfo = $phone || $email || $wa || $addr;
@endphp

@section('title', 'Contact Us | ' . $brand)

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/sass/contact/contact.css') }}" />
    <style>
        .ct-hp {
            position: absolute !important;
            left: -9999px !important;
            width: 1px;
            height: 1px;
            overflow: hidden;
        }

        .ct-status {
            display: none;
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.5;
        }

        .ct-status.show {
            display: block;
        }

        .ct-status.ok {
            background: #e8f6ee;
            color: #11623a;
            border: 1px solid #b9e3cb;
        }

        .ct-status.err {
            background: #fdecec;
            color: #8a1f1f;
            border: 1px solid #f3c2c2;
        }

        .ct-status ul {
            margin: 0;
            padding-left: 18px;
        }
    </style>
@endpush

@section('content')
    <main>
        <!-- ================= BANNER ================= -->
        @include('partials.page-banner', ['key' => 'contact', 'default' => 'Contact Us'])

        <!-- ================= SEC A : CONTACT INFO CARDS ================= -->
        <section class="contact-secA">
            <div class="container">
                <div class="heading">
                    <small class="eyebrow">GET IN TOUCH</small>
                    <h3>Let's Start a Conversation.</h3>
                    <p>
                        Questions about a product, an order or a bulk requirement? Reach
                        out to our team and we'll be happy to help.
                    </p>
                </div>

                @if ($hasInfo)
                    <ul class="ct-info">
                        @if ($phone)
                            <li>
                                <span class="ct-ic"><i class="fa-solid fa-phone"></i></span>
                                <h4>Call Us</h4>
                                <p>Speak directly with our support team.</p>
                                <a href="tel:{{ $phoneLink }}">{{ $phone }}</a>
                            </li>
                        @endif

                        @if ($email)
                            <li>
                                <span class="ct-ic"><i class="fa-solid fa-envelope"></i></span>
                                <h4>Email Us</h4>
                                <p>Send us your queries anytime.</p>
                                <a href="mailto:{{ $email }}">{{ $email }}</a>
                            </li>
                        @endif

                        @if ($wa)
                            <li>
                                <span class="ct-ic"><i class="fa-brands fa-whatsapp"></i></span>
                                <h4>WhatsApp</h4>
                                <p>Quick answers and product help.</p>
                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
                            </li>
                        @endif

                        @if ($addr)
                            <li>
                                <span class="ct-ic"><i class="fa-solid fa-location-dot"></i></span>
                                <h4>Visit Us</h4>
                                <p>{!! nl2br(e($addr)) !!}</p>
                                <a href="#ct-map">View on Map</a>
                            </li>
                        @endif
                    </ul>
                @endif
            </div>
        </section>

        <!-- ================= SEC B : FORMS (TABS) + SIDE INFO ================= -->
        <section class="contact-secB">
            <div class="container">
                <div class="ct-grid">
                    <div class="ct-main">
                        <div class="heading left">
                            <small class="eyebrow">SEND US A MESSAGE</small>
                            <h3>How Can We Help You?</h3>
                            <p>
                                Choose the type of enquiry and fill in the form. Our team will
                                get back to you shortly.
                            </p>
                        </div>

                        <ul class="tab-nav">
                            <li data-tab="1" class="active"><i class="fa-regular fa-comments"></i> General Enquiry</li>
                            <li data-tab="2"><i class="fa-solid fa-boxes-stacked"></i> Bulk / Wholesale</li>
                        </ul>

                        <div class="tab-nav-content">
                            <!-- TAB 1 : GENERAL -->
                            <div class="tabs active" data-tab="1">
                                <div class="ct-form-card">
                                    <div class="ct-card-head">
                                        <h4>General Enquiry</h4>
                                        <p>Questions about products, orders, shipping or anything else.</p>
                                    </div>

                                    <form class="form ct-form js-ajax-form" id="contactForm"
                                        action="{{ route('contact-enquiry.store') }}" method="post" novalidate>
                                        @csrf
                                        <div class="ct-hp" aria-hidden="true">
                                            <input type="text" name="website" tabindex="-1" autocomplete="off" />
                                        </div>

                                        <div class="ct-group">
                                            <div class="ct-row">
                                                <div class="form-group">
                                                    <input type="text" id="ctName" name="full_name" placeholder=" "
                                                        autocomplete="name" />
                                                    <label for="ctName">Full Name *</label>
                                                </div>
                                                <div class="form-group">
                                                    <input type="email" id="ctEmail" name="email" placeholder=" "
                                                        autocomplete="email" />
                                                    <label for="ctEmail">Email Address *</label>
                                                </div>
                                            </div>

                                            <div class="ct-row">
                                                <div class="form-group phone-group">
                                                    <input type="tel" id="ctPhone" name="phone" class="js-phone"
                                                        placeholder="Phone Number " inputmode="tel" autocomplete="tel" />
                                                    <input type="hidden" name="phone_full" />
                                                    <input type="hidden" name="country_code" />
                                                    <input type="hidden" name="dial_code" />
                                                </div>
                                                <div class="form-group">
                                                    <select id="ctSubject" name="subject" required>
                                                        <option value="">Subject *</option>
                                                        @foreach (\App\Http\Controllers\FrontController::CONTACT_SUBJECTS as $s)
                                                            <option value="{{ $s }}">{{ $s }}</option>
                                                        @endforeach
                                                    </select>
                                                    <label for="ctSubject">Subject *</label>
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <textarea id="ctMsg" name="message" placeholder=" "></textarea>
                                                <label for="ctMsg">Your Message *</label>
                                            </div>
                                        </div>

                                        <div class="ct-foot">
                                            <button type="submit" class="btn btn-primary ct-submit">Send Message</button>
                                            <p class="ct-note">
                                                <i class="fa-solid fa-lock"></i>
                                                Your details are private and used only to reply to you.
                                            </p>
                                        </div>

                                        <div class="ct-status" role="status" aria-live="polite"></div>
                                    </form>
                                </div>
                            </div>

                            <!-- TAB 2 : BULK -->
                            <div class="tabs" data-tab="2">
                                <div class="ct-form-card">
                                    <div class="ct-card-head">
                                        <h4>Get Your Bulk Quote</h4>
                                        <p>
                                            Tell us what you need. We'll reply with pricing and
                                            availability within 1–2 business days.
                                        </p>
                                    </div>

                                    <form class="form ct-form js-ajax-form" id="bulkForm"
                                        action="{{ route('bulk-enquiry.store') }}" method="post"
                                        enctype="multipart/form-data" novalidate>
                                        @csrf
                                        <div class="ct-hp" aria-hidden="true">
                                            <input type="text" name="website" tabindex="-1" autocomplete="off" />
                                        </div>

                                        <div class="ct-group">
                                            <span class="ct-label">Your Details</span>

                                            <div class="ct-row">
                                                <div class="form-group">
                                                    <input type="text" id="bkName" name="full_name" placeholder=" "
                                                        autocomplete="name" />
                                                    <label for="bkName">Full Name *</label>
                                                </div>
                                                <div class="form-group">
                                                    <input type="text" id="bkCompany" name="company" placeholder=" "
                                                        autocomplete="organization" />
                                                    <label for="bkCompany">Company Name *</label>
                                                </div>
                                            </div>

                                            <div class="ct-row">
                                                <div class="form-group">
                                                    <input type="email" id="bkEmail" name="email" placeholder=" "
                                                        autocomplete="email" />
                                                    <label for="bkEmail">Business Email *</label>
                                                </div>
                                                <div class="form-group phone-group">
                                                    <input type="tel" id="bkPhone" name="phone" class="js-phone"
                                                        placeholder=" Phone Number" inputmode="tel" autocomplete="tel" />
                                                    <input type="hidden" name="phone_full" />
                                                    <input type="hidden" name="country_code" />
                                                    <input type="hidden" name="dial_code" />
                                                </div>
                                            </div>
                                        </div>

                                        <div class="ct-group">
                                            <span class="ct-label">Your Requirement</span>

                                            <div class="ct-row">
                                                <div class="form-group">
                                                    <select id="bkCategory" name="category" required>
                                                        <option value="">Product Category *</option>
                                                        @foreach ($categories as $catName)
                                                            <option value="{{ $catName }}">{{ $catName }}</option>
                                                        @endforeach
                                                        <option value="Mixed Order">Mixed Order</option>
                                                    </select>
                                                    <label for="bkCategory">Product Category *</label>
                                                </div>
                                                <div class="form-group">
                                                    <input type="text" id="bkQty" name="quantity" placeholder=" "
                                                        inputmode="numeric" />
                                                    <label for="bkQty">Quantity (pcs) *</label>
                                                </div>
                                            </div>

                                            <div class="ct-row">
                                                <div class="form-group">
                                                    <input type="text" id="bkCountry" name="country" placeholder=" "
                                                        autocomplete="country-name" />
                                                    <label for="bkCountry">Ship To (Country) *</label>
                                                </div>
                                                <div class="form-group">
                                                    <select id="bkFreq" name="frequency">
                                                        <option value="">Order Frequency</option>
                                                        @foreach ($frequencies as $f)
                                                            <option value="{{ $f }}">{{ $f }}</option>
                                                        @endforeach
                                                    </select>
                                                    <label for="bkFreq">Order Frequency</label>
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <textarea id="bkMsg" name="message" placeholder=" "></textarea>
                                                <label for="bkMsg">Product names / SKUs, size, customization</label>
                                            </div>

                                            <label class="ct-upload" for="bkFile">
                                                <span class="ct-upload-ic">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                                        <path d="m17 8-5-5-5 5" />
                                                        <path d="M12 3v12" />
                                                    </svg>
                                                </span>
                                                <span class="ct-upload-text">
                                                    <b>Attach reference images or files</b>
                                                    <small>Optional · JPG, PNG, PDF, DOC · max 10 MB each</small>
                                                </span>
                                                <input type="file" id="bkFile" name="reference[]"
                                                    accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx" multiple />
                                            </label>
                                        </div>

                                        <div class="ct-foot">
                                            <button type="submit" class="btn btn-primary ct-submit">Request Quote</button>
                                            <p class="ct-note">
                                                <i class="fa-solid fa-lock"></i>
                                                Your details are private and used only for this enquiry.
                                            </p>
                                        </div>

                                        <div class="ct-status" role="status" aria-live="polite"></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <aside class="ct-side">
                        <figure class="ct-side-img">
                            <img src="{{ asset('assets/images/home/pro30.jpg') }}" alt="Handcrafted brass decor"
                                loading="lazy" />
                            <figcaption>
                                <small>Handcrafted with care</small>
                                <b>Every enquiry is answered by a real person.</b>
                            </figcaption>
                        </figure>

                        @if ($hours)
                            <div class="ct-side-box">
                                <h5><i class="fa-regular fa-clock"></i> Business Hours</h5>
                                <p>{!! nl2br(e($hours)) !!}</p>
                                <p>We usually reply within 1–2 business days.</p>
                            </div>
                        @endif

                        @if (count($socials))
                            <div class="ct-side-box">
                                <h5><i class="fa-solid fa-share-nodes"></i> Follow Us</h5>
                                <ul class="ct-social">
                                    @foreach ($socials as $soc)
                                        <li>
                                            <a href="{{ $soc['url'] }}" target="_blank" rel="noopener"
                                                aria-label="{{ $soc['label'] }}">
                                                <i class="{{ $soc['icon'] }}"></i>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </aside>
                </div>
            </div>
        </section>

        <!-- ================= SEC C : MAP + OFFICE CARD ================= -->
        @if ($mapSrc || $addr)
            <section class="contact-secC" id="ct-map">
                <div class="container">
                    <div class="heading">
                        <small class="eyebrow">FIND US</small>
                        <h3>Visit Our Office.</h3>
                        <p>Drop by to see our collections or meet our team.</p>
                    </div>

                    <div class="ct-map-wrap">
                        @if ($mapSrc)
                            <iframe src="{{ $mapSrc }}" title="{{ $brand }} location" loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                        @endif

                        <div class="ct-office">
                            <small class="eyebrow">HEAD OFFICE</small>
                            <h4>{{ $brand }}</h4>

                            <ul>
                                @if ($addr)
                                    <li>
                                        <i class="fa-solid fa-location-dot"></i>
                                        <span>{!! nl2br(e($addr)) !!}</span>
                                    </li>
                                @endif
                                @if ($phone)
                                    <li>
                                        <i class="fa-solid fa-phone"></i>
                                        <a href="tel:{{ $phoneLink }}">{{ $phone }}</a>
                                    </li>
                                @endif
                                @if ($email)
                                    <li>
                                        <i class="fa-solid fa-envelope"></i>
                                        <a href="mailto:{{ $email }}">{{ $email }}</a>
                                    </li>
                                @endif
                                @if ($hours)
                                    <li>
                                        <i class="fa-regular fa-clock"></i>
                                        <span>{!! nl2br(e($hours)) !!}</span>
                                    </li>
                                @endif
                            </ul>

                            @if ($directions)
                                <a href="{{ $directions }}" target="_blank" rel="noopener" class="btn btn-primary">
                                    Get Directions <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <!-- ================= SEC E : GRADIENT CTA ================= -->
        <section class="contact-secE">
            <div class="container">
                <div class="cta-box">
                    <span class="cta-orb cta-orb-1" aria-hidden="true"></span>
                    <span class="cta-orb cta-orb-2" aria-hidden="true"></span>
                    <i class="fa-solid fa-handshake cta-mark" aria-hidden="true"></i>

                    <!-- LEFT : CONTENT -->
                    <div class="cta-left">
                        <small class="eyebrow">STILL HAVE QUESTIONS?</small>
                        <h3>Let's Bring Handcrafted Beauty to You.</h3>
                        <p>
                            Explore our collections, request a bulk quote or chat with our
                            team. We're here to help you find the right pieces.
                        </p>

                        <div class="cta-btns">
                            <a href="{{ route('products') }}" class="btn btn-white">
                                Explore Collections <i class="fa-solid fa-arrow-right"></i>
                            </a>
                            @if ($wa)
                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn cta-line">
                                    <i class="fa-brands fa-whatsapp"></i> WhatsApp Us
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- RIGHT : QUICK ACTION CARDS -->
                    <ul class="cta-actions">
                        @if ($phone)
                            <li>
                                <a href="tel:{{ $phoneLink }}" class="cta-action">
                                    <span class="cta-action-ic"><i class="fa-solid fa-phone"></i></span>
                                    <span class="cta-action-text">
                                        <b>Call Our Team</b>
                                        @if ($hours)
                                            <small>{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $hours), 40) }}</small>
                                        @else
                                            <small>{{ $phone }}</small>
                                        @endif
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
                                    <small>Reply within 1–2 business days</small>
                                </span>
                                <i class="fa-solid fa-arrow-right cta-action-go"></i>
                            </button>
                        </li>
                        @if ($email)
                            <li>
                                <a href="mailto:{{ $email }}" class="cta-action">
                                    <span class="cta-action-ic"><i class="fa-solid fa-envelope"></i></span>
                                    <span class="cta-action-text">
                                        <b>Email Us</b>
                                        <small>{{ $email }}</small>
                                    </span>
                                    <i class="fa-solid fa-arrow-right cta-action-go"></i>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </section>
    </main>
@endsection

@push('scripts')
    <script>
        (function () {
            var token = document.querySelector('meta[name="csrf-token"]');
            token = token ? token.getAttribute('content') : null;

            function showStatus(box, type, html) {
                box.className = 'ct-status show ' + type;
                box.innerHTML = html;
                box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            document.querySelectorAll('.js-ajax-form').forEach(function (form) {
                var btn = form.querySelector('.ct-submit');
                var box = form.querySelector('.ct-status');
                var btnText = btn.textContent;

                // keep quantity numeric
                var qty = form.querySelector('[name="quantity"]');
                if (qty) qty.addEventListener('input', function () { qty.value = qty.value.replace(/\D+/g, ''); });

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    box.className = 'ct-status';

                    // fallback if the phone plugin did not fill the hidden field
                    var phone = form.querySelector('[name="phone"]');
                    var full = form.querySelector('[name="phone_full"]');
                    if (phone && full && !full.value) full.value = phone.value.trim();

                    btn.disabled = true;
                    btn.textContent = 'Sending...';

                    var headers = { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };
                    if (token) headers['X-CSRF-TOKEN'] = token;

                    fetch(form.action, { method: 'POST', body: new FormData(form), headers: headers })
                        .then(function (res) {
                            return res.json().catch(function () { return {}; }).then(function (json) {
                                return { ok: res.ok, status: res.status, json: json };
                            });
                        })
                        .then(function (r) {
                            if (r.ok) {
                                form.reset();
                                showStatus(box, 'ok', r.json.message || 'Thank you! We will contact you shortly.');
                            } else if (r.status === 422 && r.json.errors) {
                                var items = [];
                                Object.keys(r.json.errors).forEach(function (k) {
                                    items.push('<li>' + r.json.errors[k][0] + '</li>');
                                });
                                showStatus(box, 'err', '<ul>' + items.join('') + '</ul>');
                            } else if (r.status === 429) {
                                showStatus(box, 'err', 'Too many attempts. Please try again in a minute.');
                            } else {
                                showStatus(box, 'err', r.json.message || 'Something went wrong. Please try again.');
                            }
                        })
                        .catch(function () {
                            showStatus(box, 'err', 'Network error. Please check your connection and try again.');
                        })
                        .finally(function () {
                            btn.disabled = false;
                            btn.textContent = btnText;
                        });
                });
            });
        })();
    </script>
@endpush