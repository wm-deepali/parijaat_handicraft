@include('admin.top-header')

<div class="main-section">
    @include('admin.header')
    @include('admin.home._styles')

    <div class="app-content content container-fluid">
        <div class="list-page">

            <div class="list-page-header">
                <div>
                    <h1>Quantity Deals</h1>
                    <div class="crumb">
                        <a href="{{ route('admin.dashboard') }}">Dashboard</a><span>›</span> Quantity Deals
                    </div>
                </div>
                <a href="{{ route('admin.quantity-deals.create') }}" class="btn-primary-dash">
                    <i class="fa fa-plus"></i> Add Deal
                </a>
            </div>

            @if(session('success'))
                <div class="flash-ok">{{ session('success') }}</div>
            @endif

            <div class="list-card">
                <form method="GET"
                    style="display:flex;align-items:center;gap:10px;padding:16px 20px;border-bottom:1px solid var(--border)">
                    <div style="width:100%;max-width:620px">
                        <select name="product_id" class="product-search" onchange="this.form.submit()">
                            <option value=""></option>
                            @foreach($products as $p)
                                @include('admin.quantity-deals._product-option', ['selected' => request('product_id')])
                            @endforeach
                        </select>
                    </div>
                    @if(request('product_id'))
                        <a href="{{ route('admin.quantity-deals.index') }}" class="btn-cancel">Reset</a>
                    @endif
                </form>
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Standard Price</th>
                                <th>Deal Price</th>
                                <th>Max Qty</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($deals as $d)
                                <tr id="row{{ $d->id }}">
                                    <td>
                                        <div style="display:flex;align-items:center;gap:12px">
                                            @if($d->product)
                                                <img src="{{ $d->product->display_image }}" class="row-thumb" style="width:60px"
                                                    alt="">
                                            @endif
                                            <div class="row-title">{{ $d->product?->name ?? 'Deleted product' }}</div>
                                        </div>
                                    </td>
                                    <td>{{ $d->product?->price ?? '—' }}</td>
                                    <td>{{ number_format($d->deal_price, 2) }}</td>
                                    <td>{{ $d->max_qty }}</td>
                                    <td>
                                        <span class="pill {{ $d->status ? 'pill-active' : 'pill-inactive' }}">
                                            {{ $d->status ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px">
                                            <a href="{{ route('admin.quantity-deals.edit', $d->id) }}"
                                                class="action-btn edit" title="Edit">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                            <button class="action-btn danger" title="Delete"
                                                onclick="deleteDeal({{ $d->id }})">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <h6>No Quantity Deals Yet</h6>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($deals->hasPages())
                    <div style="padding:14px 20px;border-top:1px solid var(--border)">
                        {{ $deals->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@include('admin.footer')
@include('admin.quantity-deals._product-search')

<script>
    function deleteDeal(id) {
        Swal.fire({
            title: 'Delete Deal?',
            text: 'Its usage record will be lost. To pause a deal, make it inactive instead.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, Delete'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: "{{ url('admin/quantity-deals') }}/" + id,
                type: "DELETE",
                data: { _token: "{{ csrf_token() }}" },
                success: function (res) {
                    Swal.fire('Deleted!', res.message, 'success');
                    $("#row" + id).fadeOut(400, function () { $(this).remove(); });
                },
                error: function () { Swal.fire('Error!', 'Something went wrong.', 'error'); }
            });
        });
    }
</script>