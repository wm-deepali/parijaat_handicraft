@include('admin.top-header')

<div class="main-section">
    @include('admin.header')
    @include('admin.partials.dash-styles')

    <div class="app-content content container-fluid">
        <div class="list-page">

            <div class="list-page-header">
                <div>
                    <h1>Certificates</h1>
                    <div class="crumb">
                        <a href="{{ route('admin.dashboard') }}">Dashboard</a><span>›</span>Certificates
                    </div>
                    <p class="muted" style="margin-top:6px">Shown on both the About page slider and the Certifications page.</p>
                </div>
                <div style="display:flex;gap:8px">
                    <a href="{{ route('certifications') }}" target="_blank" class="btn-secondary-dash">
                        <i class="fa fa-external-link"></i> View Page
                    </a>
                    <button type="button" class="btn-primary-dash" id="btnAdd"><i class="fa fa-plus"></i> Add Certificate</button>
                </div>
            </div>

            <div class="list-card">
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width:70px">Order</th>
                                <th style="width:110px">Preview</th>
                                <th>Title</th>
                                <th style="width:100px">Status</th>
                                <th style="width:100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($certificates as $c)
                                <tr id="row{{ $c->id }}" data-item="{{ $c->toJson() }}">
                                    <td class="muted">{{ $c->sort_order }}</td>
                                    <td>
                                        @if ($c->image_url)
                                            <img src="{{ $c->image_url }}" class="thumb" alt="">
                                        @else
                                            <span class="pill pill-warn">No image</span>
                                        @endif
                                    </td>
                                    <td><b>{{ $c->title }}</b></td>
                                    <td>
                                        <span class="pill {{ $c->status ? 'pill-on' : 'pill-off' }}">
                                            {{ $c->status ? 'Visible' : 'Hidden' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px">
                                            <button type="button" class="action-btn edit js-edit" title="Edit"><i class="fa fa-pencil"></i></button>
                                            <button type="button" class="action-btn danger js-delete" data-id="{{ $c->id }}" title="Delete"><i class="fa fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align:center;padding:40px" class="muted">
                                        No certificates yet. Click "Add Certificate".
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="dm-overlay" id="itemModal">
    <div class="dm-box">
        <form id="itemForm" enctype="multipart/form-data">
            <div class="dm-head">
                <h5 id="itemModalTitle">Add certificate</h5>
                <button type="button" class="dm-x js-close">&times;</button>
            </div>
            <div class="dm-body">
                <div class="field">
                    <label class="lbl" for="i_title">Title</label>
                    <input type="text" id="i_title" name="title">
                </div>
                <div class="field">
                    <label class="lbl" for="i_image">Certificate image</label>
                    <img src="" class="cur-img" id="curImg" alt="" style="display:none">
                    <input type="file" id="i_image" name="image" accept=".jpg,.jpeg,.png,.webp">
                    <div class="hint">JPG, PNG or WEBP, max 6 MB. Leave empty to keep the current image.</div>
                </div>
                <div class="field">
                    <label class="lbl" for="i_sort_order">Order</label>
                    <input type="text" id="i_sort_order" name="sort_order" inputmode="numeric" placeholder="Leave empty to add at the end">
                </div>
                <label class="check-line">
                    <input type="checkbox" name="status" value="1" checked> Show on the website
                </label>
            </div>
            <div class="dm-foot">
                <button type="button" class="btn-secondary-dash js-close">Cancel</button>
                <button type="submit" class="btn-primary-dash" id="itemSave">Save</button>
            </div>
        </form>
    </div>
</div>

@include('admin.footer')

<script>
    var STORE_URL = "{{ route('admin.certifications.store') }}";
    var UPDATE_URL = "{{ route('admin.certifications.update', ':id') }}";
    var DELETE_URL = "{{ route('admin.certifications.destroy', ':id') }}";
    var TOKEN = "{{ csrf_token() }}";

    var $modal = $('#itemModal'), $form = $('#itemForm'), editId = null;

    function openModal() { $modal.addClass('open'); $('body').css('overflow', 'hidden'); }
    function closeModal() { $modal.removeClass('open'); $('body').css('overflow', ''); }
    function errMsg(xhr) {
        var j = xhr.responseJSON || {};
        return (j.errors && Object.values(j.errors)[0][0]) || j.message || 'Something went wrong';
    }

    $('.js-close').on('click', closeModal);
    $modal.on('mousedown', function (e) { if (e.target === this) closeModal(); });

    $('#btnAdd').on('click', function () {
        editId = null;
        $form[0].reset();
        $('#itemModalTitle').text('Add certificate');
        $('#curImg').hide();
        $form.find('[name="status"]').prop('checked', true);
        openModal();
    });

    $(document).on('click', '.js-edit', function () {
        var it = $(this).closest('tr').data('item');
        editId = it.id;

        $form[0].reset();
        $('#itemModalTitle').text('Edit certificate');
        $form.find('[name="title"]').val(it.title || '');
        $form.find('[name="sort_order"]').val(it.sort_order);
        $form.find('[name="status"]').prop('checked', !!it.status);
        if (it.image_url) { $('#curImg').attr('src', it.image_url).show(); } else { $('#curImg').hide(); }

        openModal();
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        var $btn = $('#itemSave').prop('disabled', true);
        var fd = new FormData(this);
        fd.append('_token', TOKEN);

        var url = STORE_URL;
        if (editId) { url = UPDATE_URL.replace(':id', editId); fd.append('_method', 'PUT'); }

        $.ajax({
            url: url, type: 'POST', data: fd, processData: false, contentType: false,
            success: function (res) {
                closeModal();
                Swal.fire({ icon: 'success', title: 'Saved', text: res.message, timer: 1200, showConfirmButton: false })
                    .then(function () { window.location.reload(); });
            },
            error: function (xhr) { Swal.fire('Error', errMsg(xhr), 'error'); },
            complete: function () { $btn.prop('disabled', false); }
        });
    });

    $(document).on('click', '.js-delete', function () {
        var id = $(this).data('id');

        Swal.fire({
            title: 'Delete this certificate?', text: 'It will be removed from both pages.', icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, Delete'
        }).then(function (r) {
            if (!r.isConfirmed) return;

            $.ajax({
                url: DELETE_URL.replace(':id', id), type: 'DELETE', data: { _token: TOKEN },
                success: function () { $('#row' + id).fadeOut(300, function () { $(this).remove(); }); },
                error: function () { Swal.fire('Error', 'Something went wrong', 'error'); }
            });
        });
    });
</script>