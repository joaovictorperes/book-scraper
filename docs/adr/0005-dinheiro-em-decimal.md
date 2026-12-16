# ADR-0005: Guardar preços em DECIMAL(10,2)

- **Status:** Aceito
- **Data:** 2026-12-15

## Contexto

O site exibe preços como texto, por exemplo "£51.77", e o projeto precisa guardá-los, filtrá-los por faixa e detectar quando mudam, sem nenhum erro de arredondamento.

## Opções consideradas

1. **FLOAT**: tem erro de arredondamento binário (0.1 + 0.2 ≠ 0.3), o que é inaceitável para dinheiro.
2. **Inteiro em centavos**: exato, mas exige converter o valor na entrada e na saída.
3. **DECIMAL(10,2)**: exato, legível no banco e comparável diretamente nos filtros.

## Decisão

Guardar os preços em `DECIMAL(10,2)`, com uma coluna `currency` (GBP). No Model, o cast `decimal:2` mantém o valor como string no PHP, sem passar por float, e o parser aceita também "Â£", um erro de codificação comum nesse tipo de página.

## Consequências

- Os filtros `min_price` e `max_price` comparam diretamente com a coluna.
- A detecção de mudança de preço compara strings, sem risco de arredondamento.
- Se for preciso fazer contas com preços, elas usam `bcmath`.

## Referências

- [Laravel: Eloquent, casts](https://laravel.com/docs/13.x/eloquent-mutators#attribute-casting)
- [MySQL: tipos DECIMAL](https://dev.mysql.com/doc/refman/8.4/en/fixed-point-types.html)
- [Martin Fowler, Money](https://martinfowler.com/eaaCatalog/money.html)
