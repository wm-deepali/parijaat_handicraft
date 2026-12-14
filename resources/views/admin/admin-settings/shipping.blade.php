@php
    $classLabels = ['pcs' => 'Number of Pcs', 'weight' => 'Weight', 'dimension' => 'Dimension'];
    $stepOptions = [100 => '100 gm', 200 => '200 gm', 250 => '250 gm', 500 => '500 gm', 1000 => '1 Kg'];
    $defClass = old('default_class', $shipping->default_class ?? 'weight');
@endphp

<form action="{{ route('admin.admin-setting.shipping.store') }}" method="POST">
    @csrf
    <div class="settings-content">

        {{-- ═══ 1. GENERAL ═══ --}}
        <div class="settings-section">
            <h3 class="settings-section-title"><i class="fa-solid fa-truck-fast"></i> Shipping Charges</h3>
            <p class="settings-section-desc">Free delivery and the shipping charge type apply to every country. The actual
                rates are entered on the <a href="{{ route('admin.shipping-rates.index') }}"><b>Shipping Rates</b></a> page.</p>

            <div class="form-grid">
                <div class="field-group">
                    <label class="field-label">Free Standard Delivery Above (Min. Order Value)</label>
                    <div class="input-wrap">
                        <span class="input-prefix">@defaultSymbol()</span>
                        <input type="number" min="0" step="0.01" name="free_delivery_threshold" class="field-input"
                            value="{{ old('free_delivery_threshold', $shipping->free_delivery_threshold ?? '') }}">
                    </div>
                    <span class="field-hint">Same for all countries. Amount is in the default currency. Makes Standard
                        Delivery free; Expedited is always charged. Leave empty to disable.</span>
                </div>

                <div class="field-group">
                    <label class="field-label">Shipping Charge Type <span class="req">*</span></label>
                    <select name="default_class" id="shipClass" class="field-select">
                        @foreach ($classLabels as $k => $label)
                            <option value="{{ $k }}" @selected($defClass === $k)>Based on {{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="field-hint">Applies to all products until a class is chosen per category.</span>
                </div>
            </div>

            {{-- settings of the selected type --}}
            <div class="cls-block" data-class="pcs" style="margin-top:16px">
                <div class="form-grid">
                    <div class="field-group">
                        <label class="field-label">Minimum Number of Pcs</label>
                        <input type="number" min="1" name="min_pcs" class="field-input"
                            value="{{ old('min_pcs', $shipping->min_pcs ?? '') }}">
                        <span class="field-hint">Base charge covers this many pcs; each extra pc adds the extra charge.</span>
                    </div>
                </div>
            </div>

            <div class="cls-block" data-class="weight" style="margin-top:16px">
                <div class="form-grid">
                    <div class="field-group">
                        <label class="field-label">Minimum Weight (grams)</label>
                        <input type="number" min="0" name="min_weight" class="field-input"
                            value="{{ old('min_weight', $shipping->min_weight ?? '') }}">
                        <span class="field-hint">Product weight is entered in grams on each product.</span>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Extra Weight Step</label>
                        <select name="weight_step" class="field-select">
                            @foreach ($stepOptions as $g => $l)
                                <option value="{{ $g }}" @selected((int) old('weight_step', $shipping->weight_step ?? 500) === $g)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="cls-block" data-class="dimension" style="margin-top:16px">
                <div class="form-grid-3">
                    <div class="field-group">
                        <label class="field-label">Volumetric Divisor</label>
                        <input type="number" min="1000" name="dim_divisor" class="field-input"
                            value="{{ old('dim_divisor', $shipping->dim_divisor ?? 5000) }}">
                        <span class="field-hint">Length × Width × Height (cm) ÷ divisor = kg. Courier standard is 5000.</span>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Minimum Weight (grams)</label>
                        <input type="number" min="0" name="dim_min_weight" class="field-input"
                            value="{{ old('dim_min_weight', $shipping->dim_min_weight ?? '') }}">
                    </div>
                    <div class="field-group">
                        <label class="field-label">Extra Weight Step</label>
                        <select name="dim_step" class="field-select">
                            @foreach ($stepOptions as $g => $l)
                                <option value="{{ $g }}" @selected((int) old('dim_step', $shipping->dim_step ?? 500) === $g)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <hr class="section-divider">

        {{-- ═══ 2. DELIVERY TYPES MASTER ═══ --}}
        <div class="settings-section">
            <h3 class="settings-section-title"><i class="fa-solid fa-clock"></i> Delivery Types &amp; Timeline</h3>
            <p class="settings-section-desc">These names and working days are shown on the checkout page.</p>

            <div style="overflow-x:auto">
                <table class="table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Type</th><th>Display Name</th><th>Min Days</th><th>Max Days</th><th>Note</th><th>Active</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shippingMethods as $m)
                            <tr>
                                <td><b>{{ ucfirst($m->code) }}</b></td>
                                <td><input type="text" maxlength="60" name="methods[{{ $m->id }}][name]" class="field-input"
                                        value="{{ old("methods.$m->id.name", $m->name) }}"></td>
                                <td><input type="number" min="0" max="365" name="methods[{{ $m->id }}][min_days]"
                                        class="field-input" style="width:90px"
                                        value="{{ old("methods.$m->id.min_days", $m->min_days) }}"></td>
                                <td><input type="number" min="0" max="365" name="methods[{{ $m->id }}][max_days]"
                                        class="field-input" style="width:90px"
                                        value="{{ old("methods.$m->id.max_days", $m->max_days) }}"></td>
                                <td><input type="text" maxlength="120" name="methods[{{ $m->id }}][note]" class="field-input"
                                        placeholder="e.g. Tracked" value="{{ old("methods.$m->id.note", $m->note) }}"></td>
                                <td>
                                    @if ($m->code === 'standard')
                                        <span class="field-hint">Always on</span>
                                    @else
                                        <label class="toggle-switch">
                                            <input type="checkbox" name="methods[{{ $m->id }}][is_active]" value="1"
                                                @checked(old("methods.$m->id.is_active", $m->is_active))>
                                            <span class="toggle-track"></span>
                                        </label>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="action-bar">
        <a href="{{ route('admin.shipping-rates.index') }}" class="btn-secondary-dash"><i class="fa fa-money-bill"></i> Open Shipping Rates</a>
        <button type="submit" class="btn-primary-dash"><i class="fa fa-floppy-disk"></i> Save Shipping Settings</button>
    </div>
</form>

<script>
    (function () {
        var sel = document.getElementById('shipClass');
        function toggleClassBlocks() {
            document.querySelectorAll('.cls-block').forEach(function (b) {
                b.style.display = b.dataset.class === sel.value ? '' : 'none';
            });
        }
        sel.addEventListener('change', toggleClassBlocks);
        toggleClassBlocks();
    })();
</script>