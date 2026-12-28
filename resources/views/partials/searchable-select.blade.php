@once
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
        <style>
            .form-group .select2-container .select2-selection--single {
                height: 52px;
            }

            .form-group .select2-selection--single .select2-selection__rendered {
                line-height: 52px;
            }

            .form-group .select2-selection--single .select2-selection__arrow {
                height: 50px;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script>
            $(function () {
                $('.addr-form select, .bill-form select').each(function () {
                    var $s = $(this);
                    if ($.fn.niceSelect) $s.niceSelect('destroy');
                    $s.select2({
                        width: '100%',
                        placeholder: $s.find('option[value=""]').text() || ' '
                    });
                });
            });
        </script>
    @endpush
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/css/intlTelInput.css">
        <style>
            .form-group .iti {
                width: 100%;
            }

            .form-group .iti input+label {
                left: 95px;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/intlTelInput.min.js"></script>
        <script>
            $(function () {
                $('input[data-f="phone"]').each(function () {
                    var $label = $(this).closest('.form-group').children('label');

                    window.intlTelInput(this, {
                        initialCountry: '{{ strtolower($country?->iso2 ?? 'in') }}',
                        separateDialCode: true,
                        loadUtils: () => import('https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/utils.js')
                    });

                    $(this).after($label);   // keeps the floating label working
                });
            });

            // 10 digits for an Indian number on an Indian address, otherwise +countrycode
            function phoneValue(el, addressIso) {
                var iti = window.intlTelInput.getInstance(el);
                var raw = $.trim(el.value);
                if (!raw || !iti) return raw;

                if (iti.getSelectedCountryData().iso2 === 'in' && addressIso === 'IN') {
                    return raw.replace(/\D/g, '').replace(/^0/, '');
                }
                return iti.getNumber() || raw;
            }
        </script>
    @endpush
@endonce