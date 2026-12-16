<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel · Books to Scrape</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body>
<div class="shell" x-data="dashboard(@js($recentRuns))" x-init="init()" x-cloak>
    <aside class="side">
        <div class="mark">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/><path d="M9 7h6"/></svg>
            Books to Scrape
        </div>

        <nav class="nav-group">
            <div class="nav-title">Painel</div>
            <a class="nav-item active" href="#visao-geral">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                Visão geral
            </a>
            <a class="nav-item" href="#catalogo">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                Catálogo
            </a>
            <a class="nav-item" href="#coletas">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
                Coletas
            </a>
            <a class="nav-item" href="/horizon" target="_blank" title="Painel do Horizon: jobs, falhas e tempos da fila">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
                Fila (Horizon)
            </a>
        </nav>

        <nav class="nav-group">
            <div class="nav-title">API</div>
            <button class="nav-item api" @click="startScrape()" :disabled="starting || isActive()" title="Inicia uma coleta">
                <span class="verb post">POST</span><span class="mono">/scrape</span>
            </button>
            <a class="nav-item api" :href="run ? `/scrape/${run.id}` : '#'" target="_blank" title="Status da coleta atual">
                <span class="verb">GET</span><span class="mono">/scrape/{id}</span>
            </a>
            <a class="nav-item api" href="/books" target="_blank" title="Lista paginada com filtros">
                <span class="verb">GET</span><span class="mono">/books</span>
            </a>
            <a class="nav-item api" :href="books[0] ? `/books/${books[0].id}` : '#'" target="_blank" title="Detalhe de um livro">
                <span class="verb">GET</span><span class="mono">/books/{id}</span>
            </a>
            <a class="nav-item api" :href="books[0] ? `/books/${books[0].id}/price-history` : '#'" target="_blank" title="Histórico de preços de um livro">
                <span class="verb">GET</span><span class="mono">/books/{id}/price-history</span>
            </a>
            <a class="nav-item api" href="/" target="_blank" title="Lista dos endpoints">
                <span class="verb">GET</span><span class="mono">/</span>
            </a>
        </nav>

        <div class="side-foot">Dados de books.toscrape.com, coletados em fila.</div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="crumbs">
                <span>Books to Scrape</span><span>/</span><b>Visão geral</b>
            </div>
            <div class="crumbs">
                <span class="env mono">{{ app()->environment() }}</span>
                <a class="btn sm" href="https://books.toscrape.com/" target="_blank">Site de origem ↗</a>
            </div>
        </header>

        <div class="content">
            {{-- Métricas --}}
            <section class="panel metrics" id="visao-geral">
                <div class="metric">
                    <div class="k">Livros</div>
                    <div class="v">{{ number_format($stats['books'], 0, ',', '.') }}</div>
                    <div class="d">registrados pelo UPC</div>
                </div>
                <div class="metric">
                    <div class="k">Categorias</div>
                    <div class="v">{{ $stats['categories'] }}</div>
                    <div class="d">criadas durante a coleta</div>
                </div>
                <div class="metric">
                    <div class="k">Preço médio</div>
                    <div class="v">£{{ number_format((float) $stats['average_price'], 2, ',', '.') }}</div>
                    <div class="d">em libras esterlinas</div>
                </div>
                <div class="metric">
                    <div class="k">Em estoque</div>
                    <div class="v">{{ number_format($stats['in_stock'], 0, ',', '.') }}</div>
                    <div class="d">{{ $stats['books'] > 0 ? round($stats['in_stock'] / $stats['books'] * 100) : 0 }}% do catálogo</div>
                </div>
            </section>

            {{-- Coleta atual --}}
            <section class="panel">
                <div class="panel-head">
                    <h2>Coleta atual</h2>
                    <span class="muted mono" x-show="run" x-text="run ? run.id : ''"></span>
                </div>

                <div class="run" x-show="run">
                    <div>
                        <div class="run-title">
                            <span class="status" :class="'st-' + run?.status"><i></i><span x-text="statusLabel(run?.status)"></span></span>
                        </div>
                        <div class="bar"><span :style="`width: ${run?.progress.percent ?? 0}%`"></span></div>
                        <div class="muted">
                            <span class="mono" x-text="`${run?.progress.processed_pages ?? 0}/${run?.progress.total_pages ?? 0}`"></span> páginas
                            · <span x-text="duration(run)"></span>
                        </div>
                    </div>
                    <div class="counts">
                        <div class="count"><div class="k">Criados</div><div class="v" x-text="run?.books.created"></div></div>
                        <div class="count"><div class="k">Atualizados</div><div class="v" x-text="run?.books.updated"></div></div>
                        <div class="count"><div class="k">Inalterados</div><div class="v" x-text="run?.books.unchanged"></div></div>
                        <div class="count" :class="run?.books.failed ? 'bad' : ''"><div class="k">Falhas</div><div class="v" x-text="run?.books.failed"></div></div>
                        <div class="count"><div class="k">Progresso</div><div class="v" x-text="`${run?.progress.percent ?? 0}%`"></div></div>
                    </div>
                    <button class="btn primary" @click="startScrape()" :disabled="starting || isActive()"
                            x-text="isActive() ? 'Coletando…' : 'Nova coleta'"></button>
                </div>

                <div class="empty" x-show="!run">
                    <p>Nenhuma coleta registrada ainda.</p>
                    <button class="btn primary" @click="startScrape()" :disabled="starting">Iniciar a primeira coleta</button>
                </div>

                <div class="alert" x-show="notice" x-text="notice"></div>
                <div class="alert" x-show="run?.error_message" x-text="run?.error_message"></div>
            </section>

            {{-- Catálogo --}}
            <section class="panel" id="catalogo">
                <div class="panel-head">
                    <h2>Catálogo</h2>
                    <span class="muted" x-text="meta ? `${meta.total.toLocaleString('pt-BR')} resultado(s)` : ''"></span>
                </div>

                <div class="toolbar">
                    <label class="search">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <input type="search" placeholder="Buscar pelo título" x-model="filters.title" @input.debounce.400ms="load(1)">
                    </label>
                    <select x-model="filters.category" @change="load(1)" aria-label="Categoria">
                        <option value="">Todas as categorias</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <input class="price" type="number" min="0" step="0.01" placeholder="£ mín." x-model="filters.min_price" @change="load(1)" aria-label="Preço mínimo">
                    <input class="price" type="number" min="0" step="0.01" placeholder="£ máx." x-model="filters.max_price" @change="load(1)" aria-label="Preço máximo">
                    <select x-model="filters.min_rating" @change="load(1)" aria-label="Nota mínima">
                        <option value="">Qualquer nota</option>
                        <option value="5">Nota 5</option>
                        <option value="4">Nota 4 ou mais</option>
                        <option value="3">Nota 3 ou mais</option>
                        <option value="2">Nota 2 ou mais</option>
                    </select>
                    <select x-model="filters.sort" @change="load(1)" aria-label="Ordenação">
                        <option value="title">Título, A–Z</option>
                        <option value="-title">Título, Z–A</option>
                        <option value="price">Menor preço</option>
                        <option value="-price">Maior preço</option>
                        <option value="-rating">Melhor nota</option>
                        <option value="-stock_quantity">Maior estoque</option>
                    </select>
                    <label class="toggle"><input type="checkbox" x-model="filters.in_stock" @change="load(1)"> Em estoque</label>
                    <button class="btn sm" x-show="hasFilters()" @click="clearFilters()">Limpar</button>
                </div>

                <div class="err" x-show="error" x-text="error"></div>

                <div class="list-head">
                    <span>Livro</span><span>Categoria</span><span>Nota</span><span style="text-align: right">Estoque</span><span style="text-align: right">Preço</span>
                </div>
                <div :class="loading ? 'dim' : ''">
                    <template x-for="book in books" :key="book.id">
                        <div class="list-row" @click="open(book)">
                            <div style="min-width: 0">
                                <div class="row-title" x-text="book.title"></div>
                                <div class="row-meta mono" x-text="`UPC ${book.upc}`"></div>
                            </div>
                            <div><span class="tag" x-text="book.category?.name"></span></div>
                            <div class="rating" :title="`Nota ${book.rating} de 5`">
                                <template x-for="n in 5" :key="n"><span :class="n <= book.rating ? 'on' : ''">★</span></template>
                            </div>
                            <div class="num" :class="book.in_stock ? '' : 'stock-out'" x-text="book.in_stock ? book.stock_quantity : 'esgotado'"></div>
                            <div class="num" x-text="money(book.price)"></div>
                        </div>
                    </template>
                    <div class="empty" x-show="!loading && books.length === 0">Nenhum livro corresponde aos filtros.</div>
                </div>

                <div class="list-foot" x-show="meta">
                    <span x-text="meta ? `${meta.from ?? 0}–${meta.to ?? 0} de ${meta.total}` : ''"></span>
                    <div style="display: flex; gap: 6px">
                        <button class="btn sm" @click="load(meta.current_page - 1)" :disabled="!meta || meta.current_page <= 1">Anterior</button>
                        <button class="btn sm" @click="load(meta.current_page + 1)" :disabled="!meta || meta.current_page >= meta.last_page">Próxima</button>
                    </div>
                </div>
            </section>

            {{-- Histórico de coletas --}}
            <section class="panel" id="coletas">
                <div class="panel-head"><h2>Coletas recentes</h2></div>
                <div class="runs-head"><span>Início</span><span>Status</span><span>Resultado</span><span style="text-align: right">Páginas</span><span style="text-align: right">Duração</span></div>
                <template x-for="item in runs" :key="item.id">
                    <div class="runs-row">
                        <span class="mono" x-text="date(item.started_at)"></span>
                        <span class="status" :class="'st-' + item.status"><i></i><span x-text="statusLabel(item.status)"></span></span>
                        <span class="muted" x-text="`${item.books.created} criados · ${item.books.updated} atualizados · ${item.books.unchanged} inalterados · ${item.books.failed} falhas`"></span>
                        <span class="num" x-text="`${item.progress.processed_pages}/${item.progress.total_pages}`"></span>
                        <span class="num" x-text="duration(item)"></span>
                    </div>
                </template>
                <div class="empty" x-show="runs.length === 0">Nenhuma coleta ainda.</div>
            </section>
        </div>
    </div>

    {{-- Detalhe do livro --}}
    <template x-if="selected">
        <div @keydown.escape.window="selected = null">
            <div class="scrim" @click="selected = null"></div>
            <aside class="detail">
                <div class="detail-head">
                    <div style="display: flex; justify-content: space-between; align-items: center">
                        <span class="tag" x-text="selected.category?.name"></span>
                        <button class="btn sm" @click="selected = null">Fechar</button>
                    </div>
                    <h3 x-text="selected.title"></h3>
                    <span class="muted mono" x-text="`UPC ${selected.upc}`"></span>
                </div>

                <div class="detail-sec">
                    <h4>Detalhes</h4>
                    <dl class="kv">
                        <dt>Preço</dt><dd class="mono" x-text="money(selected.price)"></dd>
                        <dt>Estoque</dt><dd x-text="selected.in_stock ? `${selected.stock_quantity} unidade(s)` : 'Esgotado'"></dd>
                        <dt>Nota</dt>
                        <dd><div class="rating"><template x-for="n in 5" :key="n"><span :class="n <= selected.rating ? 'on' : ''">★</span></template></div></dd>
                        <dt>Última coleta</dt><dd class="mono" x-text="date(selected.last_scraped_at)"></dd>
                        <dt>Origem</dt><dd><a :href="selected.source_url" target="_blank">Abrir página do livro ↗</a></dd>
                    </dl>
                </div>

                <div class="detail-sec">
                    <h4>Histórico de preços</h4>
                    <template x-if="selected.price_history.length > 1">
                        <svg viewBox="0 0 400 90" width="100%" height="90" style="margin-bottom: 12px">
                            <path :d="sparkline(selected.price_history)" fill="none" stroke="#2563eb" stroke-width="2" stroke-linejoin="round"/>
                        </svg>
                    </template>
                    <ul class="timeline">
                        <template x-for="entry in selected.price_history" :key="entry.recorded_at + entry.price">
                            <li>
                                <span class="dot"></span>
                                <div>
                                    <div x-text="entry.previous_price ? 'Preço alterado' : 'Primeiro registro'"></div>
                                    <div class="muted mono" x-text="date(entry.recorded_at)"></div>
                                </div>
                                <div class="mono" style="text-align: right">
                                    <div x-text="money(entry.price)"></div>
                                    <div x-show="entry.previous_price"
                                         :class="Number(entry.price) > Number(entry.previous_price) ? 'up' : 'down'"
                                         x-text="entry.previous_price ? `antes ${money(entry.previous_price)}` : ''"></div>
                                </div>
                            </li>
                        </template>
                    </ul>
                    <p class="muted" x-show="selected.price_history.length === 0">Carregando…</p>
                </div>
            </aside>
        </div>
    </template>
