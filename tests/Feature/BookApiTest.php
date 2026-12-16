<?php

use App\Models\Book;
use App\Models\BookPriceHistory;
use App\Models\Category;

it('lista os livros paginados', function () {
    Book::factory()->count(25)->create();

    $this->getJson('/books?per_page=10')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 25)
        ->assertJsonStructure(['data' => [['id', 'upc', 'title', 'price', 'currency', 'rating', 'category']], 'links', 'meta']);
});

it('filtra por faixa de preço, nota, categoria e título', function () {
    $travel = Category::factory()->create(['name' => 'Travel', 'slug' => 'travel']);
    Book::factory()->for($travel)->create(['title' => 'Viagem Barata', 'price' => '10.00', 'rating' => 5]);
    Book::factory()->for($travel)->create(['title' => 'Viagem Cara', 'price' => '55.00', 'rating' => 5]);
    Book::factory()->create(['title' => 'Outro Assunto', 'price' => '12.00', 'rating' => 1]);

    $this->getJson('/books?min_price=5&max_price=20')->assertJsonCount(2, 'data');
    $this->getJson('/books?min_rating=4')->assertJsonCount(2, 'data');
    $this->getJson('/books?category=travel&max_price=20')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Viagem Barata');
    $this->getJson('/books?title=cara')->assertJsonCount(1, 'data');
});

it('ordena por preço decrescente', function () {
    Book::factory()->create(['price' => '10.00']);
    Book::factory()->create(['price' => '30.00']);

    $this->getJson('/books?sort=-price')->assertJsonPath('data.0.price', '30.00');
});

it('valida os filtros com 422', function () {
    $this->getJson('/books?min_rating=9&sort=senha')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['min_rating', 'sort']);
});

it('mostra o detalhe do livro com o histórico de preços', function () {
    $book = Book::factory()->create(['price' => '20.00']);
    BookPriceHistory::factory()->for($book)->create(['price' => '25.00', 'recorded_at' => now()->subDay()]);
    BookPriceHistory::factory()->for($book)->create(['price' => '20.00', 'previous_price' => '25.00']);

    $this->getJson("/books/{$book->id}")
        ->assertOk()
        ->assertJsonPath('data.price', '20.00')
        ->assertJsonCount(2, 'data.price_history')
        ->assertJsonPath('data.price_history.0.previous_price', '25.00');
});

it('lista o histórico de preços do livro, do mais recente para o mais antigo', function () {
    $book = Book::factory()->create(['price' => '20.00']);
    BookPriceHistory::factory()->for($book)->create(['price' => '25.00', 'recorded_at' => now()->subDay()]);
    BookPriceHistory::factory()->for($book)->create(['price' => '20.00', 'previous_price' => '25.00', 'recorded_at' => now()]);
    BookPriceHistory::factory()->create();

    $this->getJson("/books/{$book->id}/price-history")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.price', '20.00')
        ->assertJsonPath('data.0.previous_price', '25.00')
        ->assertJsonPath('data.1.price', '25.00')
        ->assertJsonStructure(['data' => [['price', 'previous_price', 'scrape_run_id', 'recorded_at']], 'links', 'meta']);
});

it('devolve 404 no histórico de um livro inexistente', function () {
    $this->getJson('/books/999/price-history')->assertNotFound();
});

it('devolve 404 em JSON para livro inexistente', function () {
    $this->getJson('/books/999')->assertNotFound()->assertJsonStructure(['message']);
});
