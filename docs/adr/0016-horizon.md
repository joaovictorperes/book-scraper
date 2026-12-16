# ADR-0016: Gerenciar os workers da fila com o Laravel Horizon

- **Status:** Aceito
- **Data:** 2026-12-16
- **Substitui em parte:** ADR 0014 (as quatro réplicas do worker)

## Contexto

Os workers rodavam como quatro réplicas do mesmo container, cada uma com `php artisan queue:work` (ADR 0014). Funcionava, mas para saber o que acontecia na fila era preciso ler os logs: não havia como ver quantos jobs estavam pendentes, quanto tempo cada um levou ou quais falharam, e mudar a quantidade de processos exigia mexer nas réplicas do Compose.

## Opções consideradas

1. **Manter as réplicas com `queue:work`**: simples, mas sem visibilidade da fila.
2. **Laravel Horizon**: pacote oficial para filas no Redis. Um processo mestre sobe e supervisiona os workers a partir de um arquivo de configuração e oferece um painel web com jobs, falhas, tempos e vazão.

## Decisão

Usar o Horizon (opção 2). O serviço `worker` do Compose passa a rodar `php artisan horizon`, num único container, e o `config/horizon.php` define um supervisor com os mesmos valores de antes:

- 4 processos fixos (`minProcesses` e `maxProcesses` iguais, sem balanceamento, porque há uma fila só), ajustáveis por `HORIZON_PROCESSES`;
- timeout de 300 s, igual ao do job de página e abaixo do `retry_after` de 330 s;
- até 3 tentativas, reinício a cada 500 jobs ou uma hora, e 128 MB por processo.

O painel fica em `/horizon` e também tem um link no painel web. Em ambiente local o acesso é livre; em produção, o gate `viewHorizon` do `HorizonServiceProvider` deve listar quem pode acessar.

## Consequências

- A coleta completa levou 43 s com o Horizon, no mesmo patamar dos 38 a 40 s com as réplicas, como esperado: o Horizon organiza os workers, mas não muda o trabalho que eles fazem.
- A fila fica observável sem ler logs, o que ajuda a investigar falhas e tempos por job. Cada job leva a tag `scrape:<id da coleta>`, o que permite filtrar no painel os jobs de uma coleta, e um serviço `scheduler` roda o `horizon:snapshot` a cada 5 minutos para alimentar a aba de métricas.
- O projeto ganha uma dependência (`laravel/horizon`), que exige a extensão `pcntl`, já instalada na imagem.
- Ao mudar código de job, os processos precisam ser reiniciados com `php artisan horizon:terminate`; o Compose sobe o Horizon de novo sozinho (`restart: unless-stopped`).

## Referências

- [Laravel: Horizon](https://laravel.com/docs/13.x/horizon)
- [Laravel Horizon: balancing strategies](https://laravel.com/docs/13.x/horizon#balancing-strategies)
