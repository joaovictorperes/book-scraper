# ADR-0002: Subir o ambiente com Docker Compose

- **Status:** Aceito, atualizada pela [ADR-0018](0018-dependencias-no-build-da-imagem.md)
- **Data:** 2026-12-15

## Contexto

O projeto precisa subir com um único comando numa máquina que tenha apenas o Docker, sem PHP ou Composer instalados, e, como a coleta roda em segundo plano, além da API é preciso um processo dedicado a consumir a fila.

## Opções consideradas

1. **Laravel Sail**: pronto para uso, mas esconde o Dockerfile e a configuração dos serviços.
2. **`php artisan serve` no host**: simples, mas é um servidor de desenvolvimento e depende de PHP instalado na máquina.
3. **Docker Compose próprio**: Dockerfile e serviços escritos e entendidos por mim.

## Decisão

Usar um Docker Compose próprio com seis serviços: `app` (PHP-FPM 8.5), `web` (nginx), `worker` (`queue:work`), `setup` (preparo único), `mysql` e `redis`. O `setup` instala as dependências, cria o `.env`, gera a chave, libera a escrita em `storage/` e roda as migrations, e só depois que ele termina com sucesso o `app` e o `worker` sobem.

## Consequências

- Um clone limpo sobe com `docker compose up -d --build`, sem nenhum passo manual.
- O worker reinicia sozinho a cada 500 jobs ou uma hora (`--max-jobs` e `--max-time` com `restart: unless-stopped`), o que evita vazamento de memória, e tem `mem_limit` de 512 MB.
- Todo comando do dia a dia roda dentro do container, com `docker compose exec app ...`.

## Referências

- [Docker: ordem de inicialização no Compose](https://docs.docker.com/compose/how-tos/startup-order/)
- [Laravel: Queues, executando o worker](https://laravel.com/docs/13.x/queues#running-the-queue-worker)
