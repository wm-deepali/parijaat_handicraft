@include('admin.top-header')

<div class="main-section">
    @include('admin.header')
    @include('admin.partials.dash-styles')

    <div class="app-content content container-fluid">
        <div class="list-page">

            <div class="list-page-header">
                <div>
                    <h1>{{ $def['label'] }}</h1>
                    <div class="crumb">
                        <a href="{{ route('admin.dashboard') }}">Dashboard</a><span>›</span>
                        <a href="{{ route('admin.about.index', ['page' => \App\Models\AboutSection::pageOf($key)]) }}">About
                            Page</a><span>›</span>{{ $def['label'] }}
                    </div>
                </div>
                <div style="display:flex;gap:8px">
                    @isset($def['items'])
                        <a href="{{ route('admin.about.items', $key) }}" class="btn-secondary-dash">
                            <i class="fa fa-list"></i> Manage {{ strtolower($def['items']['label']) }}
                        </a>
                    @endisset
                    @isset($def['link'])
                        <a href="{{ route($def['link']['route']) }}" class="btn-secondary-dash">
                            <i class="fa fa-certificate"></i> {{ $def['link']['label'] }}
                        </a>
                    @endisset
                    <a href="{{ route('admin.about.index', ['page' => \App\Models\AboutSection::pageOf($key)]) }}"
                        class="btn-secondary-dash">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <form id="secForm" enctype="multipart/form-data">
                <div class="form-card" style="max-width:820px">
                    <div class="form-card-head">Content</div>
                    <div class="form-card-body">

                        @foreach ($def['fields'] as $col => $f)
                            @php
                                $label = $f[0];
                                $type = $f[1];
                                $hint = $f[2] ?? null;
                            @endphp
                            <div class="field">
                                <label class="lbl" for="f_{{ $col }}">{{ $label }}</label>

                                @if ($type === 'textarea')
                                    <textarea id="f_{{ $col }}" name="{{ $col }}"
                                        rows="{{ $col === 'description' ? 7 : 3 }}">{{ $section->{$col} }}</textarea>
                                @elseif ($type === 'image')
                                    @if ($section->image_url)
                                        <img src="{{ $section->image_url }}" class="cur-img" alt="">
                                        <label class="check-line">
                                            <input type="checkbox" name="remove_{{ $col }}" value="1"> Remove current image
                                            (the default image will be used)
                                        </label>
                                    @endif
                                    <input type="file" id="f_{{ $col }}" name="{{ $col }}" accept=".jpg,.jpeg,.png,.webp">
                                    <div class="hint">JPG, PNG or WEBP, max 4 MB.</div>
                                @else
                                    <input type="text" id="f_{{ $col }}" name="{{ $col }}" value="{{ $section->{$col} }}">
                                @endif

                                @if ($hint && $type !== 'image')
                                    <div class="hint">{{ $hint }}</div>
                                @endif
                            </div>
                        @endforeach

                        <label class="check-line">
                            <input type="checkbox" name="status" value="1" {{ !$section->exists || $section->status ? 'checked' : '' }}>
                            Show this section on the About page
                        </label>

                        <div style="margin-top:20px">
                            <button type="submit" class="btn-primary-dash" id="saveBtn">
                                <i class="fa fa-save"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>

@include('admin.footer')

<script>
    $('#secForm').on('submit', function (e) {
        e.preventDefault();

        var $btn = $('#saveBtn').prop('disabled', true);
        var fd = new FormData(this);
        fd.append('_token', "{{ csrf_token() }}");
        fd.append('_method', 'PUT');

        $.ajax({
            url: "{{ route('admin.about.update', $key) }}",
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                Swal.fire({ icon: 'success', title: 'Saved', text: res.message, timer: 1400, showConfirmButton: false })
                    .then(function () { window.location.reload(); });
            },
            error: function (xhr) {
                var j = xhr.responseJSON || {};
                var msg = (j.errors && Object.values(j.errors)[0][0]) || j.message || 'Something went wrong';
                Swal.fire('Error', msg, 'error');
            },
            complete: function () { $btn.prop('disabled', false); }
        });
    });
</script>