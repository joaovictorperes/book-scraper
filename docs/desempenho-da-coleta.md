# Desempenho da coleta: de 14min37s para 38 s

| Etapa | Configuração | Tempo |
| --- | --- | --- |
| 1. Primeira versão | 1 worker, 1 livro por vez, pausa de 200 ms | 14min37s |
| 2. Workers em paralelo (ADR 0014) | 4 workers, 1 livro por vez em cada | 4min09s |
| 3. Concorrência por página (ADR 0015) | 4 workers, 5 livros por vez em cada | 38 s |

Todas as medições vêm do `scrape_runs`, com 1000 livros e nenhuma falha. Com o Horizon (ADR 0016), o tempo ficou no mesmo patamar (43 s).

## O problema

Uma coleta faz cerca de 1050 requisições, e na primeira versão elas saíam uma de cada vez: cerca de 0,83 s cada (pausa mais resposta do site), o que dá uns 14,5 minutos. O processador ficava quase todo o tempo parado esperando a rede. O trabalho é limitado por I/O, então o ganho vem de esperar várias respostas ao mesmo tempo, não de trocar de linguagem.

## O que mudou

1. **4 workers:** a coleta já tinha um job por página num `Bus::batch`, então mais workers processam várias páginas ao mesmo tempo sem mudar o código. Isso trouxe deadlock no MySQL e uma corrida na criação de categorias, resolvidos com `DB::transaction(..., attempts: 3)` e com a categoria criada fora da transação.
2. **`Http::pool` com limite de 5:** cada job baixa os 20 livros da página em paralelo. A falha de um livro não interrompe os outros, e as novas tentativas esperam com variação aleatória (jitter). O timeout do job subiu para 300 s, abaixo do `retry_after` de 330 s.

## Limite

O site recebeu cerca de 28 requisições por segundo, aceitável para um site feito para treinar scraping. Num site real, o certo seria reduzir `SCRAPER_CONCURRENCY` ou usar um limite de taxa global por domínio.
