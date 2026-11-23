@include('admin.top-header')

<div class="main-section">
    @include('admin.header')
    @include('admin.partials.dash-styles')

    @php
        $isCert = $page === 'certifications';
        $pageTitle = $isCert ? 'Certifications Page' : 'About Page';
    @endphp

    <div class="app-content content container-fluid">
        <div class="list-page">

            <div class="list-page-header">
                <div>
                    <h1>{{ $pageTitle }}</h1>
                    <div class="crumb">
                        <a href="{{ route('admin.dashboard') }}">Dashboard</a><span>›</span>{{ $pageTitle }}
                    </div>
                </div>
                <div style="display:flex;gap:8px">
                    <a href="{{ route('admin.about.index', ['page' => $isCert ? 'about' : 'certifications']) }}"
                        class="btn-secondary-dash">
                        <i class="fa fa-exchange"></i> {{ $isCert ? 'About Page' : 'Certifications Page' }}
                    </a>
                    <a href="{{ route($isCert ? 'certifications' : 'about') }}" target="_blank"
                        class="btn-secondary-dash">
                        <i class="fa fa-external-link"></i> View Page
                    </a>
                </div>
            </div>

            <div class="list-card">
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width:50px">#</th>
                                <th>Section</th>
                                <th style="width:120px">Status</th>
                                <th style="width:220px">Items</th>
                                <th style="width:320px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($definitions as $key => $def)
                                @php $row = $sections[$key] ?? null; @endphp
                                <tr>
                                    <td class="muted">{{ $loop->iteration }}</td>
                                    <td><b>{{ $def['label'] }}</b></td>
                                    <td>
                                        @if (!$row)
                                            <span class="pill pill-warn">Not set up</span>
                                        @elseif ($row->status)
                                            <span class="pill pill-on">Visible</span>
                                        @else
                                            <span class="pill pill-off">Hidden</span>
                                        @endif
                                    </td>
                                    <td>
                                        @isset($def['items'])
                                            {{ $def['items']['label'] }}
                                            <span class="muted">({{ $counts[$key] ?? 0 }})</span>
                                        @elseif (isset($def['link']))
                                            <span class="muted">Managed separately</span>
                                        @else
                                            <span class="muted">-</span>
                                        @endisset
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                                            <a href="{{ route('admin.about.edit', $key) }}" class="btn-secondary-dash">
                                                <i class="fa fa-pencil"></i> Edit content
                                            </a>
                                            @isset($def['items'])
                                                <a href="{{ route('admin.about.items', $key) }}" class="btn-secondary-dash">
                                                    <i class="fa fa-list"></i> Manage items
                                                </a>
                                            @endisset
                                            @isset($def['link'])
                                                <a href="{{ route($def['link']['route']) }}" class="btn-secondary-dash">
                                                    <i class="fa fa-certificate"></i> {{ $def['link']['label'] }}
                                                </a>
                                            @endisset
                                        </div>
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

@include('admin.footer')