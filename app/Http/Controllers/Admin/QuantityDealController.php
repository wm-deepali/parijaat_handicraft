<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\QuantityDeal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuantityDealController extends Controller
{
    public function index(Request $request)
    {
        $deals = QuantityDeal::with(['product' => fn($q) => $q->withTrashed()->with('images')])
            ->when($request->filled('product_id'), fn($q) => $q->where('product_id', $request->product_id))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $products = Product::withTrashed()
            ->with('variants:id,product_id,sku')
            ->whereIn('id', QuantityDeal::select('product_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'price']);

        return view('admin.quantity-deals.index', compact('deals', 'products'));
    }

    public function create()
    {
        return $this->form(new QuantityDeal(['status' => 1]));
    }

    public function store(Request $request)
    {
        QuantityDeal::create($this->validated($request));

        return redirect()->route('admin.quantity-deals.index')->with('success', 'Deal added successfully.');
    }

    public function edit(QuantityDeal $quantity_deal)
    {
        return $this->form($quantity_deal);
    }

    public function update(Request $request, QuantityDeal $quantity_deal)
    {
        $quantity_deal->update($this->validated($request, $quantity_deal));

        return redirect()->route('admin.quantity-deals.index')->with('success', 'Deal updated successfully.');
    }

    public function destroy(QuantityDeal $quantity_deal)
    {
        $quantity_deal->delete();

        return response()->json(['message' => 'Deal deleted successfully.']);
    }

    private function form(QuantityDeal $deal)
    {
        $products = Product::with('variants:id,product_id,sku')
            ->where('price_type', '!=', 'range')
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'price']);

        return view('admin.quantity-deals.form', compact('deal', 'products'));
    }

    private function validated(Request $request, ?QuantityDeal $deal = null): array
    {
        $product = Product::find($request->product_id);

        $data = $request->validate([
            'product_id' => [
                'required',
                'exists:products,id',
                Rule::unique('quantity_deals')->ignore($deal?->id),
                function ($attr, $value, $fail) use ($product) {
                    if ($product?->price_type === 'range') {
                        $fail('This product already uses quantity range pricing.');
                    }
                },
            ],
            'deal_price' => [
                'required',
                'numeric',
                'gt:0',
                function ($attr, $value, $fail) use ($product) {
                    if ($product && $value >= $product->price) {
                        $fail('Deal price must be lower than the standard price (' . $product->price . ').');
                    }
                },
            ],
            'max_qty' => 'required|integer|min:1',
        ], [
            'product_id.unique' => 'This product already has a quantity deal.',
        ]);

        $data['status'] = $request->boolean('status');

        return $data;
    }
}