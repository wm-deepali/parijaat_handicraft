@include('admin.top-header')

<div class="main-section">
    @include('admin.header')
    @include('admin.partials.dash-styles')

    @php
        $fields = $def['items']['fields'];
        $max = $def['items']['max'] ?? null;
        $canAdd = !$max || $items->count() < $max;
    @endphp

    <div class="app-content content container-fluid">
        <div class="list-page">

            <div class="list-page-header">
                <div>
                    <h1>{{ $def['items']['label'] }}</h1>
                    <div class="crumb">
                        <a href="{{ route('admin.dashboard') }}">Dashboard</a><span>›</span>
                        <a href="{{ route('admin.about.index', ['page' => \App\Models\AboutSection::pageOf($key)]) }}">About Page</a><span>›</span>
                        {{ $def['label'] }}
                    </div>
                </div>
                <div style="display:flex;gap:8px">
                    <a href="{{ route('admin.about.edit', $key) }}" class="btn-secondary-dash">
                        <i class="fa fa-pencil"></i> Edit section content
                    </a>
                    @if ($canAdd)
                        <button type="button" class="btn-primary-dash" id="btnAdd">
                            <i class="fa fa-plus"></i> Add Item
                        </button>
                    @endif
                </div>
            </div>

            @if ($max)
                <p class="muted" style="margin:-8px 0 14px">This section shows exactly {{ $max }} cards.</p>
            @endif

            <div class="list-card">
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width:70px">Order</th>
                                <th style="width:90px">Preview</th>
                                <th>Details</th>
                                @if (in_array('number', $fields))
                                    <th style="width:110px">Number</th>
                                @endif
                                <th style="width:100px">Status</th>
                                <th style="width:100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr id="row{{ $item->id }}" data-item="{{ $item->toJson() }}">
                                    <td class="muted">{{ $item->sort_order }}</td>
                                    <td>
                                        @if (in_array('image', $fields))
                                            @if ($item->image_url)
                                                <img src="{{ $item->image_url }}" class="thumb" alt="">
                                            @else
                                                <span class="pill pill-warn">No image</span>
                                            @endif
                                        @else
                                            <span class="icon-prev"><i class="{{ $item->icon }}"></i></span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($item->eyebrow)
                                            <div class="muted">{{ $item->eyebrow }}</div>
                                        @endif
                                        <b>{{ $item->title }}</b>
                                        @if ($item->text)
                                            <div class="muted">{{ \Illuminate\Support\Str::limit($item->text, 110) }}</div>
                                        @endif
                                    </td>
                                    @if (in_array('number', $fields))
                                        <td><b>{{ $item->number }}{{ $item->suffix }}</b></td>
                                    @endif
                                    <td>
                                        <span class="pill {{ $item->status ? 'pill-on' : 'pill-off' }}">
                                            {{ $item->status ? 'Visible' : 'Hidden' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px">
                                            <button type="button" class="action-btn edit js-edit" title="Edit">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="action-btn danger js-delete"
                                                data-id="{{ $item->id }}" title="Delete">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align:center;padding:40px" class="muted">
                                        Nothing here yet. Click "Add Item" to create the first one.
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

{{-- ============ Add / Edit modal ============ --}}
<div class="dm-overlay" id="itemModal">
    <div class="dm-box">
        <form id="itemForm" enctype="multipart/form-data">
            <div class="dm-head">
                <h5 id="itemModalTitle">Add item</h5>
                <button type="button" class="dm-x js-close">&times;</button>
            </div>

            <div class="dm-body">
                @foreach ($fields as $col)
                    @php [$label, $type, $hint] = \App\Models\AboutItem::FIELDS[$col]; @endphp
                    <div class="field">
                        <label class="lbl" for="i_{{ $col }}">{{ $label }}</label>

                        @if ($type === 'textarea')
                            <textarea id="i_{{ $col }}" name="{{ $col }}" rows="4"></textarea>
                        @elseif ($type === 'image')
                            <img src="" class="cur-img" id="curImg" alt="" style="display:none">
                            <input type="file" id="i_{{ $col }}" name="{{ $col }}"
                                accept=".jpg,.jpeg,.png,.webp">
                        @else
                            <input type="text" id="i_{{ $col }}" name="{{ $col }}"
                                @if ($col === 'number') inputmode="numeric" @endif>
                        @endif

                        @if ($hint)
                            <div class="hint">{{ $hint }}</div>
                        @endif
                    </div>
                @endforeach

                <div class="field">
                    <label class="lbl" for="i_sort_order">Order</label>
                    <input type="text" id="i_sort_order" name="sort_order" inputmode="numeric"
                        placeholder="Leave empty to add at the end">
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
    var STORE_URL = "{{ route('admin.about.items.store', $key) }}";
    var UPDATE_URL = "{{ route('admin.about.items.update', ':id') }}";
    var DELETE_URL = "{{ route('admin.about.items.destroy', ':id') }}";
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
        $('#itemModalTitle').text('Add item');
        $('#curImg').hide();
        $form.find('[name="status"]').prop('checked', true);
        openModal();
    });

    $(document).on('click', '.js-edit', function () {
        var it = $(this).closest('tr').data('item');
        editId = it.id;

        $form[0].reset();
        $('#itemModalTitle').text('Edit item');

        $form.find('input[type=text], textarea').each(function () {
            if (this.name in it) { $(this).val(it[this.name] == null ? '' : it[this.name]); }
        });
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
        if (editId) {
            url = UPDATE_URL.replace(':id', editId);
            fd.append('_method', 'PUT');
        }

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
            title: 'Delete this item?', text: 'This action cannot be undone.', icon: 'warning',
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