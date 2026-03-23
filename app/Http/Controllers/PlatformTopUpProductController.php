<?php

namespace App\Http\Controllers;

use App\Models\TopUpProduct;
use Illuminate\Http\Request;

class PlatformTopUpProductController extends Controller
{
    public function index()
    {
        $products = TopUpProduct::query()->orderBy('display_order')->orderBy('id')->get();

        return view('platform.top-up-products.index', compact('products'));
    }

    public function create()
    {
        return view('platform.top-up-products.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validatedPayload($request);

        TopUpProduct::create($validated);

        return redirect()->route('platform.top-up-products.index')->with('success', __('Top-up product created successfully.'));
    }

    public function edit(TopUpProduct $topUpProduct)
    {
        return view('platform.top-up-products.edit', compact('topUpProduct'));
    }

    public function update(Request $request, TopUpProduct $topUpProduct)
    {
        $validated = $this->validatedPayload($request);

        $topUpProduct->update($validated);

        return redirect()->route('platform.top-up-products.index')->with('success', __('Top-up product updated successfully.'));
    }

    public function destroy(TopUpProduct $topUpProduct)
    {
        $topUpProduct->delete();

        return redirect()->route('platform.top-up-products.index')->with('success', __('Top-up product deleted successfully.'));
    }

    private function validatedPayload(Request $request): array
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:seat,storage',
            'seat_quantity' => 'nullable|integer|min:0',
            'storage_gb' => 'nullable|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|max:10',
            'stripe_price_id' => 'nullable|string|max:255',
            'stripe_product_id' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer|min:0',
        ]);

        $type = (string) $request->type;

        if ($type === 'seat') {
            $request->validate([
                'seat_quantity' => 'required|integer|min:1',
            ]);
        }

        if ($type === 'storage') {
            $request->validate([
                'storage_gb' => 'required|numeric|min:0.1',
            ]);
        }

        return [
            'name' => $request->name,
            'type' => $type,
            'seat_quantity' => $type === 'seat' ? (int) $request->seat_quantity : 0,
            'storage_bytes' => $type === 'storage' ? (int) round(((float) $request->storage_gb) * 1024 * 1024 * 1024) : 0,
            'price' => $request->price,
            'currency' => strtoupper((string) $request->currency),
            'stripe_price_id' => $request->stripe_price_id,
            'stripe_product_id' => $request->stripe_product_id,
            'display_order' => (int) $request->display_order,
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
