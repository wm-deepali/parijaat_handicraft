@include('admin.top-header')

<div class="main-section">
    @include('admin.header')

    <div class="app-content content container-fluid">
        <div class="content-wrapper pb-4">
            <div class="list-page">

                <div class="list-page-header mb-4">
                    <div>
                        <h1>Edit Banner: {{ $banner->label }}</h1>
                        <div class="crumb">
                            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                            <span>›</span>
                            <a href="{{ route('admin.page-banners.index') }}">Page Banners</a>
                            <span>›</span>
                            Edit
                        </div>
                    </div>

                    <a href="{{ route('admin.page-banners.index') }}" class="btn-secondary-dash">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>

                <div class="list-card">
                    <form action="{{ route('admin.page-banners.update', $banner->id) }}" method="POST"
                        enctype="multipart/form-data" class="p-4">
                        @csrf
                        @method('PUT')

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $e)
                                        <li>{{ $e }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @unless ($banner->image_only)
                            <div class="form-group mb-4">
                                <label><strong>Heading</strong></label>
                                <input type="text" name="title" class="form-control" maxlength="150"
                                    value="{{ old('title', $banner->title) }}">
                            </div>

                            <div class="form-group mb-4">
                                <label><strong>Sub Heading</strong></label>
                                <input type="text" name="subtitle" class="form-control" maxlength="255"
                                    value="{{ old('subtitle', $banner->subtitle) }}">
                                <small class="text-muted">Leave empty to hide the sub heading on the page.</small>
                            </div>
                        @endunless

                        <div class="form-group mb-4">
                            <label><strong>Banner Image</strong></label>

                            @if ($banner->image_url)
                                <div class="mb-2">
                                    <img src="{{ $banner->image_url }}" alt="" style="max-width:320px;border-radius:8px;border:1px solid #e3e5e8">
                                </div>
                                <label class="d-block mb-2">
                                    <input type="checkbox" name="remove_image" value="1"> Remove current image
                                </label>
                            @endif

                            <input type="file" name="image" class="form-control-file" accept=".jpg,.jpeg,.png,.webp">
                            <small class="text-muted">JPG, PNG or WEBP, max 4 MB. Recommended 1920 × 500.</small>
                        </div>

                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </form>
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
    .list-card { background: #fff; border: 1px solid #e3e5e8; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, .08); }
</style>

@include('admin.footer')