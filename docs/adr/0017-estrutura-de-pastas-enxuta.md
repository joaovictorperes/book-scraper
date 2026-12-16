# ADR-0017: Usar só as pastas padrão do Laravel

- **Status:** Aceito
- **Data:** 2026-12-16
- **Complementa:** ADR 0003

## Contexto

Ao longo do desenvolvimento, cada novo tipo de classe ganhou uma pasta própria: `Contracts/` para a interface `HtmlFetcher`, `Data/` para os dois objetos que os parsers devolvem e `Services/Scraping/` para o fetcher e os parsers, além de uma classe `UrlResolver` com um único método. No fim, o `app/` tinha 11 pastas para cerca de 1300 linhas, e 3 delas guardavam só 1 ou 2 arquivos.

Ao revisar o projeto, ficou claro que essas pastas não separavam responsabilidades, que já estavam separadas pelas classes (ADR 0003). Elas só separavam tipos de arquivo:

- quem abre o projeto precisa visitar quatro lugares para entender a coleta, e a quantidade de pastas sugere um sistema maior do que ele é;
- nenhuma dessas pastas existe no esqueleto do Laravel. São convenções de projetos grandes, em que agrupar contratos ou DTOs evita pastas com dezenas de arquivos, o que não acontece aqui;
- uma pasta com um arquivo só não organiza nada: ela só acrescenta um nível de navegação e um namespace a mais em cada `use`;
- o `UrlResolver` envolvia uma única chamada da biblioteca nativa (`Uri\WhatWg\Url`), usada em dois lugares.

## Opções consideradas

1. **Manter como estava**: nenhuma mudança, mas a estrutura continua maior que o problema.
2. **Agrupar tudo do scraper numa pasta `Scraper/`**: junta as classes da coleta, mas troca três pastas inventadas por outra, igualmente fora do padrão do Laravel.
3. **Usar só as pastas padrão do Laravel**: `Http`, `Jobs`, `Models`, `Services`, `Enums`, `Exceptions` e `Providers`, com o fetcher, os parsers e seus objetos de dados em `Services/`.

## Decisão

Adotar a opção 3. As classes de `Contracts/`, `Data/` e `Services/Scraping/` foram para `Services/`, e o `UrlResolver` foi substituído pela chamada direta ao `Uri\WhatWg\Url` no `HtmlPage` e no `StartScrapeJob`.

A arquitetura não muda: continua Controller → Service → Model, com a coleta em jobs na fila. A separação de responsabilidades está nas classes (o fetcher só baixa, os parsers só interpretam, o `BookUpsertService` só grava), e não nas pastas. A interface `HtmlFetcher` também continua, porque tem duas implementações reais: a HTTP e a dos testes.

## Consequências

- O `app/` passou de 11 para 7 pastas, todas conhecidas por quem já trabalhou com Laravel. A regra cabe numa frase: HTTP em `Http`, fila em `Jobs`, banco em `Models`, regra de negócio e scraper em `Services`.
- A pasta `Services/` ficou com 11 arquivos. Se ela crescer a ponto de dificultar a leitura, aí sim vale agrupar o scraper numa subpasta.
- Só mudaram namespaces e `use`. Os 36 testes passaram sem alteração de comportamento, e uma coleta real terminou com 1000 livros e nenhuma falha.

## Referências

- [Laravel: Directory Structure](https://laravel.com/docs/13.x/structure)
- [PHP: Uri\WhatWg\Url](https://www.php.net/manual/en/class.uri-whatwg-url.php)
