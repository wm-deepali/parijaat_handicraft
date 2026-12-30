@include('admin.top-header')

<div class="main-section">
    @include('admin.header')
    @include('admin.home._styles')

    @php $isEdit = $deal->exists; @endphp

    <div class="app-content content container-fluid">
        <div class="form-page">

            <h1>{{ $isEdit ? 'Edit' : 'Add' }} Quantity Deal</h1>
            <div class="crumb">
                <a href="{{ route('admin.dashboard') }}">Dashboard</a><span>›</span>
                <a href="{{ route('admin.quantity-deals.index') }}">Quantity Deals</a><span>›</span>
                {{ $isEdit ? 'Edit' : 'Add' }}
            </div>

            <form
                action="{{ $isEdit ? route('admin.quantity-deals.update', $deal->id) : route('admin.quantity-deals.store') }}"
                method="POST">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <div class="form-card">
                    <div class="f-row">

                        <div class="f-group full">
                            <label>Product *</label>
                            <select name="product_id" class="f-control product-search" required>
                                <option value="">Select product</option>
                                @foreach($products as $p)
                                    @include('admin.quantity-deals._product-option', ['selected' => old('product_id', $deal->product_id)])
                                @endforeach
                            </select>
                            @error('product_id')
                            <div class="f-error">{{ $message }}</div>@enderror
                        </div>

                        <div class="f-group">
                            <label>Deal Price per Unit *</label>
                            <input type="number" step="0.01" min="0.01" name="deal_price" class="f-control" required
                                value="{{ old('deal_price', $deal->deal_price) }}">
                            @error('deal_price')
                            <div class="f-error">{{ $message }}</div>@enderror
                        </div>

                        <div class="f-group">
                            <label>Maximum Quantity *</label>
                            <input type="number" min="1" step="1" name="max_qty" class="f-control" required
                                value="{{ old('max_qty', $deal->max_qty) }}">
                            @error('max_qty')
                            <div class="f-error">{{ $message }}</div>@enderror
                        </div>

                        <div class="f-group full">
                            <label class="f-switch">
                                <input type="checkbox" name="status" value="1" {{ old('status', $deal->status) ? 'checked' : '' }}>
                                Active
                            </label>
                        </div>

                    </div>
                </div>

                <button type="submit" class="btn-primary-dash"><i class="fa fa-save"></i>
                    {{ $isEdit ? 'Update Deal' : 'Save Deal' }}</button>
                <a href="{{ route('admin.quantity-deals.index') }}" class="btn-cancel">Cancel</a>
            </form>
        </div>
    </div>
</div>

@include('admin.footer')
@include('admin.quantity-deals._product-search')