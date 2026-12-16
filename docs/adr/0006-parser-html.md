# ADR-0006: Interpretar o HTML com o parser nativo do PHP

- **Status:** Aceito
- **Data:** 2026-12-16

## Contexto

O site não tem API, então os dados de cada livro precisam ser extraídos do HTML da listagem e da página de detalhe. O parser é a parte mais frágil do projeto, porque qualquer mudança no layout do site o afeta, e por isso precisa ser simples de ler e de testar.

## Opções consideradas

1. **Expressões regulares sobre o HTML**: sem dependências, mas frágeis e difíceis de manter quando a estrutura muda.
2. **Symfony DomCrawler**: maduro e muito usado, mas é uma dependência a mais para algo que o PHP já oferece.
3. **`Dom\HTMLDocument` do PHP 8.4+**: parser HTML5 nativo, com seletores CSS (`querySelector`), sem instalar nada.

## Decisão

Usar o `Dom\HTMLDocument` nativo, com dois parsers separados, um para a listagem e outro para o detalhe, que só recebem o HTML e devolvem objetos tipados (`CatalogPage` e `BookData`), sem baixar nada. O preço é mantido como string com duas casas, a moeda é lida pelo símbolo, a nota vem da classe CSS (`star-rating Three`) e as URLs relativas são resolvidas pela classe `Uri\WhatWg\Url`, também nativa.

Quando um campo obrigatório falta ou vem em formato inesperado, o parser lança `ParseException` e a coleta falha alto, porque isso indica que o site mudou e não deve ser tratado como um erro pontual.

## Consequências

- Os parsers são testados isoladamente com HTML real salvo em `tests/Fixtures`, sem acesso à rede.
- Não há dependência extra de scraping no projeto.
- Uma mudança no layout do site quebra os testes e a coleta de forma visível, em vez de gravar dados incompletos.

## Referências

- [PHP: Dom\HTMLDocument](https://www.php.net/manual/en/class.dom-htmldocument.php)
- [PHP: Uri\WhatWg\Url](https://www.php.net/manual/en/class.uri-whatwg-url.php)
