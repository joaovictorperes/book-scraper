# ADR-0001: Usar Laravel 13, PHP 8.5, MySQL 8 e Redis num repositório próprio

- **Status:** Aceito
- **Data:** 2026-12-15

## Contexto

O desafio pede um scraper do Books to Scrape com coleta em segundo plano, persistência sem duplicidade e uma API REST paginada com filtros, rodando via Docker Compose. Os critérios da escolha foram o que o framework resolve nativamente, a estrutura do projeto e a minha familiaridade com a tecnologia.

## Opções consideradas

1. **Python (Scrapy)**: boa opção para a coleta, mas a API, a fila e o banco exigiriam bibliotecas separadas, integradas manualmente.
2. **NestJS (TypeScript)**: bem estruturado, mas fila, ORM e fakes de HTTP precisariam ser escolhidos e integrados um a um.
3. **Laravel 13 (PHP)**: a tecnologia que mais domino, com fila, testes sem rede, upsert e API Resources já integrados.

## Decisão

Usar Laravel 13 com PHP 8.5, MySQL 8 e Redis (fila e cache), num repositório git próprio. O desafio vai além da coleta, e o Laravel entrega uma estrutura mais organizada para o conjunto.

PHP 8.5 em vez do 8.6 (ambos suportados pelo Laravel 13): o 8.6 saiu em 19/11/2026 e ainda é muito recente, enquanto o 8.5 é estável e tem suporte de segurança até 2029.

## Consequências

- Fila, retry, rate limit e fakes para teste vêm prontos, e o foco fica no parser, no upsert e na API.
- Todo comando PHP roda dentro do container, nunca no PHP do host.
- Migrar para o 8.6 depois exige trocar uma linha no Dockerfile.

## Referências

- [Laravel 13: notas de lançamento e política de suporte](https://laravel.com/php/docs/releases)
- [PHP: versões suportadas](https://www.php.net/supported-versions.php)
- [Michael Nygard, Documenting Architecture Decisions](https://cognitect.com/blog/2011/11/15/documenting-architecture-decisions)
