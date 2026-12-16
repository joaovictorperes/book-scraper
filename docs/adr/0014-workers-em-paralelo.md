# ADR-0014: Rodar quatro workers em paralelo para acelerar a coleta

- **Status:** Aceito
- **Data:** 2026-12-16
- **Complementa:** ADR 0008 e ADR 0010
- **Atualizada por:** ADR 0015 (cada worker passou a baixar 5 livros por vez) e ADR 0016 (as réplicas deram lugar a 4 processos supervisionados pelo Horizon)

## Contexto

A primeira coleta real, com um único worker, levou 14min37s. Como cada requisição espera 200 ms antes de sair (ADR 0008) e um worker processa um job por vez, as cerca de 1050 requisições rodam em sequência, e o tempo total é dominado por essa espera e pela rede.

## Opções consideradas

1. **Remover ou reduzir a pausa**: acelera, mas aumenta a carga sobre um site de terceiros.
2. **Requisições concorrentes dentro do mesmo job (`Http::pool`)**: rápido, mas mistura concorrência com a lógica de parse e upsert e dificulta contar as falhas por livro.
3. **Mais réplicas do worker**: como o lote já tem um job por página (ADR 0010), várias páginas são processadas ao mesmo tempo sem mudar o código.

## Decisão

Rodar o serviço `worker` com quatro réplicas (`deploy.replicas: 4` no Compose), mantendo a pausa de 200 ms em cada uma. Para o upsert ser seguro com execução concorrente:

- cada livro aparece numa única página, então dois workers nunca gravam o mesmo UPC;
- a categoria é criada com `firstOrCreate` antes da transação do livro. Fora da transação, se dois workers criarem a mesma categoria ao mesmo tempo, o Laravel 13 captura a violação de chave única e relê a linha gravada pelo outro. Dentro da transação isso não funcionaria, porque no isolamento REPEATABLE READ do MySQL a releitura não enxerga a linha nova;
- a transação do upsert roda com até três tentativas (`DB::transaction(..., attempts: 3)`), porque o `lockForUpdate` sobre um UPC ainda inexistente trava um intervalo do índice, e dois inserts nesse intervalo podem gerar deadlock no MySQL. O Laravel refaz a transação inteira, e o resultado contado continua correto.

Os workers rodam com o usuário `www-data`, o mesmo do PHP-FPM, para os dois poderem escrever no mesmo arquivo de log.

Para a operação com vários workers ficar previsível:

- o job de página tem timeout de 300 s, e o `retry_after` da fila no Redis é de 330 s, para a fila não entregar a outro worker um job que ainda está rodando;
- uma coleta `pending` ou `running` sem nenhum progresso há mais de 10 minutos (por exemplo, depois de um `docker compose down` no meio dela) é marcada como `failed` no próximo `POST /scrape`, em vez de bloquear novas coletas com 409 para sempre.

## Consequências

- A coleta completa caiu para 4min09s, cerca de 3,5 vezes mais rápida, com 1000 livros e nenhuma falha.
- Com um livro por vez em cada worker, o site recebia até quatro requisições ao mesmo tempo. Depois da ADR 0015, passam a ser até 20.
- O número de réplicas pode ser ajustado no `compose.yaml` conforme a máquina e o site de origem.

## Referências

- [Docker Compose: deploy.replicas](https://docs.docker.com/reference/compose-file/deploy/#replicas)
- [Laravel: Running multiple queue workers](https://laravel.com/docs/13.x/queues#running-the-queue-worker)
