# ADR-0007: Testar com Pest, fixtures e sem acesso à rede

- **Status:** Aceito
- **Data:** 2026-12-16

## Contexto

O projeto depende de um site externo, e testes que acessam a internet ficam lentos, instáveis e podem sobrecarregar o site. Ao mesmo tempo, as partes mais importantes, como o parser, o upsert e a regra do 409, precisam de cobertura para que uma mudança não as quebre sem aviso.

## Opções consideradas

1. **PHPUnit puro**: o padrão do Laravel, mas mais verboso para escrever e ler.
2. **Testes contra o site real**: refletem a realidade, mas dependem da rede e do site estar no ar.
3. **Pest com fixtures e `Http::fake()`**: sintaxe enxuta, HTML real salvo no repositório e respostas HTTP simuladas.

## Decisão

Usar o Pest, com dois níveis de teste. Os testes unitários cobrem os parsers com páginas reais salvas em `tests/Fixtures`, e os testes de feature cobrem o upsert, a coleta de ponta a ponta e a API, usando `Http::fake()` no lugar do site. O `Http::preventStrayRequests()` faz qualquer requisição não simulada quebrar o teste, garantindo que nenhum teste acesse a internet.

Os testes rodam no MySQL, num banco separado (`scraper_testing`), para valerem as mesmas regras do banco real, como os índices únicos e as restrições `CHECK`, sem apagar os dados de desenvolvimento.

## Consequências

- `docker compose exec app php artisan test` roda em segundos e não depende da rede.
- Se o site mudar, os testes continuam passando com as fixtures antigas, então elas precisam ser atualizadas quando o parser for ajustado.
- O banco de testes é criado automaticamente na primeira subida do MySQL, por um script em `docker/mysql`.

## Referências

- [Pest: Writing Tests](https://pestphp.com/docs/writing-tests)
- [Laravel: HTTP Client, testing](https://laravel.com/docs/13.x/http-client#testing)
