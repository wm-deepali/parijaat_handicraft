@php
    $active = old('active_gateway', $payment->active_gateway ?? 'cashfree');

    $gateways = [
        'cashfree' => [
            'name' => 'Cashfree Payments',
            'desc' => 'UPI, Cards, Net Banking, Wallets & EMI',
            'webhook' => 'cashfree.webhook',
            'help' => 'Cashfree Dashboard → Developers → Webhooks: paste this URL and enable Payment Success and Payment Failed. It is verified with your Secret Key.',
            'test' => ['cf_test_app_id' => 'Test App ID', 'cf_test_secret' => 'Test Secret Key'],
            'live' => ['cf_live_app_id' => 'Live App ID', 'cf_live_secret' => 'Live Secret Key'],
        ],
        'razorpay' => [
            'name' => 'Razorpay',
            'desc' => 'UPI, Cards, Net Banking, Wallets & EMI',
            'webhook' => 'razorpay.webhook',
            'help' => 'Razorpay Dashboard → Settings → Webhooks: paste this URL and enable payment.captured, order.paid and payment.failed. Test and Live use separate secrets.',
            'test' => ['test_key_id' => 'Test Key ID', 'test_key_secret' => 'Test Key Secret', 'test_webhook_secret' => 'Test Webhook Secret'],
            'live' => ['live_key_id' => 'Live Key ID', 'live_key_secret' => 'Live Key Secret', 'live_webhook_secret' => 'Live Webhook Secret'],
        ],
    ];

    $modes = [
        'test' => ['Test API Keys', 'fa-flask', 'Use these keys while testing. No real money is processed.'],
        'live' => ['Live API Keys', 'fa-circle-check', 'Enter your production keys. Keep these secret.'],
    ];

    $eyeStyle = 'border:1px solid var(--border);border-left:none;border-radius:0 var(--radius-sm) var(--radius-sm) 0;background:var(--bg);padding:0 12px;cursor:pointer;color:var(--text-hint);flex-shrink:0';
@endphp

<form method="POST" action="{{ route('admin.payment-settings.store') }}" id="paymentForm">
    @csrf

    <div class="settings-content" style="max-width:720px">

        <div class="settings-section">
            <div class="settings-section-title"><i class="fa-solid fa-credit-card"></i> Active Payment Gateway</div>
            <p class="settings-section-desc">Only one gateway can be active at a time.</p>

            @foreach ($gateways as $key => $g)
                <label class="razorpay-header" style="cursor:pointer">
                    <input type="radio" name="active_gateway" value="{{ $key }}" @checked($active === $key)>
                    <div>
                        <div class="razorpay-name">{{ $g['name'] }}</div>
                        <div class="razorpay-desc">{{ $g['desc'] }}</div>
                    </div>
                </label>
            @endforeach
        </div>

        <span class="mode-pill mode-test" id="modePill">Test Mode</span>

        <div class="info-banner amber" id="modeBanner">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <div id="modeBannerText">You are currently in <strong>Test Mode</strong>. Payments will not be captured.
                Switch to Live Mode only when you are ready to accept real payments.</div>
        </div>

        <div class="settings-section">
            <div class="settings-section-title"><i class="fa-solid fa-toggle-on"></i> Mode</div>
            <div class="toggle-row" style="padding:14px 0">
                <div>
                    <div class="toggle-info-label">Live Mode</div>
                    <div class="toggle-info-sub">Toggle ON to accept real payments from customers.</div>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" id="liveToggle" name="live_mode" value="1"
                        {{ old('live_mode', $payment->live_mode ?? 0) ? 'checked' : '' }} onchange="toggleMode(this)">
                    <span class="toggle-track"></span>
                </label>
            </div>
        </div>

        <hr class="section-divider">

        <div class="settings-section">
            <div class="settings-section-title"><i class="fa-solid fa-link"></i> Webhook URL</div>
            @foreach ($gateways as $key => $g)
                <div class="gateway-box" data-gateway="{{ $key }}">
                    <p class="settings-section-desc">{{ $g['help'] }}</p>
                    <div class="api-key-card">
                        <div class="api-key-card-title">Webhook Endpoint</div>
                        <div class="input-wrap">
                            <span class="input-prefix"><i class="fa fa-link"></i></span>
                            <input type="text" id="webhook_{{ $key }}" class="field-input monospace" readonly
                                value="{{ Route::has($g['webhook']) ? route($g['webhook']) : 'Webhook route not enabled yet' }}">
                            <button type="button" onclick="copyWebhookUrl('webhook_{{ $key }}', this)"
                                style="{{ $eyeStyle }}"><i class="fa fa-copy"></i></button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @foreach ($modes as $mode => [$title, $icon, $desc])
            <hr class="section-divider">

            <div class="settings-section" id="rp-{{ $mode }}">
                <div class="settings-section-title"><i class="fa-solid {{ $icon }}"></i> {{ $title }}</div>
                <p class="settings-section-desc">{{ $desc }}</p>

                @foreach ($gateways as $key => $g)
                    <div class="gateway-box" data-gateway="{{ $key }}">
                        @foreach ($g[$mode] as $field => $label)
                            @php $secret = str_contains($field, 'secret'); @endphp
                            <div class="api-key-card">
                                <div class="api-key-card-title">{{ $label }}</div>
                                <div class="input-wrap">
                                    <span class="input-prefix"><i class="fa {{ $secret ? 'fa-lock' : 'fa-key' }}"></i></span>
                                    <input type="{{ $secret ? 'password' : 'text' }}" name="{{ $field }}" id="{{ $field }}"
                                        class="field-input monospace" autocomplete="new-password"
                                        value="{{ old($field, $payment->{$field} ?? '') }}" placeholder="{{ $label }}">
                                    @if ($secret)
                                        <button type="button" onclick="togglePass('{{ $field }}', this)"
                                            style="{{ $eyeStyle }}"><i class="fa fa-eye"></i></button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endforeach

    </div>

    <div class="action-bar">
        <button class="btn-secondary-dash" type="reset">Discard Changes</button>
        <button class="btn-primary-dash" type="submit">
            <i class="fa fa-save"></i> Save Payment Settings
        </button>
    </div>
</form>

<style>
    .api-key-card input:hover::placeholder,
    .api-key-card input:focus::placeholder {
        color: transparent;
    }

    .api-key-card input::placeholder {
        transition: color .15s ease;
    }
</style>

<script>
    function copyWebhookUrl(id, btn) {
        navigator.clipboard.writeText(document.getElementById(id).value).then(() => {
            const icon = btn.querySelector('i');
            icon.className = 'fa fa-check';
            setTimeout(() => icon.className = 'fa fa-copy', 1500);
        });
    }

    (function () {
        const form = document.getElementById('paymentForm');

        function showGateway() {
            const checked = form.querySelector('input[name="active_gateway"]:checked');
            form.querySelectorAll('.gateway-box').forEach(box => {
                box.style.display = checked && box.dataset.gateway === checked.value ? '' : 'none';
            });
        }

        form.querySelectorAll('input[name="active_gateway"]').forEach(r => r.addEventListener('change', showGateway));

        // Discard: wait for the form to reset, then refresh the UI
        form.addEventListener('reset', () => setTimeout(() => {
            showGateway();
            if (typeof toggleMode === 'function') toggleMode(document.getElementById('liveToggle'));
        }));

        showGateway();
    })();
</script>