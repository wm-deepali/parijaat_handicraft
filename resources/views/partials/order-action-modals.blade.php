{{-- Cancel-order + Return-item modals for the dashboard (My Orders tab).
     Include once in front-pages/dashboard.blade.php: @include('front-pages.partials.order-action-modals') --}}

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/sass/dashboard/order-actions.css') }}" />
@endpush

{{-- ========== CANCEL ORDER ========== --}}
<div class="oa-modal" id="cancelModal" hidden>
    <div class="oa-backdrop" data-oa-close></div>
    <div class="oa-dialog" role="dialog" aria-modal="true" aria-labelledby="cancelTitle">
        <button type="button" class="oa-close" data-oa-close aria-label="Close">&times;</button>
        <h3 id="cancelTitle">Cancel order <span id="cancelNumber"></span></h3>
        <p class="oa-sub">This can't be undone. Orders that are already shipped can't be cancelled.</p>

        <form class="form" id="cancelForm" novalidate>
            <input type="hidden" id="cancel-id" value="">
            <div class="form-group">
                <select id="cancel-reason" name="reason" required>
                    <option value="" hidden></option>
                    <option>Ordered by mistake</option>
                    <option>Found a better price elsewhere</option>
                    <option>Delivery is taking too long</option>
                    <option>Want to change address or items</option>
                    <option>Other</option>
                </select>
                <label for="cancel-reason">Reason for cancelling</label>
                <span class="error"></span>
            </div>
            <div class="form-group">
                <input type="text" id="cancel-note" name="note" placeholder=" " maxlength="500" />
                <label for="cancel-note">Additional note (optional)</label>
                <span class="error"></span>
            </div>
            <p class="oa-note" id="cancelRefundNote" hidden>
                You've already paid for this order. Once cancelled, our team will process your refund.
            </p>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Cancel Order</button>
                <button type="button" class="btn btn-outline-primary" data-oa-close>Keep Order</button>
            </div>
        </form>
    </div>
</div>

