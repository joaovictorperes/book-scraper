-- Banco separado para os testes, para o RefreshDatabase não apagar os dados de desenvolvimento.
-- Roda só na primeira vez que o volume do MySQL é criado.
CREATE DATABASE IF NOT EXISTS scraper_testing;
GRANT ALL PRIVILEGES ON scraper_testing.* TO 'scraper'@'%';
