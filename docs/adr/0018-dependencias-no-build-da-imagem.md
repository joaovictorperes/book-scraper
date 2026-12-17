# ADR-0018: Instalar as dependências no build da imagem, com o vendor num volume

- **Status:** Aceito
- **Data:** 2026-12-16
- **Atualiza:** [ADR-0002](0002-docker-compose.md)

## Contexto

Na versão da ADR 0002, o serviço `setup` rodava `composer install` na subida, gravando o `vendor` na pasta do projeto montada no container. No Windows, essa pasta passa pela ponte entre o Windows e o Linux do WSL2, que é lenta para ler e gravar muitos arquivos. Medido num clone limpo, a primeira subida levava cerca de 4 minutos e cada requisição da API cerca de 3 segundos, embora as consultas ao banco levassem poucos milissegundos. O tempo ia todo para o PHP ler os arquivos do `vendor`.

## Opções consideradas

1. **Manter como estava e documentar**: nenhum risco, mas a lentidão continua para quem roda no Windows ou no Mac.
2. **Desligar a verificação de arquivos do OPcache**: acelera as requisições, mas o código editado deixa de aparecer sem reiniciar o container, e a primeira subida continua lenta.
3. **Instalar as dependências no build da imagem e guardar o `vendor` num volume do Docker**: a gravação acontece no sistema de arquivos do Linux do Docker, e a etapa fica em cache enquanto o `composer.lock` não mudar.

## Decisão

Adotar a opção 3. O Dockerfile copia só o `composer.json` e o `composer.lock` e roda `composer install --no-scripts`. No `compose.yaml`, o `vendor` passa a ser um volume nomeado, preenchido a partir da imagem na primeira subida. O `setup` continua rodando `composer install`, que agora só confere o volume em poucos segundos, roda os scripts do Composer e atualiza o volume se o `composer.lock` tiver mudado.

## Consequências

- Num clone limpo, a primeira subida caiu de cerca de 4 minutos para 46 segundos, as seguintes levam cerca de 12 segundos e cada requisição caiu de cerca de 3 s para cerca de 0,05 s.
- O `vendor` não aparece mais na pasta do projeto, então o editor perde o autocompletar das classes do framework, a não ser que as dependências também sejam instaladas no host ou que se use um ambiente como o Dev Containers.
- O `.dockerignore` limita o contexto do build aos dois arquivos do Composer, o que mantém o build rápido.

## Referências

- [Docker: volumes](https://docs.docker.com/engine/storage/volumes/)
- [Docker: boas práticas no WSL2](https://docs.docker.com/desktop/features/wsl/best-practices/)
- [Docker: cache de build](https://docs.docker.com/build/cache/)
