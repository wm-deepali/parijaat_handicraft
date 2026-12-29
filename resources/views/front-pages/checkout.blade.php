@extends('layouts.app')

@section('title', 'Checkout | Parijaat Handicraft')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/sass/checkout/checkout.css') }}" />
    <style>
        #billForm[hidden] {
            display: none;
        }

        .checkout-secA .pm-radio {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            pointer-events: none;
        }

        .checkout-secA .pm-tabs {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .checkout-secA .pm-tab {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 14px;
            padding: 20px 18px 18px;
            border: 1px solid var(--border);
            border-radius: 16px;
            background: var(--white);
            cursor: pointer;
            transition: .3s;
        }

        .checkout-secA .pm-tab:hover {
            border-color: var(--primary);
        }

        .checkout-secA .pm-icon {
            display: grid;
            place-items: center;
            width: 46px;
            height: 46px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--bg);
            color: var(--primary);
            font-size: 16px;
        }

        .checkout-secA .pm-text {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-family: "Poppins";
        }

        .checkout-secA .pm-text strong {
            color: var(--black);
            font-size: 15px;
            font-weight: 600;
        }

        .checkout-secA .pm-text small {
            color: var(--text);
            font-size: 12px;
        }

        .checkout-secA .pm .radio-dot {
            position: absolute;
            top: 18px;
            right: 18px;
            width: 20px;
            height: 20px;
            border: 2px solid var(--border);
            border-radius: 50%;
            background: var(--white);
        }

        .checkout-secA .pm .radio-dot::after {
            content: "";
            position: absolute;
            inset: 3px;
            border-radius: 50%;
            background: var(--primary);
            transform: scale(0);
            transition: .3s;
        }

        .checkout-secA .pm-badge {
            margin-top: auto;
            padding: 6px 12px;
            border: 1px solid var(--border);
            border-radius: 50px;
            color: var(--primary);
            font: 600 10px/1 "Poppins";
            text-transform: uppercase;
            letter-spacing: .1em;
        }

        .checkout-secA #pmOnline:checked~.pm-tabs [for="pmOnline"],
        .checkout-secA #pmCod:checked~.pm-tabs [for="pmCod"] {
            border-color: var(--primary);
            background: var(--bg);
            box-shadow: rgba(149, 157, 165, .16) 0 10px 26px;
        }

        .checkout-secA #pmOnline:checked~.pm-tabs [for="pmOnline"] :is(.pm-icon, .pm-badge),
        .checkout-secA #pmCod:checked~.pm-tabs [for="pmCod"] :is(.pm-icon, .pm-badge) {
            border-color: var(--primary);
            background: var(--primary);
            color: var(--white);
        }

        .checkout-secA #pmOnline:checked~.pm-tabs [for="pmOnline"] .radio-dot,
        .checkout-secA #pmCod:checked~.pm-tabs [for="pmCod"] .radio-dot {
            border-color: var(--primary);
        }

        .checkout-secA #pmOnline:checked~.pm-tabs [for="pmOnline"] .radio-dot::after,
        .checkout-secA #pmCod:checked~.pm-tabs [for="pmCod"] .radio-dot::after {
            transform: scale(1);
        }

        .checkout-secA .pm-info {
            display: none;
            align-items: flex-start;
            gap: 12px;
            margin: 16px 0 0;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--bg);
            color: var(--text);
            font: 12px/1.6 "Poppins";
        }

        .checkout-secA .pm-info>i {
            color: var(--primary);
            margin-top: 2px;
        }

        .checkout-secA #pmOnline:checked~.pm-online,
        .checkout-secA #pmCod:checked~.pm-cod {
            display: flex;
        }

        .checkout-secA .pm-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 10px;
        }

        .checkout-secA .pm-chips em {
            padding: 5px 11px;
            border: 1px solid var(--border);
            border-radius: 50px;
            background: var(--white);
            color: var(--black);
            font-style: normal;
            font-size: 11px;
            line-height: 1;
        }

        @media (max-width: 540px) {
            .checkout-secA .pm-tabs {
                grid-template-columns: minmax(0, 1fr);
            }

            .checkout-secA .pm-tab {
                flex-direction: row;
                align-items: center;
                padding: 14px 44px 14px 14px;
            }

            .checkout-secA .pm .radio-dot {
                top: 50%;
                right: 14px;
                margin-top: -10px;
            }

            .checkout-secA .pm-badge {
                display: none;
            }
        }

        .pay-loader {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 20px;
            text-align: center;
            background: rgba(255, 255, 255, .94);
            font-family: "Poppins";
        }

        .pay-loader[hidden] {
            display: none;
        }

        .pay-spin {
            width: 48px;
            height: 48px;
            border: 4px solid var(--border);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: paySpin .8s linear infinite;
        }

        @keyframes paySpin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
@endpush

