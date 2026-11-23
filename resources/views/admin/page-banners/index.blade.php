@include('admin.top-header')

<div class="main-section">
    @include('admin.header')

    <div class="app-content content container-fluid">
        <div class="content-wrapper pb-4">
            <div class="list-page">

                <div class="list-page-header mb-4">
                    <div>
                        <h1>Page Banners</h1>
                        <div class="crumb">
                            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                            <span>›</span>
                            Page Banners
                        </div>
                    </div>
                </div>

                <div class="list-card">
                    <div style="overflow-x:auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width:140px">Image</th>
                                    <th style="min-width:160px">Page</th>
                                    <th style="min-width:200px">Heading</th>
                                    <th style="min-width:240px">Sub Heading</th>
                                    <th style="width:90px">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($banners as $b)
                                    <tr>
                                        <td>
                                            @if ($b->image_url)
                                                <img src="{{ $b->image_url }}" alt="" class="thumb">
                                            @else
                                                <span class="muted">No image</span>
                                            @endif
                                        </td>
                                        <td><strong>{{ $b->label }}</strong></td>
                                        <td>{!! $b->image_only ? '<span class="muted">Image only</span>' : e($b->title ?: '—') !!}</td>
                                        <td>{!! $b->image_only ? '<span class="muted">Image only</span>' : e($b->subtitle ?: '—') !!}</td>
                                        <td>
                                            <a href="{{ route('admin.page-banners.edit', $b->id) }}" class="btn-secondary-dash">
                                                <i class="fa fa-pencil"></i> Edit
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
    .list-page-header { display: flex; justify-content: space-between; align-items: flex-start; }
    .list-page-header h1 { font-size: 20px; font-weight: 650; margin: 0; color: #202223; }
    .crumb { font-size: 12px; color: #8c9196; margin-top: 3px; }
    .crumb a { color: #303d89; text-decoration: none; }
    .crumb span { margin: 0 5px; }
    .btn-secondary-dash { display: inline-flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #e3e5e8; padding: 7px 14px; border-radius: 8px; color: #202223 !important; text-decoration: none; font-size: 13px; }
    .list-card { background: #fff; border: 1px solid #e3e5e8; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, .08); overflow: hidden; }
    .data-table { width: 100%; border-collapse: collapse; }
    .data-table thead tr { background: #fafafa; border-bottom: 1px solid #e3e5e8; }
    .data-table thead th { padding: 10px 16px; font-size: 11px; font-weight: 650; text-transform: uppercase; letter-spacing: .05em; color: #6d7175; text-align: left; }
    .data-table tbody tr { border-bottom: 1px solid #e3e5e8; }
    .data-table tbody tr:last-child { border-bottom: none; }
    .data-table td { padding: 12px 16px; font-size: 13px; color: #202223; vertical-align: middle; }
    .thumb { width: 110px; height: 56px; object-fit: cover; border-radius: 6px; border: 1px solid #e3e5e8; }
    .muted { color: #8c9196; font-size: 12.5px; }
</style>

@include('admin.footer')