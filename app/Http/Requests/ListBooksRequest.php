<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListBooksRequest extends FormRequest
{
    private const SORTABLE = ['title', 'price', 'rating', 'stock_quantity', 'created_at'];

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'max:120'],
            'min_price' => ['sometimes', 'decimal:0,2', 'min:0'],
            'max_price' => ['sometimes', 'decimal:0,2', 'min:0'],
            'min_rating' => ['sometimes', 'integer', 'between:1,5'],
            'in_stock' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'string', 'in:'.implode(',', $this->sortOptions())],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    /** "price" ordena crescente; "-price", decrescente. */
    public function sortColumn(): string
    {
        return ltrim($this->validated('sort', 'title'), '-');
    }

    public function sortDirection(): string
    {
        return str_starts_with($this->validated('sort', 'title'), '-') ? 'desc' : 'asc';
    }

    /** @return list<string> */
    private function sortOptions(): array
    {
        return [...self::SORTABLE, ...array_map(fn (string $column) => "-{$column}", self::SORTABLE)];
    }
}
