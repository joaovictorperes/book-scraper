# ADR-0008: Baixar as páginas com pausa e novas tentativas

- **Status:** Aceito
- **Data:** 2026-12-16
- **Atualizada por:** ADR 0014 e ADR 0015 (workers em paralelo e livros baixados com concorrência limitada; a pausa passou a valer por grupo de requisições)

## Contexto

Uma coleta completa faz cerca de 1050 requisições ao site, entre as 50 páginas da listagem e os 1000 livros. Disparar tudo sem controle sobrecarrega o servidor de terceiros, e uma falha de rede pontual não deveria derrubar a coleta inteira.

## Opções consideradas

1. **Requisições sem controle**: a coleta mais rápida possível, mas desrespeitosa com o site e sujeita a bloqueio.
2. **Biblioteca de rate limit dedicada**: controle fino, mas é uma dependência a mais para um volume pequeno.
3. **Cliente HTTP do Laravel com pausa e `retry`**: pausa fixa entre requisições e novas tentativas com espera crescente, tudo configurável.

## Decisão

Baixar as páginas pelo cliente HTTP do Laravel, atrás da interface `HtmlFetcher`, com uma pausa de 200 ms antes de cada requisição, timeout de 15 segundos, um `User-Agent` próprio e até três tentativas com espera crescente. Só são repetidos os erros que podem passar, como falha de conexão e respostas 5xx, enquanto um 404 falha na hora. Os valores ficam em `config/scraper.php` e podem ser ajustados por variáveis de ambiente.

O erro de rede vira `FetchException`: num livro, ele é contado em `books_failed` e a coleta segue; numa página da listagem, o job é tentado de novo pela fila.

## Consequências

- Com um worker, a coleta completa leva cerca de 15 minutos; mais workers reduzem esse tempo sem diminuir a pausa, mantendo o cuidado com o site.
- Nos testes, a interface permite trocar o fetcher real por respostas simuladas com `Http::fake()`.

## Referências

- [Laravel: HTTP Client, retries](https://laravel.com/docs/13.x/http-client#retries)
- [Books to Scrape](https://books.toscrape.com/)
