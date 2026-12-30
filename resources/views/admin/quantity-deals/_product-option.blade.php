@php
    $variantSkus = $p->variants->pluck('sku')->filter()->unique()->implode(', ');
    $sku = $p->sku ?: $variantSkus;
@endphp
<option value="{{ $p->id }}"
    data-name="{{ $p->name }}"
    data-sku="{{ $sku }}"
    data-keywords="{{ $variantSkus }}"
    data-price="{{ number_format($p->price, 2) }}"
    @selected($selected == $p->id)>{{ $p->name }}</option>