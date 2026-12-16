# ADR-0004: Usar o UPC como chave natural do livro

- **Status:** Aceito
- **Data:** 2026-12-15

## Contexto

A coleta roda várias vezes e precisa reconhecer um livro já salvo para atualizá-lo em vez de criar uma duplicata. O site não expõe um id próprio, mas a página de detalhe de cada livro mostra o UPC, um código único do produto.

## Opções consideradas

1. **URL da página**: única hoje, mas muda se o título ou o slug do site mudar.
2. **Título**: há títulos repetidos no catálogo.
3. **UPC**: vem do próprio dado e não depende do formato da URL.

## Decisão

Usar o UPC como chave natural do livro, com índice único em `books.upc` e também em `source_url`, como segunda proteção contra duplicidade. O `id` auto-incremento continua sendo a chave primária e é o identificador usado em `GET /books/{id}`.

## Consequências

- O upsert busca o livro pelo UPC antes de decidir entre criar e atualizar.
- O índice único impede duplicatas mesmo que duas execuções tentem gravar o mesmo livro ao mesmo tempo.
- Como o UPC só aparece na página de detalhe, cada livro exige uma requisição a ela.

## Referências

- [Laravel: Migrations, índices](https://laravel.com/docs/13.x/migrations#creating-indexes)
- [Books to Scrape: exemplo de página de detalhe](https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html)