{{-- ========== RETURN ITEM ========== --}}
<div class="oa-modal" id="returnModal" hidden>
    <div class="oa-backdrop" data-oa-close></div>
    <div class="oa-dialog" role="dialog" aria-modal="true" aria-labelledby="returnTitle">
        <button type="button" class="oa-close" data-oa-close aria-label="Close">&times;</button>
        <h3 id="returnTitle">Return item</h3>
        <p class="oa-sub" id="returnItemName"></p>

        <form class="form" id="returnForm" enctype="multipart/form-data" novalidate>
            <input type="hidden" id="ret-order" value="">
            <input type="hidden" name="order_item_id" id="ret-item" value="">

            <div class="form-group">
                <select id="ret-reason" name="return_reason_id" required>
                    <option value="" hidden></option>
                    @foreach ($returnReasons as $rr)
                        <option value="{{ $rr->id }}">{{ $rr->title }}</option>
                    @endforeach
                </select>
                <label for="ret-reason">Reason for return</label>
                <span class="error"></span>
            </div>

            <div class="form-group">
                <input type="text" id="ret-details" name="details" placeholder=" " maxlength="1000" />
                <label for="ret-details">Tell us more (optional)</label>
                <span class="error"></span>
            </div>

            <h5 class="oa-label">Where should we send your refund?</h5>
            <div class="oa-method type-pills">
                <label class="pill"><input type="radio" name="refund_method" value="upi" checked /> <span>UPI ID</span></label>
                <label class="pill"><input type="radio" name="refund_method" value="qr" /> <span>QR Code</span></label>
                <label class="pill"><input type="radio" name="refund_method" value="bank" /> <span>Bank Transfer</span></label>
            </div>

            <div class="oa-group" data-method="upi">
                <div class="form-group">
                    <input type="text" id="ret-upi" name="upi_id" placeholder=" " maxlength="100" />
                    <label for="ret-upi">UPI ID (e.g. name@bank)</label>
                    <span class="error"></span>
                </div>
            </div>

            <div class="oa-group" data-method="qr" hidden>
                <div class="oa-file">
                    <label for="ret-qr">Upload your UPI QR code (JPG / PNG, max 2 MB)</label>
                    <input type="file" id="ret-qr" name="qr_image" accept="image/*" />
                </div>
            </div>

            <div class="oa-group" data-method="bank" hidden>
                <div class="form-grid">
                    <div class="form-group">
                        <input type="text" id="ret-bank" name="bank_name" placeholder=" " maxlength="100" />
                        <label for="ret-bank">Bank Name</label>
                        <span class="error"></span>
                    </div>
                    <div class="form-group">
                        <input type="text" id="ret-accname" name="account_name" placeholder=" " maxlength="100" />
                        <label for="ret-accname">Account Holder Name</label>
                        <span class="error"></span>
                    </div>
                    <div class="form-group">
                        <input type="text" id="ret-accno" name="account_number" placeholder=" " maxlength="30" inputmode="numeric" />
                        <label for="ret-accno">Account Number</label>
                        <span class="error"></span>
                    </div>
                    <div class="form-group">
                        <input type="text" id="ret-ifsc" name="ifsc_code" placeholder=" " maxlength="20" />
                        <label for="ret-ifsc">IFSC Code</label>
                        <span class="error"></span>
                    </div>
                    <div class="form-group">
                        <input type="text" id="ret-branch" name="bank_branch" placeholder=" " maxlength="100" />
                        <label for="ret-branch">Branch (optional)</label>
                        <span class="error"></span>
                    </div>
                    <div class="form-group">
                        <select id="ret-acctype" name="account_type">
                            <option value="" hidden></option>
                            <option value="savings">Savings</option>
                            <option value="current">Current</option>
                            <option value="salary">Salary</option>
                        </select>
                        <label for="ret-acctype">Account Type (optional)</label>
                        <span class="error"></span>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit Return Request</button>
                <button type="button" class="btn btn-outline-primary" data-oa-close>Close</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(function () {
            var URLS = {
                cancel: "{{ route('user.orders.cancel', ':id') }}",
                ret: "{{ route('user.orders.return', ':id') }}"
            };
            var CSRF = $('meta[name="csrf-token"]').attr('content');

            function errText(xhr) {
                var j = xhr.responseJSON || {};
                return (j.errors && Object.values(j.errors)[0][0]) || j.message || 'Something went wrong. Please try again.';
            }
            function toast(type, title, text) {
                var ui = window.cartUI || {};
                if (ui.notify) return ui.notify(type, title, text);
                if (type === 'error') alert(text || title);
            }
            function openModal($m) { $m.prop('hidden', false); $('body').addClass('overflow-hidden'); }
            function closeModals() { $('.oa-modal').prop('hidden', true); $('body').removeClass('overflow-hidden'); }
            function done() { window.location.hash = '#tab-3'; window.location.reload(); }

            $(document).on('click', '[data-oa-close]', closeModals);
            $(document).on('keydown', function (e) { if (e.key === 'Escape') closeModals(); });

            // ===== Cancel =====
            $(document).on('click', '.js-cancel-open', function () {
                var $b = $(this);
                $('#cancelForm')[0].reset();
                $('#cancel-id').val($b.data('order'));
                $('#cancelNumber').text('#' + $b.data('number'));
                $('#cancelRefundNote').prop('hidden', String($b.data('refund')) !== '1');
                openModal($('#cancelModal'));
            });

            $('#cancelForm').on('submit', function (e) {
                e.preventDefault();
                var $b = $(this).find('[type=submit]');
                if ($b.data('busy')) return;

                var reason = $('#cancel-reason').val();
                if (!reason) { toast('error', 'Cancel order', 'Please select a reason.'); return; }

                $b.data('busy', true);
                $.ajax({
                    url: URLS.cancel.replace(':id', $('#cancel-id').val()), method: 'POST', dataType: 'json',
                    data: { reason: reason, note: $.trim($('#cancel-note').val()) },
                    headers: { 'X-CSRF-TOKEN': CSRF }
                })
                    .done(done)
                    .fail(function (xhr) { $b.data('busy', false); toast('error', 'Cancel order', errText(xhr)); });
            });

            // ===== Return =====
            function syncMethod() {
                var m = $('#returnForm input[name="refund_method"]:checked').val();
                $('#returnForm .oa-group').each(function () {
                    $(this).prop('hidden', $(this).data('method') !== m);
                });
            }
            $('#returnForm input[name="refund_method"]').on('change', syncMethod);

            $(document).on('click', '.js-return-open', function () {
                var $b = $(this);
                $('#returnForm')[0].reset();
                $('#ret-order').val($b.data('order'));
                $('#ret-item').val($b.data('item'));
                $('#returnItemName').text($b.data('name'));
                syncMethod();
                openModal($('#returnModal'));
            });

            $('#returnForm').on('submit', function (e) {
                e.preventDefault();
                var $b = $(this).find('[type=submit]');
                if ($b.data('busy')) return;

                if (!$('#ret-reason').val()) { toast('error', 'Return', 'Please select a reason.'); return; }

                // only send the refund fields of the chosen method
                var fd = new FormData(this);
                var m = $('#returnForm input[name="refund_method"]:checked').val();
                var keep = { upi: ['upi_id'], qr: ['qr_image'], bank: ['bank_name', 'account_name', 'account_number', 'ifsc_code', 'bank_branch', 'account_type'] };
                $.each(keep, function (method, fields) {
                    if (method !== m) $.each(fields, function (_, f) { fd.delete(f); });
                });

                $b.data('busy', true);
                $.ajax({
                    url: URLS.ret.replace(':id', $('#ret-order').val()), method: 'POST', data: fd,
                    processData: false, contentType: false, dataType: 'json',
                    headers: { 'X-CSRF-TOKEN': CSRF }
                })
                    .done(done)
                    .fail(function (xhr) { $b.data('busy', false); toast('error', 'Return', errText(xhr)); });
            });
        });
    </script>
@endpush