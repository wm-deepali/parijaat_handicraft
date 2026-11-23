@include('admin.top-header')

<div class="main-section">

    @include('admin.header')

    <div class="app-content content container-fluid">
        <div class="content-wrapper pb-4">
            <div class="list-page">

                <div class="list-page-header mb-4">
                    <div>
                        <h1>Partnership Application</h1>
                        <div class="crumb">
                            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                            <span>›</span>
                            <a href="{{ route('admin.partner-applications.index') }}">Partnership Applications</a>
                            <span>›</span>
                            View Application
                        </div>
                    </div>

                    <a href="{{ route('admin.partner-applications.index') }}" class="btn-secondary-dash">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>

                <div class="list-card">
                    <div class="p-4">

                        <div class="row mb-4">
                            <div class="col-md-3"><strong>Name</strong></div>
                            <div class="col-md-9">{{ $application->name }}</div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-3"><strong>Email</strong></div>
                            <div class="col-md-9"><a href="mailto:{{ $application->email }}">{{ $application->email }}</a></div>
                        </div>

                        @if ($application->phone)
                            <div class="row mb-4">
                                <div class="col-md-3"><strong>Phone</strong></div>
                                <div class="col-md-9">
                                    <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $application->phone) }}">{{ $application->phone }}</a>
                                </div>
                            </div>
                        @endif

                        @php
                            $p = trim((string) $application->profile);
                            $profileUrl = preg_match('#^https?://#i', $p) ? $p : (preg_match('#^www\.#i', $p) ? 'https://' . $p : null);
                        @endphp
                        <div class="row mb-4">
                            <div class="col-md-3"><strong>Website / Profile</strong></div>
                            <div class="col-md-9">
                                @if ($profileUrl)
                                    <a href="{{ $profileUrl }}" target="_blank" rel="noopener noreferrer">{{ $p }}</a>
                                @else
                                    {{ $p }}
                                @endif
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-3"><strong>Why partner with us</strong></div>
                            <div class="col-md-9">
                                <div class="border rounded p-3 bg-light">{!! nl2br(e($application->reason)) !!}</div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-3"><strong>Submitted On</strong></div>
                            <div class="col-md-9">
                                {{ $application->created_at->format('d M Y') }}
                                <div class="text-muted small">{{ $application->created_at->format('h:i A') }}</div>
                            </div>
                        </div>

                        @if ($application->ip_address)
                            <div class="row mb-4">
                                <div class="col-md-3"><strong>IP Address</strong></div>
                                <div class="col-md-9 text-muted">{{ $application->ip_address }}</div>
                            </div>
                        @endif

                        @php
                            $wa = preg_replace('/\D/', '', (string) $application->phone);
                            if (strlen($wa) === 10) {
                                $wa = '91' . $wa;
                            }
                        @endphp
                        <div class="row">
                            <div class="col-md-3"></div>
                            <div class="col-md-9" style="display:flex;gap:8px;flex-wrap:wrap">
                                <a href="mailto:{{ $application->email }}?subject={{ rawurlencode('Re: your partnership application') }}" class="btn-secondary-dash">
                                    <i class="fa fa-envelope"></i> Reply by Email
                                </a>
                                @if (strlen($wa) >= 10)
                                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn-secondary-dash">
                                        <i class="fa-brands fa-whatsapp"></i> WhatsApp
                                    </a>
                                @endif
                            </div>
                        </div>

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
    .btn-secondary-dash { display: inline-flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #e3e5e8; padding: 8px 16px; border-radius: 8px; color: #202223 !important; text-decoration: none; }
    .list-card { background: #fff; border: 1px solid #e3e5e8; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
</style>
@include('admin.footer')