@section('content')
    @include('partials.searchable-select')
    @php
        $region = app(\App\Support\Region::class);
        $money = fn($v) => $region->format($v);
        $isIndia = !$country || $country->iso2 === 'IN';
        $countryName = $country?->name ?? 'India';
        $countryOptions = $region->options();
        $items = $cart->items->filter(fn($i) => $i->product)->values();

        $selectedId = $defaultAddress?->id ?? $addresses->first()?->id;
        $firstAddrId = $addresses->first()?->id;

        $prefEmail = $defaultAddress->email ?? ($customer->email ?? '');
        $prefPhone = $defaultAddress->phone ?? ($customer->phone ?? '');

        $typeIcon = ['home' => 'fa-house', 'office' => 'fa-briefcase', 'other' => 'fa-location-dot'];
        $typeTag = ['home' => 'Home', 'office' => 'Work', 'other' => 'Other'];

        // price rows: same logic as the cart page
        $priceRows = [];
        $priceRows[] = ['Total MRP', $money($summary['total_mrp']), ''];
        if ($summary['mrp_discount'] > 0) {
            $priceRows[] = ['Discount on MRP', '−' . $money($summary['mrp_discount']), 'is-green'];
        }
        foreach ($summary['addons'] as $addonLabel => $addonAmount) {
            $priceRows[] = [$addonLabel, '+' . $money($addonAmount), ''];
        }
        if ($summary['coupon'] > 0) {
            $priceRows[] = ['Coupon (' . $summary['coupon_code'] . ')', '−' . $money($summary['coupon']), 'is-green'];
        }
        if ($summary['tax'] > 0) {
            $priceRows[] = ['GST', '+' . $money($summary['tax']), ''];
        }

        $shipText = $summary['shipping'] > 0
            ? $money($summary['shipping'])
            : ($summary['shipping_known'] ? 'Free' : 'Calculated at checkout');

    @endphp

    <main>
        <div class="pay-loader" id="payLoader" role="status" aria-live="polite" hidden>
            <span class="pay-spin"></span>
            <p></p>
            <small>Please do not refresh or press back.</small>
        </div>

        <section class="checkout-secA">
            <div class="container">
                <!-- TOP : title + steps -->
                <div class="co-top">
                    <div class="co-head">
                        <a href="{{ route('cart') }}" class="back-link"><i class="fa-solid fa-arrow-left-long"
                                aria-hidden="true"></i> Back to cart</a>
                        <h1>Delivery Details</h1>
                    </div>

                    <ol class="co-steps" aria-label="Checkout progress">
                        <li class="step is-done">
                            <a href="{{ route('cart') }}" class="step-link">
                                <span class="step-icon"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                                <span class="step-label">Cart</span>
                            </a>
                        </li>
                        <li class="step is-active" aria-current="step">
                            <span class="step-icon"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span>
                            <span class="step-label">Address & Payment</span>
                        </li>
                    </ol>
                </div>

                <form class="co-layout form" id="checkoutForm" action="#" method="post" novalidate>
                    @csrf
                    <div class="co-main">

                        <!-- 1. Your details -->
                        <section class="co-block">
                            <div class="co-row">
                                <h2 class="co-title"><span class="num">1</span> Your details</h2>
                                <p class="co-aside">
                                    @if ($customer)
                                        Signed in as <b>{{ $customer->name }}</b>
                                    @else
                                        Already a member?
                                        <a href="{{ route('user.login') }}" data-model=".login-pop">Sign in</a>
                                    @endif
                                </p>
                            </div>
                            <div class="fields">
                                <div class="form-group s-6">
                                    <input type="email" id="cEmail" name="email" value="{{ $prefEmail }}" placeholder=" "
                                        autocomplete="email" />
                                    <label for="cEmail">Email address</label>
                                </div>
                                <div class="form-group s-6">
                                    <input type="tel" id="cPhone" data-f="phone" name="phone" value="{{ $prefPhone }}"
                                        placeholder=" " inputmode="{{ $isIndia ? 'numeric' : 'tel' }}" maxlength="20"
                                        autocomplete="{{ $isIndia ? 'tel-national' : 'tel' }}" />
                                    <label for="cPhone">Mobile number</label>
                                </div>
                            </div>
                            <label class="check">
                                <input type="checkbox" name="updates" checked />
                                <span>Send my order updates on WhatsApp and email</span>
                            </label>
                        </section>

                        <!-- 2. Address -->
                        <section class="co-block">
                            <div class="co-row">
                                <h2 class="co-title"><span class="num">2</span> Where should we send it?</h2>
                                <p class="co-aside">
                                    Delivering to {{ $countryName }}@if ($addresses->count()) · {{ $addresses->count() }}
                                        saved
                                    {{ \Illuminate\Support\Str::plural('address', $addresses->count()) }}@endif
                                </p>
                            </div>

                            <div class="addr-list" role="radiogroup" aria-label="Choose a delivery address">

                                @foreach ($addresses as $a)
                                    @php
                                        $aId = $a->id;
                                        $aType = $a->address_type ?: 'home';
                                    @endphp
                                    <!-- Address {{ $aId }} -->
                                    <div class="addr-card">
                                        <input type="radio" name="address" id="addr{{ $aId }}" class="addr-radio"
                                            value="{{ $aId }}" data-email="{{ $a->email }}" @checked((int) $selectedId === (int) $aId) />
                                        <label for="addr{{ $aId }}" class="addr-body">
                                            <span class="addr-ico" aria-hidden="true"><i
                                                    class="fa-solid {{ $typeIcon[$aType] ?? 'fa-location-dot' }}"></i></span>
                                            <span class="addr-info">
                                                <span class="addr-top">
                                                    <strong>{{ $a->name }}</strong>
                                                    <span class="tag">{{ $typeTag[$aType] ?? 'Home' }}</span>
                                                    @if ($a->is_default)
                                                        <span class="tag tag-default">Default</span>
                                                    @endif
                                                </span>
                                                <span
                                                    class="addr-line">{{ $a->address_line_1 }}@if (filled($a->address_line_2)),
                                                    {{ $a->address_line_2 }}@endif</span>
                                                <span class="addr-line">{{ $a->city?->name }}, {{ $a->state?->name }} -
                                                    {{ $a->pincode }}</span>
                                                <span class="addr-phone"><i class="fa-solid fa-phone" aria-hidden="true"></i>
                                                    {{ $isIndia && !str_starts_with($a->phone, '+') ? '+91 ' : '' }}{{ $a->phone }}</span>
                                            </span>
                                            <span class="radio-dot" aria-hidden="true"></span>
                                        </label>

                                        <input type="checkbox" id="edit{{ $aId }}" class="edit-toggle" />
                                        <label for="edit{{ $aId }}" class="addr-edit"><i class="fa-solid fa-pen"
                                                aria-hidden="true"></i> Edit address</label>

                                        <div class="addr-form">
                                            <h3>Edit address</h3>
                                            <div class="fields">
                                                <div class="form-group s-6">
                                                    <input type="text" id="a{{ $aId }}Name" name="a{{ $aId }}_name"
                                                        data-f="name" value="{{ $a->name }}" placeholder=" "
                                                        autocomplete="name" />
                                                    <label for="a{{ $aId }}Name">Full name</label>
                                                </div>
                                                <div class="form-group s-6">
                                                    <input type="tel" id="a{{ $aId }}Phone" name="a{{ $aId }}_phone"
                                                        data-f="phone" value="{{ $a->phone }}" placeholder=" "
                                                        inputmode="{{ $isIndia ? 'numeric' : 'tel' }}" maxlength="20"
                                                        autocomplete="{{ $isIndia ? 'tel-national' : 'tel' }}" />
                                                    <label for="a{{ $aId }}Phone">Phone number</label>
                                                </div>
                                                <div class="form-group s-4">
                                                    <select id="a{{ $aId }}Country" name="a{{ $aId }}_country" data-f="country">
                                                        <option value="" hidden>Select Country</option>
                                                        @foreach ($countryOptions as $rc)
                                                            <option value="{{ $rc->iso2 }}" @selected($country && $country->id === $rc->id)>{{ $rc->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <label for="a{{ $aId }}Country">Country</label>
                                                </div>
                                                <div class="form-group s-4">
                                                    <select id="a{{ $aId }}State" name="a{{ $aId }}_state" data-f="state">
                                                        <option value="" hidden>Select State</option>
                                                        @foreach ($states as $st)
                                                            <option value="{{ $st->id }}" @selected((int) $a->state_id === (int) $st->id)>{{ $st->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <label for="a{{ $aId }}State">State</label>
                                                </div>
                                                <div class="form-group s-4">
                                                    <select id="a{{ $aId }}City" name="a{{ $aId }}_city" data-f="city">
                                                        <option value="" hidden>Select City</option>
                                                        @if ($a->city_id)
                                                            <option value="{{ $a->city_id }}" selected>{{ $a->city?->name }}
                                                            </option>
                                                        @endif
                                                    </select>
                                                    <label for="a{{ $aId }}City">City</label>
                                                </div>
                                                <div class="form-group s-4">
                                                    <input type="text" id="a{{ $aId }}Pin" name="a{{ $aId }}_pin" data-f="pin"
                                                        value="{{ $a->pincode }}" placeholder=" "
                                                        inputmode="{{ $isIndia ? 'numeric' : 'text' }}"
                                                        maxlength="{{ $isIndia ? 6 : 12 }}" autocomplete="postal-code" />
                                                    <label
                                                        for="a{{ $aId }}Pin">{{ $isIndia ? 'PIN code' : 'Postal code' }}</label>
                                                </div>
                                                <div class="form-group s-12">
                                                    <input type="text" id="a{{ $aId }}House" name="a{{ $aId }}_house"
                                                        data-f="house" value="{{ $a->address_line_1 }}" placeholder=" "
                                                        autocomplete="address-line1" />
                                                    <label for="a{{ $aId }}House">House / Flat no.</label>
                                                </div>
                                                <div class="form-group s-12">
                                                    <input type="text" id="a{{ $aId }}Street" name="a{{ $aId }}_street"
                                                        data-f="street" value="{{ $a->address_line_2 }}" placeholder=" "
                                                        autocomplete="address-line2" />
                                                    <label for="a{{ $aId }}Street">Street / Area / Locality</label>
                                                </div>
                                                <div class="form-group s-12">
                                                    <input type="text" id="a{{ $aId }}Landmark" name="a{{ $aId }}_landmark"
                                                        data-f="landmark" value="" placeholder=" " />
                                                    <label for="a{{ $aId }}Landmark">Landmark (optional)</label>
                                                </div>
                                            </div>

                                            <fieldset class="type-group">
                                                <legend>Address type</legend>
                                                <div class="type-options">
                                                    <label class="type-chip"><input type="radio" name="a{{ $aId }}_type"
                                                            data-f="type" value="home" @checked($aType === 'home') /><span><i
                                                                class="fa-solid fa-house" aria-hidden="true"></i>
                                                            Home</span></label>
                                                    <label class="type-chip"><input type="radio" name="a{{ $aId }}_type"
                                                            data-f="type" value="office" @checked($aType === 'office') /><span><i
                                                                class="fa-solid fa-briefcase" aria-hidden="true"></i>
                                                            Work</span></label>
                                                    <label class="type-chip"><input type="radio" name="a{{ $aId }}_type"
                                                            data-f="type" value="other" @checked($aType === 'other') /><span><i
                                                                class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                                            Other</span></label>
                                                </div>
                                            </fieldset>

                                            <label class="check">
                                                <input type="checkbox" name="a{{ $aId }}_default" data-f="default"
                                                    @checked($a->is_default) />
                                                <span>Keep this as my default address</span>
                                            </label>

                                            <div class="form-actions">
                                                <button type="button" class="btn btn-primary js-save-address"
                                                    data-id="{{ $aId }}">Save address</button>
                                                <label for="edit{{ $aId }}" class="btn btn-outline-primary">Cancel</label>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                <!-- Add new (full row) -->
                                <div class="addr-card addr-new">
                                    <input type="radio" name="address" id="addrNew" class="addr-radio" value="new"
                                        data-email="" @checked(!$selectedId) />
                                    <label for="addrNew" class="addr-body">
                                        <span class="addr-ico" aria-hidden="true"><i class="fa-solid fa-plus"></i></span>
                                        <span class="addr-info">
                                            <span class="addr-top"><strong>Deliver to a new address</strong></span>
                                            <span class="addr-line">Add a different name, phone number or location for this
                                                order.</span>
                                        </span>
                                        <span class="radio-dot" aria-hidden="true"></span>
                                    </label>

                                    <div class="addr-form">
                                        <div class="fields">
                                            <div class="form-group s-6">
                                                <input type="text" id="nName" name="new_name" data-f="name" placeholder=" "
                                                    autocomplete="name" />
                                                <label for="nName">Full name</label>
                                            </div>
                                            <div class="form-group s-6">
                                                <input type="tel" id="nPhone" name="new_phone" data-f="phone"
                                                    placeholder=" " inputmode="{{ $isIndia ? 'numeric' : 'tel' }}"
                                                    maxlength="20" autocomplete="{{ $isIndia ? 'tel-national' : 'tel' }}" />
                                                <label for="nPhone">Phone number</label>
                                            </div>
                                            <div class="form-group s-4">
                                                <select id="nCountry" name="new_country" data-f="country">
                                                    <option value="" hidden>Select Country</option>
                                                    @foreach ($countryOptions as $rc)
                                                        <option value="{{ $rc->iso2 }}" @selected($country && $country->id === $rc->id)>{{ $rc->name }}</option>
                                                    @endforeach
                                                </select>
                                                <label for="nCountry">Country</label>
                                            </div>
                                            <div class="form-group s-4">
                                                <select id="nState" name="new_state" data-f="state">
                                                    <option value="" hidden>Select State</option>
                                                    @foreach ($states as $st)
                                                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                                                    @endforeach
                                                </select>
                                                <label for="nState">State</label>
                                            </div>
                                            <div class="form-group s-4">
                                                <select id="nCity" name="new_city" data-f="city">
                                                    <option value="" hidden>Select City</option>
                                                </select>
                                                <label for="nCity">City</label>
                                            </div>
                                            <div class="form-group s-4">
                                                <input type="text" id="nPin" name="new_pin" data-f="pin" placeholder=" "
                                                    inputmode="{{ $isIndia ? 'numeric' : 'text' }}"
                                                    maxlength="{{ $isIndia ? 6 : 12 }}" autocomplete="postal-code" />
                                                <label for="nPin">{{ $isIndia ? 'PIN code' : 'Postal code' }}</label>
                                            </div>
                                            <div class="form-group s-12">
                                                <input type="text" id="nHouse" name="new_house" data-f="house"
                                                    placeholder=" " autocomplete="address-line1" />
                                                <label for="nHouse">House / Flat no.</label>
                                            </div>
                                            <div class="form-group s-12">
                                                <input type="text" id="nStreet" name="new_street" data-f="street"
                                                    placeholder=" " autocomplete="address-line2" />
                                                <label for="nStreet">Street / Area / Locality</label>
                                            </div>
                                            <div class="form-group s-12">
                                                <input type="text" id="nLandmark" name="new_landmark" data-f="landmark"
                                                    placeholder=" " />
                                                <label for="nLandmark">Landmark (optional)</label>
                                            </div>
                                        </div>

                                        <fieldset class="type-group">
                                            <legend>Address type</legend>
                                            <div class="type-options">
                                                <label class="type-chip"><input type="radio" name="new_type" data-f="type"
                                                        value="home" checked /><span><i class="fa-solid fa-house"
                                                            aria-hidden="true"></i> Home</span></label>
                                                <label class="type-chip"><input type="radio" name="new_type" data-f="type"
                                                        value="office" /><span><i class="fa-solid fa-briefcase"
                                                            aria-hidden="true"></i> Work</span></label>
                                                <label class="type-chip"><input type="radio" name="new_type" data-f="type"
                                                        value="other" /><span><i class="fa-solid fa-location-dot"
                                                            aria-hidden="true"></i> Other</span></label>
                                            </div>
                                        </fieldset>

                                        <label class="check">
                                            <input type="checkbox" name="new_default" data-f="default" />
                                            <span>Save this address for next time</span>
                                        </label>

                                        <div class="form-actions">
                                            <button type="button" class="btn btn-primary js-save-address" data-id="">Save
                                                &amp; deliver here</button>
                                            <label for="{{ $firstAddrId ? 'addr' . $firstAddrId : 'addrNew' }}"
                                                class="btn btn-outline-primary">Cancel</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 3. Delivery method -->
                        <section class="co-block">
                            <div class="co-row">
                                <h2 class="co-title"><span class="num">3</span> How soon do you need it?</h2>
                                <p class="co-aside">Dispatched within 2–4 working days</p>
                            </div>

                            <div class="method-list" role="radiogroup" aria-label="Choose a delivery method">
                                @forelse ($shippingOptions as $opt)
                                    @php
                                        $d = now()->addWeekdays(max(1, $opt['max_days']));
                                        $days = ($opt['min_days'] && $opt['min_days'] !== $opt['max_days'])
                                            ? $opt['min_days'] . '-' . $opt['max_days']
                                            : $opt['max_days'];
                                        $optPrice = $opt['free'] ? 'Free'
                                            : ($opt['known'] ? ($opt['charge'] > 0 ? $money($opt['charge']) : 'Free') : 'Calculated at checkout');
                                    @endphp
                                    <label class="method">
                                        <input type="radio" name="delivery" value="{{ $opt['method'] }}"
                                            @checked($shipSelected === $opt['method']) />
                                        <span class="method-body">
                                            <span class="method-date" aria-hidden="true">
                                                <small>{{ $d->format('D') }}</small>
                                                <b>{{ $d->format('d') }}</b>
                                                <em>{{ $d->format('M') }}</em>
                                            </span>
                                            <span class="method-text">
                                                <strong>{{ $opt['name'] }}</strong>
                                                <small>{{ $days }} working
                                                    days{{ filled($opt['note']) ? ' · ' . $opt['note'] : '' }}</small>
                                                <span
                                                    class="method-price {{ $optPrice === 'Free' ? 'is-free' : '' }}">{{ $optPrice }}</span>
                                            </span>
                                            <span class="radio-dot" aria-hidden="true"></span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="co-aside">Delivery to {{ $countryName }} is not available yet. Please contact us.
                                    </p>
                                @endforelse
                            </div>
                        </section>


                        <section class="co-block pm">
                            <div class="co-row">
                                <h2 class="co-title"><span class="num">4</span> Choose how to pay</h2>
                            </div>

                            <input type="radio" name="payment" id="pmOnline" class="pm-radio" value="online" checked />
                            @if ($codEnabled)
                                <input type="radio" name="payment" id="pmCod" class="pm-radio" value="cod" />
                            @endif

                            <div class="pm-tabs" role="radiogroup" aria-label="Choose a payment method">
                                <label for="pmOnline" class="pm-tab">
                                    <span class="pm-icon"><i class="fa-solid fa-shield-halved"
                                            aria-hidden="true"></i></span>
                                    <span class="pm-text"><strong>Pay Online</strong><small>UPI, Cards, Net
                                            Banking</small></span>
                                    <span class="radio-dot" aria-hidden="true"></span>
                                    <span class="pm-badge">Instant confirmation</span>
                                </label>
                                @if ($codEnabled)
                                    <label for="pmCod" class="pm-tab">
                                        <span class="pm-icon"><i class="fa-solid fa-dollar-sign" aria-hidden="true"></i></span>
                                        <span class="pm-text"><strong>Cash on Delivery</strong><small>Pay when it
                                                arrives</small></span>
                                        <span class="radio-dot" aria-hidden="true"></span>
                                        <span class="pm-badge">Pay at the door</span>
                                    </label>
                                @endif
                            </div>

                            <p class="pm-info pm-online">
                                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                                <span>
                                    You will pay on our secure page. We never store your card or bank details.
                                    <span class="pm-chips"><em>UPI</em><em>Visa</em><em>Mastercard</em><em>Net
                                            Banking</em></span>
                                </span>
                            </p>
                            @if ($codEnabled)
                                <p class="pm-info pm-cod">
                                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                    <span>Please keep the exact amount ready for our delivery partner.</span>
                                </p>
                            @endif
                        </section>


                        <section class="co-block">
                            <div class="co-row">
                                <h2 class="co-title"><span class="num">5</span> Billing address</h2>
                            </div>
                            <label class="check">
                                <input type="checkbox" id="billSame" checked>
                                <span>Billing address is the same as shipping address</span>
                            </label>
                            <div class="fields" id="billForm" hidden>
                                <div class="form-group s-12"><input type="text" id="bName" placeholder=" "><label
                                        for="bName">Full name</label></div>
                                <div class="form-group s-6"><input type="text" id="bHouse" placeholder=" "><label
                                        for="bHouse">House / Flat no.</label></div>
                                <div class="form-group s-6"><input type="text" id="bStreet" placeholder=" "><label
                                        for="bStreet">Street / Area</label></div>
                                <div class="form-group s-4"><input type="text" id="bPin" placeholder=" "
                                        maxlength="12"><label for="bPin">Postal / PIN code</label></div>
                                <div class="form-group s-4">
                                    <select id="bState">
                                        <option value="" hidden></option>
                                        @foreach ($states as $st)
                                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="bState">State</label>
                                </div>
                                <div class="form-group s-4">
                                    <select id="bCity">
                                        <option value="" hidden></option>
                                    </select>
                                    <label for="bCity">City</label>
                                </div>
                            </div>
                        </section>

                    </div>

                    <!-- ============ SUMMARY ============ -->
                    <aside class="co-summary" aria-label="Order summary">
                        <div class="sum-head">
                            <h4>Order Summary</h4>
                            <a href="{{ route('cart') }}">Edit cart</a>
                        </div>

                        <div class="box price-box">
                            <div class="box-head">
                                <h5>In your cart <span>({{ $summary['count'] }}
                                        {{ \Illuminate\Support\Str::plural('item', $summary['count']) }})</span></h5>
                            </div>

                            <ul class="mini-list">
                                @foreach ($items as $item)
                                    @php
                                        $p = $item->product;
                                        $small = collect($item->selected_attributes ?? [])->pluck('value')->filter()->implode(' · ');
                                        $addonNames = $item->addons->pluck('detail')->filter()->implode(', ');
                                        $small .= ($small !== '' && $addonNames !== '' ? ' · ' : '') . $addonNames;
                                    @endphp
                                    <li>
                                        <span class="mini-img">
                                            <img src="{{ asset($item->display_image) }}" alt="" width="60" height="60"
                                                loading="lazy" />
                                            <b>{{ $item->quantity }}</b>
                                        </span>
                                        <span class="mini-text">
                                            <strong>{{ $p->name }}</strong>
                                            @if ($small !== '')
                                                <small>{{ $small }}</small>
                                            @endif
                                        </span>
                                        <span class="mini-price">@money($item->total)</span>
                                    </li>
                                @endforeach
                            </ul>

                            <dl class="rows">
                                @foreach ($priceRows as [$rLabel, $rValue, $rClass])
                                    <div class="row {{ $rClass }}">
                                        <dt>{{ $rLabel }}</dt>
                                        <dd>{{ $rValue }}</dd>
                                    </div>
                                @endforeach
                                <div class="row">
                                    <dt>Shipping Fee</dt>
                                    @if ($summary['shipping'] > 0)
                                        <dd>@money($summary['shipping'])</dd>
                                    @elseif ($summary['shipping_known'])
                                        <dd class="is-green">Free</dd>
                                    @else
                                        <dd>Calculated at checkout</dd>
                                    @endif
                                </div>
                                <div class="row row-total">
                                    <dt>Total Amount<small>Inclusive of all taxes</small></dt>
                                    <dd>@money($summary['total'])</dd>
                                </div>
                            </dl>

                            @if ($summary['saved'] > 0)
                                <p class="save-chip">
                                    <i class="fa-solid fa-piggy-bank" aria-hidden="true"></i> You are saving
                                    @money($summary['saved']) on this order
                                </p>
                            @endif

                            <a href="javascript:void(0)" class="btn btn-primary place-btn js-place-order pay-label">
                                Pay Securely
                                <i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i>
                            </a>

                            <p class="terms-note">
                                By continuing, you agree to our <a href="#">Terms</a> and
                                <a href="#">Privacy Policy</a>.
                            </p>

                            <ul class="sum-trust">
                                <li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Secure checkout</li>
                                <li><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i> 7-day returns</li>
                                <li><i class="fa-solid fa-hammer" aria-hidden="true"></i> Handcrafted in India</li>
                            </ul>
                        </div>

                        <a href="javascript:void(0)" class="co-help">
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                            <span>Need help? <b>Chat with our team</b></span>
                            <i class="fa-solid fa-arrow-right-long go" aria-hidden="true"></i>
                        </a>
                    </aside>
                </form>

                <!-- mobile sticky bar -->
                <div class="co-bar">
                    <div class="bar-total">
                        <span>Total</span>
                        <strong>@money($summary['total'])</strong>
                    </div>
                    <a href="javascript:void(0)" class="btn btn-primary js-place-order pay-label">
                        Pay Securely
                        <i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>
    </main>
@endsection

@push('scripts')
    @if (!empty($beginCheckoutScript))
        <script>{!! $beginCheckoutScript !!}</script>
    @endif

    @php $gateway = \App\Models\PaymentSetting::activeGateway(); @endphp
    <script
        src="{{ $gateway === 'razorpay' ? 'https://checkout.razorpay.com/v1/checkout.js' : 'https://sdk.cashfree.com/js/v3/cashfree.js' }}"></script>

    @php
        $coJs = [
            'auth' => (bool) $customer,
            'country' => $country?->iso2,
            'gateway' => $gateway,
            'siteName' => config('app.name'),
            'guest' => $customer ? null : session('guest_checkout_address'),
            'cities' => route('state.cities', ':id'),
            'states' => route('country.states', ':iso'),
            'addressStore' => route('address.store'),
            'addressUpdate' => route('address.update', ':id'),
            'changeDefault' => route('checkout.change-default-address'),
            'guestAddress' => route('checkout.guest-address'),
            'trackStep' => route('checkout.track-step'),
            'shippingMethod' => route('checkout.shipping-method'),
            'placeOrder' => route('checkout.place-order'),
            'cashfreeVerify' => route('checkout.cashfree.verify'),
            'razorpaySuccess' => route('checkout.razorpay.success'),
            'login' => route('user.login'),
            'paymentStatus' => route('checkout.payment-status', ':id'),
            'itemsTotal' => round((float) $cart->items->sum('total'), 2),
        ];
    @endphp
    <script>
        $(function () {
            var CO = @json($coJs);
            var ui = window.cartUI || {};
            var wasGuest = !CO.auth, busy = false, pending = null, savedId = null;

            function notify(type, title, text) {
                if (ui.notify) return ui.notify(type, title, text);
                if (type === 'error') alert(text || title);
            }
            function errText(xhr) {
                if (ui.errorText) return ui.errorText(xhr);
                var j = xhr.responseJSON || {};
                return (j.errors && Object.values(j.errors)[0][0]) || j.message || 'Something went wrong. Please try again.';
            }
            function send(url, method, data) {
                return $.ajax({ url: url, method: method, dataType: 'json', contentType: 'application/json', data: JSON.stringify(data || {}) });
            }
            function setBusy(on) {
                busy = on;
                $('.js-place-order').css({ pointerEvents: on ? 'none' : '', opacity: on ? .6 : '' });
            }
            function loader(on, text) {
                $('#payLoader p').text(text || '');
                $('#payLoader').prop('hidden', !on);
            }
            function fail(msg) { loader(false); setBusy(false); notify('error', 'Payment', msg); }
            function go(v) { loader(true, 'Order confirmed. Redirecting...'); window.location.href = v.redirect_url; }

            function checkStatus(orderId, tries) {
                loader(true, 'Confirming your payment...');
                function retry() {
                    if (tries > 1) return setTimeout(function () { checkStatus(orderId, tries - 1); }, 2000);
                    fail('Payment is not confirmed yet. If money was deducted, do not pay again. Check My Orders or contact us.');
                }
                $.getJSON(CO.paymentStatus.replace(':id', orderId))
                    .done(function (r) { r.paid ? go(r) : retry(); })
                    .fail(retry);
            }

            function confirmPayment(url, data, orderId) {
                loader(true, 'Confirming your payment...');
                send(url, 'POST', data).done(go).fail(function () { checkStatus(orderId, 8); });
            }

            function failXhr(xhr) { fail(errText(xhr)); }

            $('#checkoutForm').on('submit', function (e) { e.preventDefault(); });

            $(document).on('change', 'input[name="delivery"]', function () {
                send(CO.shippingMethod, 'POST', { method: this.value })
                    .done(function () { location.reload(); }).fail(failXhr);
            });

            // saved address changed: reload so GST and shipping match it
            $(document).on('change', 'input[name="address"]', function () {
                var em = $(this).data('email');
                if (em) $('#cEmail').val(em);
                if (CO.auth && !wasGuest && this.value !== 'new') {
                    send(CO.changeDefault, 'POST', { address_id: this.value })
                        .done(function () { location.reload(); }).fail(failXhr);
                }
            });

            function payLabel() {
                var cod = $('input[name="payment"]:checked').val() === 'cod';
                var label = cod ? 'Place Order' : 'Pay Securely';

                $('.pay-label').html(label + ' <i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i>');
            }
            $(document).on('change', 'input[name="payment"]', payLabel);
            payLabel();

            $('#billSame').on('change', function () { $('#billForm').prop('hidden', this.checked); });

            // ── country / state / city ──
            function options(list, label) {
                var html = '<option value="" hidden>' + label + '</option>';
                $.each(list, function (_, i) { html += '<option value="' + i.id + '">' + $('<i>').text(i.name).html() + '</option>'; });
                return html;
            }
            function fill($s, list, label, selected) {
                $s.html(options(list, label));
                if (selected) $s.val(String(selected));
                $s.trigger('change.select2');
            }
            function loadCities($city, stateId, selected) {
                fill($city, [], 'Select City');
                if (!stateId) return;
                $.getJSON(CO.cities.replace(':id', stateId))
                    .done(function (list) { fill($city, list, 'Select City', selected); });
            }
            function setPhoneCountry(el, iso) {
                if (!el || !iso) return;
                var iti = window.intlTelInput.getInstance(el);
                if (!iti) return;

                // a number saved with + keeps its own dial code
                if ($.trim(el.value).charAt(0) === '+') {
                    iti.setNumber(el.value);
                } else {
                    iti.setCountry(iso.toLowerCase());
                }
            }

            function applyCountry($f, iso) {
                var india = iso === 'IN';

                $f.find('[data-f="phone"]').each(function () { setPhoneCountry(this, iso); });

                // top mobile number follows the new-address country
                if ($f.closest('.addr-new').length) setPhoneCountry($('#cPhone')[0], iso);

                var $pin = $f.find('[data-f="pin"]');
                $pin.attr({ maxlength: india ? 6 : 12, inputmode: india ? 'numeric' : 'text' });
                $pin.closest('.form-group').find('label').text(india ? 'PIN code' : 'Postal code');
            }
            $(document).on('change', '.addr-form [data-f="country"]', function () {
                var $f = $(this).closest('.addr-form');
                applyCountry($f, this.value);
                fill($f.find('[data-f="state"]'), [], 'Select State');
                fill($f.find('[data-f="city"]'), [], 'Select City');
                $.getJSON(CO.states.replace(':iso', this.value))
                    .done(function (list) { fill($f.find('[data-f="state"]'), list, 'Select State'); });
            });
            $(document).on('change', '.addr-form [data-f="state"]', function () {
                loadCities($(this).closest('.addr-form').find('[data-f="city"]'), this.value);
            });
            $(document).on('change', '#bState', function () { loadCities($('#bCity'), this.value); });
            $('.addr-form').each(function () {
                var st = $(this).find('[data-f="state"]').val(), $c = $(this).find('[data-f="city"]');
                if (st && $c.val()) loadCities($c, st, $c.val());
            });

            // ── phone copy ──
            var $top = $('#cPhone'), $ship = $('#nPhone'), edited = false;
            function copyPhone() {
                var a = window.intlTelInput.getInstance($top[0]), b = window.intlTelInput.getInstance($ship[0]);
                if (edited || !a || !b) return;
                b.setCountry(a.getSelectedCountryData().iso2);
                $ship.val($top.val());
            }
            $top.on('input countrychange', copyPhone);
            $ship.on('input close:countrydropdown', function () { edited = this.value !== ''; });
            copyPhone();

            function readForm($s) {
                function v(f) { return $.trim($s.find('[data-f="' + f + '"]').val()); }
                var iso = v('country');
                return {
                    name: v('name'), email: $.trim($('#cEmail').val()),
                    phone: phoneValue($s.find('[data-f="phone"]')[0], iso) || phoneValue($top[0], iso),
                    country: iso || null, pincode: v('pin'), state_id: v('state'), city_id: v('city'),
                    address_line_1: v('house'),
                    address_line_2: [v('street'), v('landmark')].filter(Boolean).join(', ') || null,
                    address_type: $s.find('input[data-f="type"]:checked').val() || 'home',
                    is_default: $s.find('[data-f="default"]').is(':checked')
                };
            }

            // guest details come back after a country reload
            if (CO.guest) {
                var g = CO.guest, $n = $('.addr-new .addr-form');
                $('#cEmail').val(g.email);
                $.each({ name: g.name, phone: g.phone, pin: g.pincode, house: g.address_line_1, street: g.address_line_2 }, function (k, val) {
                    $n.find('[data-f="' + k + '"]').val(val);
                });
                $n.find('[data-f="state"]').val(g.state_id).trigger('change.select2');
                loadCities($n.find('[data-f="city"]'), g.state_id, g.city_id);
                edited = true;
            }

            // apply the selected country to all phone fields on page load
            if (CO.guest && CO.guest.phone) $top.val(CO.guest.phone);

            $('[data-f="phone"]').each(function () {
                setPhoneCountry(this, CO.country);
            });

            // ── payment ──
            function method() {
                return $('input[name="payment"]:checked').val() === 'cod' ? 'cod' : CO.gateway;
            }

            function pay(address) {
                var m = method();
                var data = $.extend({ payment_method: m, billing_same: $('#billSame').is(':checked') }, address);
                data.seen_total = CO.itemsTotal;
                if (!data.billing_same) {
                    $.extend(data, {
                        bill_name: $('#bName').val(), bill_address_line_1: $('#bHouse').val(),
                        bill_address_line_2: $('#bStreet').val() || null, bill_pincode: $('#bPin').val(),
                        bill_state_id: $('#bState').val(), bill_city_id: $('#bCity').val()
                    });
                }
                setBusy(true);
                loader(true, 'Please wait...');

                send(CO.placeOrder, 'POST', data).done(function (res) {
                    if (!res.success) return fail(res.message);
                    savedId = res.address_id || savedId;

                    if (m === 'cod') return go(res);
                    loader(false);

                    if (m === 'razorpay') {
                        if (!window.Razorpay) return fail('Payment service could not load. Please refresh.');
                        new Razorpay({
                            key: res.key_id, order_id: res.razorpay_order_id,
                            amount: res.amount, currency: res.currency,
                            name: CO.siteName, prefill: res.prefill,
                            handler: function (r) {
                                confirmPayment(CO.razorpaySuccess, $.extend({ order_id: res.order_id }, r), res.order_id);
                            },
                            modal: { ondismiss: function () { checkStatus(res.order_id, 2); } }
                        }).open();
                        return;
                    }

                    if (!window.Cashfree) return fail('Payment service could not load. Please refresh.');
                    Cashfree({ mode: res.mode })
                        .checkout({ paymentSessionId: res.payment_session_id, redirectTarget: '_modal' })
                        .then(function (result) {
                            if (result && result.redirect) return;
                            if (result && result.error) return checkStatus(res.order_id, 2);
                            confirmPayment(CO.cashfreeVerify, { order_id: res.order_id }, res.order_id);
                        })
                        .catch(function () { fail('Could not open the payment window.'); });
                }).fail(failXhr);
            }

            // guest: validate address, then login popup, then pay
            function guestContinue() {
                if (busy) return;
                var data = readForm($('.addr-new .addr-form'));
                setBusy(true);
                send(CO.guestAddress, 'POST', data).done(function () {
                    // another country: reload for its currency and shipping
                    if (data.country && data.country !== CO.country) return location.reload();
                    setBusy(false);
                    pending = data;
                    send(CO.trackStep, 'POST', { step: 'login_prompt' });
                    var $open = $('[data-model=".login-pop"]').first();
                    if ($open.length) $open.trigger('click'); else location.href = CO.login;
                }).fail(failXhr);
            }

            $(document).on('click', '.login-pop .close', function () { pending = null; });
            $(document).on('auth:success', function (e) {
                var data = pending;
                pending = null;
                if (!data) return;
                e.preventDefault();
                CO.auth = true;
                $('.login-pop .close').first().trigger('click');
                pay(data);
            });

            $(document).on('click', '.js-save-address', function () {
                var $b = $(this), $s = $b.closest('.addr-form'), id = $b.data('id');
                if (!CO.auth) return guestContinue();
                var req = id
                    ? send(CO.addressUpdate.replace(':id', id), 'PUT', readForm($s))
                    : send(CO.addressStore, 'POST', readForm($s));
                req.done(function () { location.reload(); }).fail(failXhr);
            });

            $(document).on('click', '.js-place-order', function (e) {
                e.preventDefault();
                if (busy) return;
                if (!CO.auth) return guestContinue();
                if (savedId) return pay({ address_id: savedId });

                var val = $('input[name="address"]:checked').val();
                if (wasGuest && val === 'new') return pay(readForm($('.addr-new .addr-form')));
                if (!val || val === 'new') return notify('error', 'Address', 'Please save your delivery address first.');

                setBusy(true);
                send(CO.changeDefault, 'POST', { address_id: val })
                    .done(function () { pay({ address_id: val }); }).fail(failXhr);
            });
        });
    </script>
@endpush