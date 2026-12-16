# Scraper Books to Scrape (desafio VExpenses)

API Laravel 13 (PHP 8.5) que coleta books.toscrape.com em fila e expõe os livros.
Plano com etapas E0–E11: https://claude.ai/artifact/2485YHZJBWGUHnRS4kFq6s · decisões em `docs/adr/`.

## Como trabalhar
- Responder em pt-BR, explicando o porquê e linkando a doc oficial.
- Nada sem ok do usuário: propor, esperar aprovação, então agir. O usuário roda os comandos.
- Tudo dentro do Docker, nunca PHP/Composer no host. Ex.: `docker compose exec app php artisan test`.
- Comandos no formato PowerShell (Windows).
- O usuário escreve à mão o núcleo: parsers, `BookUpsertService`, scopes, migrations e README. Aqui a IA só explica e revisa.
- ADRs: a IA redige a partir das decisões do usuário, curtas e numeradas na ordem em que são escritas.
- Registrar o uso de IA relevante em `docs/ai-log.md`.

## Decisões (detalhes nas ADRs)
- Controller → Service (`app/Services`) → Model. Sem Repository; interface só `HtmlFetcher`.
- Preço `DECIMAL(10,2)`, cast `decimal:2`, nunca float.
- Chave natural do livro: UPC.
- Rotas sem prefixo `/api` (`apiPrefix: ''` em `bootstrap/app.php`).
- Testes: Pest + HTML em `tests/Fixtures` + `Http::fake()` + `preventStrayRequests()`. Nunca acessar a internet.
- `ParseException` falha alto; só erro de rede/HTTP conta em `books_failed`.
- Coleta concorrente: `Cache::lock('scrape:start', 10)->get()`; sem lock, responde 409.

## SOLID (pragmático, ADR 0003)
- S: uma classe, um assunto. Fetcher só baixa, Parser só interpreta, Service só grava; Service com mais de ~5 métodos públicos ou dois assuntos se divide.
- O: filtro novo = query scope novo, sem mexer nos outros.
- L: o fake de `HtmlFetcher` se comporta como o real (mesmo retorno e mesmas exceções).
- I: interfaces pequenas; `HtmlFetcher` tem só `fetch(string $url): string`.
- D: dependências injetadas pelo construtor, sem estáticos; interface só com dois usos reais (produção e teste).
- Evitar abstração sem motivo: nada de interface por garantia, plugins ou classes picadas demais.

## Git
- Conventional Commits em pt-BR (`feat`, `fix`, `test`, `docs`, `chore`, `refactor`), commits pequenos por etapa.
- Finais de linha LF (`.gitattributes`). Sem GitHub: entrega em zip com `.git`.
