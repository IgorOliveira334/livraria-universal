# Livraria Universal

Projeto de portfólio de uma livraria virtual desenvolvido em **PHP**, com arquitetura MVC, PDO, HTML, CSS e JavaScript.

A aplicação principal está em [livraria-mvc-php-main/](livraria-mvc-php-main/).

## Funcionalidades

- Catálogo de livros e autores.
- Cadastro, login e sessão de usuários.
- Carrinho e compras demonstrativas.
- Área administrativa para gerenciamento.
- Persistência local com SQLite.
- Compatibilidade opcional com MySQL.

## Executar localmente

O modo padrão usa **SQLite**, sem precisar instalar ou configurar um servidor MySQL. É necessário PHP 8.2+ com as extensões `pdo_sqlite` e `fileinfo`.

No Windows, com PHP instalado, entre na pasta `livraria-mvc-php-main` e execute:

```powershell
php .\\scripts\\setup_demo.php
php -S localhost:8000 -t .
```

Depois, abra [http://localhost:8000](http://localhost:8000).

Também existe o inicializador `iniciar-livraria.bat`, que prepara o banco e inicia o servidor local. O guia completo está em [livraria-mvc-php-main/README.md](livraria-mvc-php-main/README.md).

## Banco de dados e custos

- O SQLite é salvo localmente em `.local-data/livraria-demo.sqlite`, fora da pasta pública e ignorado pelo Git.
- Os registros de demonstração são fictícios.
- Não há hospedagem, serviço externo obrigatório, gateway de pagamento ou cobrança real.
- MySQL continua disponível como alternativa opcional, por configuração manual.

## Segurança

O projeto inclui verificações automatizadas de sintaxe, integração e segurança. As credenciais de demonstração são públicas e devem ser usadas somente em ambiente local; não exponha a aplicação na internet com essas contas.

## Tecnologias

PHP 8.2+, PDO, SQLite (padrão), MySQL (opcional), HTML, CSS, JavaScript e Tailwind CSS.

## Autor

**Igor Oliveira** · [GitHub](https://github.com/IgorOliveira334)
