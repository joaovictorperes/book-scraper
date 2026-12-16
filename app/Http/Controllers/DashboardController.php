<?php

namespace App\Http\Controllers;

use App\Http\Resources\ScrapeRunResource;
use App\Models\Book;
use App\Models\Category;
use App\Models\ScrapeRun;
use Illuminate\Contracts\View\View;

/**
 * Painel web que consome a própria API. Aqui só entram os números do topo e a
 * lista de categorias; livros, coleta e histórico vêm da API pelo navegador.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $recentRuns = ScrapeRun::query()->latest()->limit(6)->get();

        return view('dashboard', [
            'stats' => [
                'books' => Book::count(),
                'categories' => Category::count(),
                'average_price' => number_format((float) Book::avg('price'), 2, '.', ''),
                'in_stock' => Book::query()->inStock()->count(),
            ],
            'categories' => Category::query()->orderBy('name')->get(['name', 'slug']),
            'recentRuns' => ScrapeRunResource::collection($recentRuns)->resolve(),
        ]);
    }
}
