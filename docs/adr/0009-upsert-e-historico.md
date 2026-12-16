# ADR-0009: Gravar livros por upsert e registrar o histórico de preços

- **Status:** Aceito
- **Data:** 2026-12-16

## Contexto

A coleta pode rodar várias vezes, e cada execução precisa atualizar os livros que já existem sem duplicá-los. Além disso, o desafio pede que uma mudança de preço seja refletida, e guardar o preço anterior permite acompanhar a variação ao longo do tempo.

## Opções consideradas

1. **Apagar e recriar tudo a cada coleta**: simples, mas perde o histórico e troca os ids dos livros.
2. **`upsert()` em lote do Eloquent**: rápido, mas não diz quais livros foram criados, atualizados ou mantidos, nem permite registrar o preço anterior.
3. **Coluna `previous_price` em `books`**: mais simples e suficiente para o requisito, mas guarda só a última mudança, sem data nem coleta.
4. **Um livro por vez, buscando pelo UPC dentro de uma transação, com o histórico numa tabela própria**: um pouco mais lento, mas sabe exatamente o que mudou e guarda todas as variações de preço.

## Decisão

Gravar cada livro no `BookUpsertService`, dentro de uma transação. Ele busca o livro pelo UPC com `lockForUpdate`, preenche os dados novos e classifica o resultado como criado, atualizado ou inalterado. Quando o preço muda, ou quando o livro é novo, uma linha é gravada em `book_price_histories` com o preço novo, o anterior e a coleta que o observou. A categoria é criada na primeira vez que aparece, identificada pelo slug.

## Consequências

- Rodar a coleta de novo mantém 1000 livros e só gera histórico para os preços que mudaram.
- Os contadores `books_created`, `books_updated` e `books_unchanged` da coleta vêm direto do resultado do upsert.
- A transação garante que o livro e o seu histórico sejam gravados juntos ou não sejam gravados.

## Referências

- [Laravel: Database transactions](https://laravel.com/docs/13.x/database#database-transactions)
- [Laravel: Pessimistic locking](https://laravel.com/docs/13.x/queries#pessimistic-locking)
