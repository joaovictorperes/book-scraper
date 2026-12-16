# ADR-0010: Executar a coleta em fila, em lote, com uma coleta por vez

- **Status:** Aceito
- **Data:** 2026-12-16

## Contexto

A coleta leva minutos, então não pode rodar dentro da requisição HTTP, que precisa responder rápido. Também é preciso acompanhar o progresso e impedir que duas coletas rodem ao mesmo tempo, gravando os mesmos livros em paralelo.

## Opções consideradas

1. **Rodar na própria requisição**: simples, mas a requisição ficaria presa por minutos e cairia por timeout.
2. **Um único job para a coleta inteira**: fácil de acompanhar, mas uma falha no meio perde todo o trabalho e não permite paralelizar.
3. **Fila com um lote de jobs, um por página**: cada página é independente, pode ser tentada de novo sozinha e permite vários workers.

## Decisão

O `POST /scrape` cria um registro em `scrape_runs` com status `pending` e responde 202 com o id. O `StartScrapeJob` lê a primeira página para descobrir o total e dispara um lote (`Bus::batch`) com um `ScrapeCatalogPageJob` por página; quando o lote termina, a coleta passa para `completed`, ou para `failed` se alguma página falhou. A fila usa Redis e é consumida pelo serviço `worker` do Compose.

Para garantir uma coleta por vez, o `ScrapeStarter` usa `Cache::lock('scrape:start', 10)` em volta da checagem e da criação: se o lock não for obtido ou já houver uma coleta `pending` ou `running`, a API responde 409.

## Consequências

- O `GET /scrape/{id}` mostra o status, o progresso por página e os contadores enquanto a coleta roda.
- Mais workers aceleram a coleta sem mudar o código, porque as páginas são processadas em paralelo.
- Se um job de página for repetido depois de uma falha, os livros já gravados contam de novo como inalterados, então os contadores são aproximados nesse caso.

## Referências

- [Laravel: Job batching](https://laravel.com/docs/13.x/queues#job-batching)
- [Laravel: Atomic locks](https://laravel.com/docs/13.x/cache#atomic-locks)
