# Diário de uso de IA

Uma linha por interação relevante. Serve de base para a seção "Uso de IA" do README.

| Data | Ferramenta | O que pedi | O que aceitei | O que rejeitei ou corrigi, e por quê |
| --- | --- | --- | --- | --- |
| 2026-12-15 | Claude | Montar a base do projeto (Laravel 13 + Docker Compose) | Estrutura dos serviços (app, web, worker, setup, mysql, redis), Dockerfile e nginx propostos, que digitei à mão | A IA tentou criar o projeto com o Composer do Windows ao ver que o Docker não estava instalado; interrompi e defini que tudo roda no Docker |
| 2026-12-15 | Claude | Versão do PHP | PHP 8.5 | O plano dizia 8.4; troquei porque o suporte ativo da 8.4 acaba em dez/2026. A IA afirmou que a 8.6 estava fora da lista do Laravel 13; conferi na documentação que o Laravel 13 suporta 8.3 a 8.6 e corrigi. Mantive a 8.5 por maturidade, já que a 8.6 tinha menos de um mês |
| 2026-12-15 | Claude | Como criar o projeto com Docker | Criar com a imagem `composer:2` numa pasta vazia, antes dos arquivos do Docker | A IA propôs gerar o projeto numa pasta temporária (`tmp`) e movê-lo para a raiz; recusei por ser uma solução de contorno, que manipula arquivos sem necessidade e pode deixar o projeto num estado parcial se a cópia falhar |
| 2026-12-15 | Claude | Erro 500 de `tempnam()` | `chmod -R a+rwX storage bootstrap/cache` no serviço `setup` | — |
