@include('admin.top-header')

<div class="main-section">
    @include('admin.header')

    <style>
        .sr-page { background:#f1f2f4; padding:24px 28px; min-height:100vh; font-family:'Inter',system-ui,sans-serif; color:#202223; }
        .sr-page * { box-sizing:border-box; }
        .sr-page h1 { font-size:20px; margin:0 0 4px; font-weight:650; }
        .sr-sub { font-size:12.5px; color:#6d7175; margin-bottom:16px; }
        .sr-alert { padding:12px 16px; border-radius:8px; font-size:13px; margin-bottom:12px; }
        .sr-alert.ok { background:#e3f1ec; color:#007a5e; }
        .sr-alert.warn { background:#fff5cc; color:#916a00; }
        .sr-alert.err { background:#fce8e8; color:#b22222; }
        .sr-tabs { display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap; }
        .sr-tab { border:1px solid #e3e5e8; background:#fff; border-radius:8px; padding:9px 18px; font-size:13px; font-weight:600; color:#6d7175; cursor:pointer; }
        .sr-tab.active { background:#303d89; border-color:#303d89; color:#fff; }
        .sr-tab small { font-weight:500; opacity:.8; margin-left:4px; }
        .sr-card { background:#fff; border:1px solid #e3e5e8; border-radius:12px; margin-bottom:16px; overflow:hidden; }
        .sr-head { padding:14px 20px; background:#fafafa; border-bottom:1px solid #e3e5e8; }
        .sr-head h5 { margin:0; font-size:13px; font-weight:650; }
        .sr-head p { margin:3px 0 0; font-size:12px; color:#8c9196; }
        .sr-scroll { overflow-x:auto; }
        .sr-table { width:100%; border-collapse:collapse; font-size:13px; }
        .sr-table th { background:#fafafa; font-size:11px; letter-spacing:.04em; text-transform:uppercase; color:#8c9196; padding:9px 10px; border-bottom:1px solid #e3e5e8; white-space:nowrap; text-align:left; }
        .sr-table th.c { text-align:center; border-left:1px solid #e3e5e8; }
        .sr-table td { padding:8px 10px; border-bottom:1px solid #f0f1f3; vertical-align:middle; }
        .sr-table td.sep { border-left:1px solid #f0f1f3; }
        .sr-table input[type=number] { height:34px; width:96px; border:1px solid #e3e5e8; border-radius:8px; padding:0 8px; font-size:13px; }
        .sr-note { font-size:11.5px; color:#8c9196; padding:10px 20px; border-top:1px solid #e3e5e8; background:#fafafa; }
        .sr-bar { background:#fff; border:1px solid #e3e5e8; border-radius:12px; padding:14px 20px; display:flex; justify-content:flex-end; }
        .sr-btn { border-radius:8px; padding:9px 18px; font-size:13px; font-weight:600; cursor:pointer; border:1px solid #303d89; background:#303d89; color:#fff; }
    </style>

    @php
        $classLabels = ['pcs' => 'Number of Pcs', 'weight' => 'Weight', 'dimension' => 'Dimension'];
        $zones = ['local' => 'Local', 'state' => 'State Wise', 'inter' => 'Inter State'];
        $sym = app(\App\Support\Region::class)->defaultSymbol();

        $ir = fn($c, $m, $z, $f) => old("india.$c.$m.$z.$f", $zoneRates["$c|$m|$z"]->{$f . '_charge'} ?? '');
        $cr = fn($cl, $cid, $m, $f) => old("countries.$cl.$cid.$m.$f", $countryRates["$cid|$m|$cl"]->{$f . '_charge'} ?? '');
    @endphp

    <div class="app-content content container-fluid">
        <div class="sr-page">

            <h1>Shipping Rates</h1>
            <div class="sr-sub">
                All amounts are in the default currency ({{ $sym }}). The shipping class (Pcs / Weight / Dimension), its
                minimum and step, free delivery and delivery timelines are set in
                <a href="{{ route('admin.admin-setting.index', ['tab' => 'shipping']) }}">Settings → Shipping Charges</a>.
            </div>

            @if (session('success'))<div class="sr-alert ok">{{ session('success') }}</div>@endif
            @if (session('warning'))<div class="sr-alert warn">{{ session('warning') }}</div>@endif
            @if ($errors->any())
                <div class="sr-alert err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif

            <form method="POST" action="{{ route('admin.shipping-rates.update') }}">
                @csrf
                <input type="hidden" name="active_class" id="activeClass" value="{{ $activeClass }}">

                <div class="sr-tabs">
                    @foreach ($classLabels as $class => $label)
                        <button type="button" class="sr-tab {{ $activeClass === $class ? 'active' : '' }}"
                            data-class="{{ $class }}">Based on {{ $label }}@if ($defaultClass === $class)<small>(default)</small>@endif</button>
                    @endforeach
                </div>

                @foreach ($classLabels as $class => $label)
                    @php $extraLabel = $class === 'pcs' ? 'Per Extra Pc' : 'Per Extra Step'; @endphp

                    <div class="sr-panel" data-class="{{ $class }}" style="{{ $activeClass === $class ? '' : 'display:none' }}">

                        {{-- ═══ INDIA ONLY: Local / State / Inter State ═══ --}}
                        @if ($india)
                            <div class="sr-card">
                                <div class="sr-head">
                                    <h5>{{ $india->name }}: Based on {{ $label }}</h5>
                                    <p>Rate depends on the delivery address: Local, State Wise or Inter State.</p>
                                </div>
                                <div class="sr-scroll">
                                    <table class="sr-table">
                                        <thead>
                                            <tr>
                                                <th rowspan="2">Delivery Type</th>
                                                @foreach ($zones as $zl)
                                                    <th colspan="2" class="c">{{ $zl }}</th>
                                                @endforeach
                                            </tr>
                                            <tr>
                                                @foreach ($zones as $zl)
                                                    <th class="c">Base ({{ $sym }})</th>
                                                    <th>{{ $extraLabel }} ({{ $sym }})</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($methods as $m)
                                                <tr>
                                                    <td><b>{{ $m->name }}</b></td>
                                                    @foreach ($zones as $z => $zl)
                                                        @foreach (['base', 'extra'] as $f)
                                                            <td class="{{ $f === 'base' ? 'sep' : '' }}">
                                                                <input type="number" min="0" step="0.01"
                                                                    name="india[{{ $class }}][{{ $m->id }}][{{ $z }}][{{ $f }}]"
                                                                    value="{{ $ir($class, $m->id, $z, $f) }}">
                                                            </td>
                                                        @endforeach
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="sr-note">Base covers the minimum {{ $class === 'pcs' ? 'pcs' : 'weight' }}; every extra {{ $class === 'pcs' ? 'pc' : 'step' }} adds the "{{ $extraLabel }}" amount.</div>
                            </div>
                        @endif

                        {{-- ═══ ALL OTHER COUNTRIES (incl. a non-India default): one rate per country ═══ --}}
                        <div class="sr-card">
                            <div class="sr-head">
                                <h5>{{ $india ? 'Other Countries' : 'Countries' }}: Based on {{ $label }}</h5>
                                <p>One rate per country (no state split).
                                    @if ($india) Only enabled countries other than {{ $india->name }} are listed.
                                    @else Only enabled countries are listed. @endif
                                </p>
                            </div>
                            <div class="sr-scroll">
                                <table class="sr-table">
                                    <thead>
                                        <tr>
                                            <th rowspan="2">Country</th>
                                            <th rowspan="2">Currency</th>
                                            @foreach ($methods as $m)
                                                <th colspan="2" class="c">{{ $m->name }}</th>
                                            @endforeach
                                        </tr>
                                        <tr>
                                            @foreach ($methods as $m)
                                                <th class="c">Base ({{ $sym }})</th>
                                                <th>{{ $extraLabel }} ({{ $sym }})</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($otherCountries as $c)
                                            <tr>
                                                <td>
                                                    <b>{{ $c->name }}</b>
                                                    @if ($c->is_default)<small style="color:#8c9196">(default)</small>@endif
                                                </td>
                                                <td>{{ $c->currency_code }}</td>
                                                @foreach ($methods as $m)
                                                    @foreach (['base', 'extra'] as $f)
                                                        <td class="{{ $f === 'base' ? 'sep' : '' }}">
                                                            <input type="number" min="0" step="0.01"
                                                                name="countries[{{ $class }}][{{ $c->id }}][{{ $m->id }}][{{ $f }}]"
                                                                value="{{ $cr($class, $c->id, $m->id, $f) }}"
                                                                placeholder="{{ $f === 'base' ? 'not available' : '' }}">
                                                        </td>
                                                    @endforeach
                                                @endforeach
                                            </tr>
                                        @empty
                                            <tr><td colspan="{{ 2 + $methods->count() * 2 }}" style="padding:18px;color:#8c9196">
                                                    No other country is enabled. Enable countries in
                                                    <a href="{{ route('admin.countries.index') }}">Countries &amp; Currency</a>.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="sr-note">Leave <b>Base</b> empty if that delivery type is not available for the country. If a country has no rate at all, customers there cannot place orders.</div>
                        </div>
                    </div>
                @endforeach

                <div class="sr-bar">
                    <button type="submit" class="sr-btn"><i class="fa fa-save"></i> Save Shipping Rates</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.sr-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var c = this.dataset.class;
            document.querySelectorAll('.sr-tab').forEach(function (b) { b.classList.toggle('active', b === btn); });
            document.querySelectorAll('.sr-panel').forEach(function (p) { p.style.display = p.dataset.class === c ? '' : 'none'; });
            document.getElementById('activeClass').value = c;
        });
    });
</script>

@include('admin.footer')