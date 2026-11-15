<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(): View
    {
        $games = Game::withCount('products')->orderBy('name')->get();

        return view('admin.games.index', compact('games'));
    }

    public function create(): View
    {
        return view('admin.games.form', [
            'game' => new Game(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('games', 'public');
        }

        Game::create($data);

        return redirect()->route('admin.games.index')
            ->with('success', 'Game berhasil ditambahkan.');
    }

    public function edit(Game $game): View
    {
        return view('admin.games.form', compact('game'));
    }

    public function update(Request $request, Game $game): RedirectResponse
    {
        $data = $this->validated($request, $game);

        if ($request->hasFile('image')) {
            if ($game->image) {
                Storage::disk('public')->delete($game->image);
            }
            $data['image'] = $request->file('image')->store('games', 'public');
        }

        $game->update($data);

        return redirect()->route('admin.games.index')
            ->with('success', 'Game berhasil diperbarui.');
    }

    public function destroy(Game $game): RedirectResponse
    {
        // Soft delete: game dan produknya disembunyikan, riwayat pesanan tetap aman
        DB::transaction(function () use ($game) {
            $game->products()->delete();
            $game->delete();
        });

        return redirect()->route('admin.games.index')
            ->with('success', 'Game dan produknya berhasil dihapus.');
    }

    private function validated(Request $request, ?Game $game = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('games', 'name')->whereNull('deleted_at')->ignore($game?->id),
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['image']); // file diproses terpisah

        $data['requires_server_id'] = $request->boolean('requires_server_id');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'game';
        $slug = $base;
        $i = 2;

        // withTrashed: slug game yang sudah dihapus tetap tidak boleh dipakai lagi (unique di database)
        while (Game::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
