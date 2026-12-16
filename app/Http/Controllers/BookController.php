<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListBooksRequest;
use App\Http\Resources\BookPriceHistoryResource;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookController extends Controller
{
    /** GET /books: lista paginada com filtros opcionais. */
    public function index(ListBooksRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $books = Book::query()
            ->with('category')
            ->when($filters['title'] ?? null, fn (Builder $query, string $title) => $query->titleContains($title))
            ->when($filters['category'] ?? null, fn (Builder $query, string $slug) => $query->inCategory($slug))
            ->when($filters['min_price'] ?? null, fn (Builder $query, string $price) => $query->minPrice($price))
            ->when($filters['max_price'] ?? null, fn (Builder $query, string $price) => $query->maxPrice($price))
            ->when($filters['min_rating'] ?? null, fn (Builder $query, string $rating) => $query->minRating((int) $rating))
            ->when($request->boolean('in_stock'), fn (Builder $query) => $query->inStock())
            ->orderBy($request->sortColumn(), $request->sortDirection())
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return BookResource::collection($books);
    }

    /** GET /books/{book}: detalhe com o histórico de preços. */
    public function show(Book $book): BookResource
    {
        return BookResource::make($book->load(['category', 'priceHistories']));
    }

    /** GET /books/{book}/price-history: variações de preço do livro, da mais recente para a mais antiga. */
    public function priceHistory(Book $book): AnonymousResourceCollection
    {
        return BookPriceHistoryResource::collection($book->priceHistories()->paginate(20));
    }
}
