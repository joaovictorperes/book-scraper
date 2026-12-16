# ADR-0011: Definir o formato da API com Resources e Form Requests

- **Status:** Aceito
- **Data:** 2026-12-16

## Contexto

A API expõe os livros com paginação e filtros e mostra o andamento das coletas. Quem a consome precisa de um formato estável, de erros previsíveis e de validação clara dos filtros.

## Opções consideradas

1. **Devolver os Models direto em JSON**: rápido, mas expõe a estrutura do banco e muda sempre que uma coluna muda.
2. **Montar arrays nos Controllers**: controle total, mas espalha o formato pelo código.
3. **API Resources e Form Requests do Laravel**: o formato da resposta e as regras de validação ficam cada um na sua classe.

## Decisão

Usar `BookResource` e `ScrapeRunResource` para o formato das respostas, e o `ListBooksRequest` para validar os filtros de `GET /books`: `title`, `category` (slug), `min_price`, `max_price`, `min_rating`, `in_stock`, `sort` (com `-` para ordem decrescente) e `per_page`, de 1 a 100. Cada filtro é aplicado por um query scope do Model `Book`.

As rotas ficam sem o prefixo `/api`, os preços saem como string com duas casas, as datas em UTC no formato ISO 8601, e todos os erros voltam em JSON: 404 para recurso inexistente, 409 para coleta em andamento e 422 para filtro inválido.

## Consequências

- A listagem segue o formato de paginação do Laravel, com `data`, `links` e `meta`.
- Um filtro novo exige uma regra no Form Request e um scope novo, sem mexer nos existentes.
- O formato da resposta pode mudar sem alterar o banco, e o banco sem alterar a resposta.

## Referências

- [Laravel: Eloquent API Resources](https://laravel.com/docs/13.x/eloquent-resources)
- [Laravel: Form Request Validation](https://laravel.com/docs/13.x/validation#form-request-validation)
