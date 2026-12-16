# ADR-0015: Baixar os livros de cada página com concorrência limitada

- **Status:** Aceito
- **Data:** 2026-12-16
- **Complementa:** ADR 0008 e ADR 0014

## Contexto

Com quatro workers (ADR 0014), a coleta completa levou 4min09s. Cada job ainda baixa os 20 livros da sua página um de cada vez, com a pausa de 200 ms antes de cada requisição, e quase todo o tempo é espera de rede: o trabalho é limitado por I/O, não pela linguagem. Ferramentas consolidadas de scraping, como o Scrapy e o Crawlee, resolvem isso com requisições concorrentes e um limite de concorrência configurável.

## Opções consideradas

1. **Mais réplicas do worker**: cada réplica é um processo PHP inteiro, e mais escritas simultâneas aumentam a chance de deadlock no MySQL.
2. **Requisições concorrentes dentro do job (`Http::pool`)**, com limite de concorrência.

## Decisão

Adotar a opção 3. O `HtmlFetcher` ganhou o método `fetchMany`, que baixa as URLs com `Http::pool` e no máximo `SCRAPER_CONCURRENCY` requisições em voo por worker (padrão 5). A falha de um livro não interrompe os outros: ela volta como `FetchException` no lugar do HTML, e o job continua contando em `books_failed` como antes. A pausa de 200 ms passa a valer antes de cada grupo de requisições, e as novas tentativas ganharam uma variação aleatória (jitter) na espera, para não saírem todas juntas.

Também passou a falhar sem novas tentativas o job cuja página tem HTML inesperado (`ParseException`), porque o resultado seria o mesmo em cada tentativa (ADR 0006).

## Consequências

- A coleta completa caiu de 4min09s para 38 s, com 1000 livros e nenhuma falha.
- O site recebe até 20 requisições ao mesmo tempo (4 workers × 5), cerca de 28 por segundo na medição. Para um site real, o valor deve ser reduzido em `SCRAPER_CONCURRENCY`, ou trocado por um limite de taxa global por domínio.
- O contrato do `HtmlFetcher` ficou um pouco maior, mas continua com um único assunto: baixar páginas.

## Referências

- [Laravel: Concurrent Requests](https://laravel.com/docs/13.x/http-client#concurrent-requests)
- [Scrapy: AutoThrottle](https://docs.scrapy.org/en/latest/topics/autothrottle.html)
- [AWS: Exponential backoff and jitter](https://aws.amazon.com/blogs/architecture/exponential-backoff-and-jitter/)
