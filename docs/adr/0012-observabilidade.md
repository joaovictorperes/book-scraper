# ADR-0012: Acompanhar a coleta por logs com contexto e status próprio para erros parciais

- **Status:** Aceito
- **Data:** 2026-12-16

## Contexto

A coleta roda no worker, longe da requisição que a iniciou, e cada execução gera mais de mil requisições distribuídas por dezenas de jobs. Quando algo dá errado, é preciso descobrir qual coleta foi afetada e em que página, e o status da coleta precisa diferenciar uma execução perfeita de uma em que alguns livros ficaram de fora.

## Opções consideradas

1. **Só os logs padrão do Laravel, em arquivo**: nada a configurar, mas as linhas de coletas diferentes se misturam e ficam escondidas dentro do container.
2. **Ferramentas externas, como Horizon, Telescope ou um serviço de APM**: painéis completos, mas acrescentam pacotes e serviços que o desafio não pede.
3. **Logs com o id da coleta, no `stderr`, e um status para erros parciais**: usa só o que o Laravel já oferece e resolve as perguntas do dia a dia.

## Decisão

Cada job registra o id da coleta com o facade `Context`, que o Laravel anexa automaticamente a todas as linhas de log daquele job. São registradas a linha de início, uma linha por página com quantos livros foram criados, atualizados, mantidos e falharam, e a linha de fim com o status, os totais e a duração. O worker escreve os logs também no `stderr` (`LOG_STACK=single,stderr`), o que os torna visíveis em `docker compose logs -f worker`, além do arquivo em `storage/logs`.

O status ganha o valor `completed_with_errors`, usado quando todas as páginas foram processadas mas algum livro não pôde ser baixado. O `failed` continua reservado para páginas que falharam depois de todas as tentativas ou para mudanças no HTML.

## Consequências

- Uma coleta inteira pode ser filtrada no log pelo `scrape_run_id`.
- O `GET /scrape/{id}` mostra se a coleta foi completa, sem precisar olhar os contadores.
- Painéis como o Horizon continuam possíveis no futuro, sem mudar o que foi feito aqui.

## Referências

- [Laravel: Context](https://laravel.com/docs/13.x/context)
- [Laravel: Logging](https://laravel.com/docs/13.x/logging)
