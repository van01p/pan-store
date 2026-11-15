<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $gameId = $request->integer('game');

        $products = Product::with('game')
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId))
            ->orderBy('game_id')
            ->orderBy('cost_price')
            ->get();

        $games = Game::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'games', 'gameId'));
    }

    public function create(Request $request): View
    {
        return view('admin.products.form', [
            'product' => new Product([
                'is_active' => true,
                'game_id' => $request->integer('game') ?: null,
            ]),
            'games' => Game::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $product = Product::create($data);

        return redirect()->route('admin.products.index', ['game' => $product->game_id])
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'games' => Game::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('admin.products.index', ['game' => $product->game_id])
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete(); // soft delete, riwayat pesanan tetap aman

        return redirect()->route('admin.products.index', ['game' => $product->game_id])
            ->with('success', 'Produk berhasil dihapus.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'game_id' => ['required', Rule::exists('games', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:100'],
            // Unik juga terhadap produk yang sudah dihapus, sama seperti aturan di database
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product?->id)],
            'cost_price' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'integer', 'min:0', 'gte:cost_price'],
        ], [
            'price.gte' => 'Harga jual tidak boleh lebih rendah dari harga modal.',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