</div>

<script>
    function dashboard(recentRuns) {
        const emptyFilters = () => ({ title: '', category: '', min_price: '', max_price: '', min_rating: '', in_stock: false, sort: 'title' });

        return {
            runs: recentRuns,
            run: recentRuns[0] ?? null,
            starting: false,
            notice: '',
            timer: null,
            books: [],
            meta: null,
            loading: false,
            error: '',
            selected: null,
            filters: emptyFilters(),

            init() {
                this.load(1);
                if (this.isActive()) this.poll();
            },

            isActive() {
                return Boolean(this.run) && ['pending', 'running'].includes(this.run.status);
            },

            hasFilters() {
                const defaults = emptyFilters();
                return Object.keys(defaults).some((key) => this.filters[key] !== defaults[key]);
            },

            clearFilters() {
                this.filters = emptyFilters();
                this.load(1);
            },

            async load(page) {
                const params = new URLSearchParams({ page, per_page: 12 });
                for (const [key, value] of Object.entries(this.filters)) {
                    if (value === '' || value === false || value === null) continue;
                    params.set(key, value === true ? 1 : value);
                }

                this.loading = true;
                this.error = '';
                const response = await fetch(`/books?${params}`, { headers: { Accept: 'application/json' } });
                const body = await response.json();
                this.loading = false;

                if (response.status === 422) {
                    this.error = Object.values(body.errors).flat().join(' ');
                    return;
                }

                this.books = body.data;
                this.meta = body.meta;
            },

            // Abre na hora com os dados da linha; o histórico chega logo depois pela API.
            async open(book) {
                this.selected = { ...book, price_history: [] };
                const response = await fetch(`/books/${book.id}`, { headers: { Accept: 'application/json' } });
                this.selected = (await response.json()).data;
            },

            async startScrape() {
                this.starting = true;
                this.notice = '';
                const response = await fetch('/scrape', { method: 'POST', headers: { Accept: 'application/json' } });
                const body = await response.json();
                this.starting = false;

                if (response.status === 409) {
                    this.notice = body.message;
                    return;
                }

                this.run = body.data;
                this.runs = [body.data, ...this.runs].slice(0, 6);
                this.poll();
            },

            poll() {
                clearInterval(this.timer);
                this.timer = setInterval(async () => {
                    const response = await fetch(`/scrape/${this.run.id}`, { headers: { Accept: 'application/json' } });
                    this.run = (await response.json()).data;
                    this.runs = this.runs.map((item) => (item.id === this.run.id ? this.run : item));

                    if (!this.isActive()) {
                        clearInterval(this.timer);
                        this.load(1);
                    }
                }, 2000);
            },

            statusLabel(status) {
                return {
                    pending: 'Na fila',
                    running: 'Em andamento',
                    completed: 'Concluída',
                    completed_with_errors: 'Concluída com erros',
                    failed: 'Falhou',
                }[status] ?? status;
            },

            duration(item) {
                if (!item?.started_at) return '—';
                const end = item.finished_at ? new Date(item.finished_at) : new Date();
                const seconds = Math.max(0, Math.round((end - new Date(item.started_at)) / 1000));
                return `${Math.floor(seconds / 60)}min ${String(seconds % 60).padStart(2, '0')}s`;
            },

            money(value) {
                return '£' + Number(value).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            },

            date(iso) {
                return iso ? new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' }) : '—';
            },

            // Linha do preço no tempo: o histórico vem do mais recente para o mais antigo.
            sparkline(history) {
                const prices = [...history].reverse().map((entry) => Number(entry.price));
                const min = Math.min(...prices);
                const range = (Math.max(...prices) - min) || 1;
                const stepX = 400 / (prices.length - 1);

                return prices
                    .map((price, index) => `${index ? 'L' : 'M'}${(index * stepX).toFixed(1)},${(82 - ((price - min) / range) * 74).toFixed(1)}`)
                    .join(' ');
            },
        };
    }
</script>
</body>
</html>
