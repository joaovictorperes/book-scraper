# Scraper Books to Scrape

API em Laravel que coleta os 1000 livros do [Books to Scrape](https://books.toscrape.com/) em segundo plano, grava no MySQL sem duplicar, registra a variação de preços e expõe os livros numa API REST com paginação e filtros.

**Stack:** Laravel 13, PHP 8.5, MySQL 8.4, Redis 7, Laravel Horizon, nginx e Docker Compose. Testes com Pest.

## Como rodar

Pré-requisito: Docker com o Compose. Não é preciso ter PHP nem Composer na máquina.

```bash
docker compose up -d --build
```

As dependências do Composer são instaladas no build da imagem e ficam num volume do Docker (`vendor`), e não na pasta do projeto: no Windows e no Mac, ler e gravar milhares de arquivos na pasta montada deixaria a subida e cada requisição lentas. Na primeira subida, o serviço `setup` confere as dependências, cria o `.env`, gera a chave da aplicação, libera a escrita em `storage/` e roda as migrations. A API fica em **http://localhost:8080**, e o `worker` sobe o Laravel Horizon, que começa a consumir a fila. O painel web fica em **/dashboard** e o painel da fila, em **/horizon**. O serviço `scheduler` roda as tarefas agendadas, hoje só a coleta de métricas do Horizon.

Para rodar os testes, que não acessam a internet:

```bash
docker compose exec app php artisan test
```

Opcionalmente, o Adminer sobe em http://localhost:8081 com `docker compose --profile tools up -d` (servidor `mysql`, usuário `scraper`, senha `secret`).

## Endpoints

| Método | Rota | Descrição |
| --- | --- | --- |
| `POST` | `/scrape` | Inicia uma coleta em segundo plano. Responde **202** com o id, ou **409** se já houver uma em andamento |
| `GET` | `/scrape/{id}` | Status, progresso por página e contadores da coleta |
| `GET` | `/books` | Lista paginada, com filtros |
| `GET` | `/books/{id}` | Detalhe do livro com o histórico de preços |
| `GET` | `/books/{id}/price-history` | Variações de preço do livro, paginadas, da mais recente para a mais antiga |

A especificação OpenAPI está em [`docs/api/openapi.yaml`](docs/api/openapi.yaml), com todas as rotas, filtros e formatos de resposta. Ela pode ser importada direto no Insomnia (**Import → From File**), no Postman ou no Swagger UI.

### Exemplo de uso

```bash
# 1. Inicia a coleta e guarda o id
curl -X POST http://localhost:8080/scrape

# 2. Acompanha o progresso
curl http://localhost:8080/scrape/{id}

# 3. Consulta os livros
curl "http://localhost:8080/books?category=travel&min_rating=4&sort=-price"
```

### Filtros de `GET /books`

| Parâmetro | Exemplo | Descrição |
| --- | --- | --- |
| `title` | `title=attic` | Parte do título |
| `category` | `category=travel` | Slug da categoria |
| `min_price`, `max_price` | `min_price=10&max_price=20` | Faixa de preço, em libras |
| `min_rating` | `min_rating=4` | Nota mínima, de 1 a 5 |
| `in_stock` | `in_stock=1` | Só livros com estoque |
| `sort` | `sort=-price` | `title`, `price`, `rating`, `stock_quantity` ou `created_at`; `-` inverte a ordem |
| `per_page` | `per_page=50` | Itens por página, de 1 a 100 (padrão 20) |

Filtros inválidos respondem **422** com os erros de validação. Todos os erros voltam em JSON.

### Formato das respostas

```json
{
  "data": [
    {
      "id": 1,
      "upc": "a897fe39b1053632",
      "title": "A Light in the Attic",
      "price": "51.77",
      "currency": "GBP",
      "stock_quantity": 22,
      "in_stock": true,
      "rating": 3,
      "category": { "name": "Poetry", "slug": "poetry" },
      "source_url": "https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html",
      "last_scraped_at": "2026-12-16T08:30:12+00:00"
    }
  ],
  "links": { "...": "..." },
  "meta": { "current_page": 1, "per_page": 20, "total": 1000, "...": "..." }
}
```

Preços saem como string com duas casas, para não perder precisão, e as datas em UTC no formato ISO 8601.

### Status da coleta

| Status | Significado |
| --- | --- |
| `pending` | Criada, aguardando o worker |
| `running` | Em andamento; `progress` mostra as páginas processadas |
| `completed` | Todas as páginas e livros coletados |
| `completed_with_errors` | Todas as páginas processadas, mas algum livro não pôde ser baixado (`books.failed`) |
| `failed` | Uma página falhou após as novas tentativas, o HTML do site mudou, ou a coleta ficou abandonada sem progresso por mais de 10 minutos |

### Logs

Cada linha de log da coleta leva o `scrape_run_id`, com uma linha por página e um resumo no fim, com status, totais e duração. Para acompanhar ao vivo:

```bash
docker compose logs -f worker
```

## Painel

Em **http://localhost:8080/dashboard** há um painel que usa a própria API: inicia uma coleta e acompanha o progresso, lista o catálogo com os mesmos filtros de `GET /books` e mostra o detalhe de cada livro com o histórico de preços.

![Painel com a visão geral, a coleta atual e o catálogo](docs/screenshots/painel.png)

![Detalhe de um livro com o histórico de preços](docs/screenshots/painel-detalhe.png)

## Como funciona

```mermaid
sequenceDiagram
    participant C as Cliente
    participant API as API (app)
    participant Q as Fila (Redis)
    participant W as Worker (Horizon)
    participant S as books.toscrape.com
    participant DB as MySQL

    C->>API: POST /scrape
    alt já existe coleta ativa (lock + consulta)
        API-->>C: 409
    else
        API->>DB: cria scrape_run (pending)
        API->>Q: StartScrapeJob
        API-->>C: 202 + id
    end
    W->>Q: pega StartScrapeJob
    W->>DB: scrape_run running
    W->>S: página 1 (descobre o total de páginas)
    W->>Q: lote com 1 job por página
    loop cada página (4 processos em paralelo, 5 livros por vez)
        W->>S: listagem + 20 páginas de detalhe
        W->>DB: upsert pelo UPC + histórico de preço
    end
    Note over W,DB: o finally do batch roda uma vez, ao fim do último job
    W->>DB: scrape_run completed, completed_with_errors ou failed
    C->>API: GET /scrape/{id}
    API->>DB: lê status e contadores
    API-->>C: status + progresso
```

### Camadas

```mermaid
flowchart LR
    R[Rotas] --> C[Controllers]
    C --> FR[Form Requests]
    C --> S[Services]
    C --> RS[Resources]
    J[Jobs] --> F[HtmlFetcher]
    J --> P[Parsers]
    J --> S
    S --> M[Models + scopes]
```

Controllers e Jobs só coordenam; a regra fica em Services pequenos. O fetcher só baixa, os parsers só interpretam o HTML e o `BookUpsertService` só grava. A única interface é `HtmlFetcher`, que tem duas implementações: o cliente HTTP (`HttpHtmlFetcher`) e o `FakeHtmlFetcher` em memória dos testes.

As pastas são só as do próprio Laravel:

```
app/
├── Http/         Controllers, Form Request (filtros) e Resources (formato do JSON)
├── Jobs/         StartScrapeJob e ScrapeCatalogPageJob, que rodam na fila
├── Models/       Book, Category, BookPriceHistory e ScrapeRun, com os scopes dos filtros
├── Services/     regra de negócio e scraper: BookUpsertService, ScrapeStarter,
│                 HtmlFetcher + HttpHtmlFetcher, CatalogPageParser, BookDetailParser,
│                 HtmlPage e os objetos que os parsers devolvem (CatalogPage, BookData)
├── Enums/        ScrapeStatus e UpsertResult
├── Exceptions/   FetchException, ParseException e ScrapeAlreadyRunningException
└── Providers/    registro do HtmlFetcher e do Horizon
```

### Banco de dados

```mermaid
erDiagram
    categories ||--o{ books : tem
    books ||--o{ book_price_histories : registra
    scrape_runs ||--o{ book_price_histories : observou

    categories { bigint id string name string slug }
    books { bigint id char upc string source_url string title decimal price char currency int stock_quantity tinyint rating timestamp last_scraped_at }
    book_price_histories { bigint id decimal price decimal previous_price uuid scrape_run_id timestamp recorded_at }
    scrape_runs { uuid id string status int total_pages int processed_pages int books_created int books_updated int books_unchanged int books_failed }
```

## Decisões

As decisões estão registradas como ADRs curtas em [`docs/adr`](docs/adr):

| ADR | Decisão |
| --- | --- |
| [0001](docs/adr/0001-stack-e-repositorio.md) | Laravel 13, PHP 8.5, MySQL e Redis |
| [0002](docs/adr/0002-docker-compose.md) | Docker Compose próprio, com serviço de setup e worker |
| [0003](docs/adr/0003-camadas-e-solid.md) | Camadas com Services, sem Repository |
| [0004](docs/adr/0004-upc-como-chave-natural.md) | UPC como chave natural do livro |
| [0005](docs/adr/0005-dinheiro-em-decimal.md) | Preços em `DECIMAL(10,2)` |
| [0006](docs/adr/0006-parser-html.md) | Parser HTML nativo do PHP |
| [0007](docs/adr/0007-testes.md) | Pest, fixtures e nenhum acesso à rede nos testes |
| [0008](docs/adr/0008-requisicoes-ao-site.md) | Pausa e novas tentativas nas requisições |
| [0009](docs/adr/0009-upsert-e-historico.md) | Upsert pelo UPC com histórico de preços |
| [0010](docs/adr/0010-coleta-em-fila.md) | Coleta em lote na fila, uma por vez (409) |
| [0011](docs/adr/0011-formato-da-api.md) | Formato da API com Resources e Form Requests |
| [0012](docs/adr/0012-observabilidade.md) | Logs com o id da coleta e status para erros parciais |
| [0013](docs/adr/0013-painel-web.md) | Painel web em Blade e Alpine que consome a API |
| [0014](docs/adr/0014-workers-em-paralelo.md) | Quatro workers em paralelo para acelerar a coleta |
| [0015](docs/adr/0015-requisicoes-concorrentes-por-pagina.md) | Livros de cada página baixados com concorrência limitada |
| [0016](docs/adr/0016-horizon.md) | Workers da fila gerenciados pelo Laravel Horizon |
| [0017](docs/adr/0017-estrutura-de-pastas-enxuta.md) | Só as pastas padrão do Laravel |
| [0018](docs/adr/0018-dependencias-no-build-da-imagem.md) | Dependências instaladas no build da imagem, com o `vendor` num volume |

## Testes

```bash
docker compose exec app php artisan test
```

- **Unitários:** os parsers de listagem e de detalhe, com páginas reais salvas em `tests/Fixtures`, incluindo os casos de erro.
- **Feature:** o upsert (criar, não duplicar, atualizar preço e histórico), a coleta de ponta a ponta com `Http::fake()` e com o `FakeHtmlFetcher` em memória (HTML quebrado virando `failed`, nova coleta com mudança de preço, coleta abandonada), o 409, os filtros, a ordenação, a validação, os 404 da API e o painel.
- **Fetcher HTTP:** 404 sem nova tentativa, 5xx com novas tentativas até o limite, erro de conexão e o download em paralelo de várias URLs, em que a falha de uma não derruba as outras.

Os testes rodam num banco MySQL separado (`scraper_testing`), e `Http::preventStrayRequests()` faz qualquer requisição real quebrar o teste.

## Limitações e próximos passos

- A coleta completa leva cerca de 40 segundos: 4 processos de worker no Horizon, cada um baixando 5 livros por vez (eram cerca de 15 minutos com um worker e um livro por vez). A concorrência fica em `SCRAPER_CONCURRENCY`; para um site real, vale reduzi-la ou trocar por um limite de taxa global por domínio. O caminho de 14min37s até 38 s, com as medições e o motivo de cada mudança, está em [docs/desempenho-da-coleta.md](docs/desempenho-da-coleta.md).
- Se uma coleta for interrompida no meio (por exemplo, com `docker compose down`), ela é marcada como `failed` no próximo `POST /scrape` depois de 10 minutos sem progresso (`SCRAPER_STALE_AFTER_MINUTES`). Isso só muda o status: se a fila ainda guardar jobs dessa coleta, eles podem voltar a rodar. Cancelar o batch junto fica como próximo passo.
- Um livro com HTML inesperado faz o job da página inteira falhar (`ParseException`), de propósito: falhar alto avisa que o site mudou, ao custo de não gravar os outros livros daquela página.
- Se um job de página for repetido após uma falha, os livros já gravados contam de novo como inalterados, então os contadores ficam aproximados nesse caso.
- A API é pública; autenticação e agendamento periódico da coleta ficam como evolução. Para produção, as métricas da coleta (duração, livros por status, falhas) poderiam ser exportadas para Prometheus e Grafana; aqui, o Horizon e os logs com `scrape_run_id` cobrem essa necessidade. O painel do Horizon é livre só em ambiente local; em produção, o gate `viewHorizon` precisa listar quem pode acessar.

## Uso de IA

Usei o Claude (Anthropic) como par de programação ao longo do projeto: para discutir as decisões registradas nas ADRs, redigir as ADRs a partir dessas decisões, implementar partes do código e explicar conceitos do Laravel e do MySQL. Revisei, testei e validei todo o código, e as correções e escolhas que fiz sobre as sugestões estão registradas em [`docs/ai-log.md`](docs/ai-log.md).
