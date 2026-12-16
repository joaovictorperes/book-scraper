# ADR-0013: Oferecer um painel web em Blade e Alpine que consome a própria API

- **Status:** Aceito
- **Data:** 2026-12-16

## Contexto

O desafio pede apenas a API, e ela já atende a todos os requisitos. Mesmo assim, decidi acrescentar uma tela no frontend como complemento, por dois motivos. O primeiro é prático: acompanhar uma coleta em andamento e explorar 1000 livros com filtros só por requisições JSON é trabalhoso para quem avalia ou usa o projeto. O segundo é de demonstração: uma tela que consome a própria API mostra o fluxo completo funcionando, do `POST /scrape` ao histórico de preços, e serve como mais uma verificação de que os endpoints se comportam como documentado.

Por ser um extra, o painel tinha duas restrições: ser feito só depois de todo o obrigatório estar pronto e testado, e não acrescentar nenhum passo à subir o ambiente.

## Opções consideradas

1. **SPA separada (React ou Vue) num serviço próprio do Compose**: mais flexível, mas exige build com Node, CORS e mais memória na máquina de quem roda.
2. **Uma página Blade com Alpine.js, servida pelo próprio Laravel**: sem build nem CORS, e usando a mesma API que um cliente externo usaria.

## Decisão

Criar a rota `GET /dashboard`, com um controller que entrega só os números do topo, as categorias e as coletas recentes, e uma página Blade em que o Alpine.js, carregado por CDN, chama a API: `POST /scrape` para iniciar uma coleta, `GET /scrape/{id}` a cada dois segundos para o progresso, `GET /books` com os filtros e `GET /books/{id}` para o detalhe e o histórico de preços.

## Consequências

- O painel sobe junto com `docker compose up`, sem passos extras.
- Como ele usa a API pública, qualquer erro da API aparece também no painel, o que serve de verificação adicional.
- O Alpine vem de uma CDN, então o painel precisa de internet no navegador; a API não depende disso.

## Referências

- [Laravel: Blade Templates](https://laravel.com/docs/13.x/blade)
- [Alpine.js](https://alpinejs.dev/start-here)
