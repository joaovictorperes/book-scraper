# ADR-0003: Organizar o código em camadas com Services

- **Status:** Aceito
- **Data:** 2026-12-15

## Contexto

O projeto combina HTTP, fila, acesso a um site externo, interpretação de HTML e banco de dados, e, sem uma divisão clara, essa lógica tende a se acumular nos Controllers e nos Jobs, o que dificulta testar o parser e o upsert de forma isolada.

## Opções consideradas

1. **Tudo no Controller**: menos arquivos, mas impossível testar as partes separadamente.
2. **Service + Repository**: padrão comum no mercado, mas aqui só repassaria chamadas ao Eloquent, já que há uma única fonte de dados, os testes usam o MySQL real e os filtros já ficam reutilizáveis em query scopes.
3. **Camadas com Services**: Controller → Service → Model, com Jobs orquestrando e Fetcher e Parser separados.

## Decisão

Organizar o código em camadas com Services. Os Controllers apenas recebem a requisição, delegam e devolvem a resposta, enquanto os Jobs coordenam a ordem das etapas da coleta, e a regra de negócio fica em Services pequenos (`app/Services`), injetados pelo construtor. O Eloquent, com query scopes, cumpre o papel de Repository, e a única interface é `HtmlFetcher`, porque ela tem dois usos reais: o cliente HTTP em produção e o fake nos testes.

## Consequências

- Cada classe tem um único assunto: o Fetcher só baixa, o Parser só interpreta e o Service só grava.
- O parser e o upsert podem ser testados sem rede e sem passar pelo HTTP.
- Um Service com mais de cinco métodos públicos, ou que trate de dois assuntos, deve ser dividido.
- Os princípios SOLID são aplicados de forma pragmática: uma responsabilidade por classe, filtros novos como novos scopes, uma interface pequena (`HtmlFetcher`, com o fake dos testes se comportando como o real) e dependências injetadas pelo construtor, sem criar interfaces onde há uma única implementação.
- Um Repository passa a valer a pena se surgir uma segunda fonte de dados ou consultas complexas repetidas em vários lugares.

## Referências

- [Laravel: Service Container](https://laravel.com/docs/13.x/container)
- [Laravel: Eloquent, query scopes](https://laravel.com/docs/13.x/eloquent#query-scopes)
