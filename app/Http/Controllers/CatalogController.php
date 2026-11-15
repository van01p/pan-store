<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        $games = Game::where('is_active', true)->orderBy('name')->get();

        return view('catalog.index', compact('games'));
    }

    public function show(Game $game): View
    {
        abort_unless($game->is_active, 404);

        $products = $game->products()
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        return view('catalog.show', compact('game', 'products'));
    }
}
