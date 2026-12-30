<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

<style>
    .select2-container--default .select2-selection--single {
        height: auto; min-height: 44px; display: flex; align-items: center;
        border: 1px solid #e3e5e8; border-radius: 8px; background: #fff;
    }
    .select2-container--default.select2-container--open .select2-selection--single,
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #303d89; box-shadow: 0 0 0 3px rgba(48,61,137,.12);
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        flex: 1; padding: 6px 56px 6px 12px; line-height: 1.4; white-space: normal;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 100%; right: 8px; }
    .select2-container--default .select2-selection--single .select2-selection__clear {
        position: absolute; right: 32px; top: 50%; transform: translateY(-50%);
        height: auto; margin: 0; font-size: 18px; color: #8c9196;
    }
    .select2-dropdown {
        border: 1px solid #e3e5e8; border-radius: 10px; overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,.12);
    }
    .select2-search--dropdown { padding: 10px; }
    .select2-container--default .select2-search--dropdown .select2-search__field {
        height: 38px; border: 1px solid #e3e5e8; border-radius: 8px; padding: 0 12px; outline: none;
    }
    .select2-container--default .select2-results > .select2-results__options { max-height: 340px; }
    .select2-results__option { padding: 10px 14px; border-bottom: 1px solid #f1f2f4; }
    .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable,
    .select2-container--default .select2-results__option--selected {
        background: #f0f1fc; color: #202223;
    }
    .ps-name { font-size: 13.5px; font-weight: 600; color: #202223; }
    .ps-meta { display: flex; justify-content: space-between; align-items: center; margin-top: 4px; }
    .ps-sku {
        font: 700 11.5px 'SF Mono', Consolas, monospace; color: #303d89;
        background: #e8eafa; padding: 2px 8px; border-radius: 5px;
    }
    .ps-price { font-size: 12.5px; color: #6d7175; }
</style>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(function () {
    function productTemplate(item) {
        if (!item.element || !item.id) return item.text;

        const el = $(item.element);
        const meta = $('<div class="ps-meta">').append(
            $('<span class="ps-sku">').text(el.data('sku') || 'No SKU'),
            $('<span class="ps-price">').text('Price: ' + el.data('price'))
        );

        return $('<div>').append($('<div class="ps-name">').text(item.text), meta);
    }

    $('.product-search').select2({
        width: '100%',
        placeholder: 'Search by SKU or product name',
        allowClear: true,
        templateResult: productTemplate,
        templateSelection: productTemplate,
        matcher: function (params, data) {
            const term = $.trim(params.term || '').toLowerCase();
            if (!term) return data;

            const el = $(data.element);
            const text = [data.text, el.data('sku'), el.data('keywords')].join(' ').toLowerCase();

            return term.split(/\s+/).every(word => text.includes(word)) ? data : null;
        }
    });
});
</script>