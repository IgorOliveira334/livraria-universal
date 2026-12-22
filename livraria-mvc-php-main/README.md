# Livraria Universal

Projeto de portfólio de uma livraria virtual, desenvolvido em PHP. A aplicação roda **localmente no seu computador**, sem hospedagem, sem contratação de serviços e sem pagamentos reais.

## Modo padrão: demonstração local

- PHP 8.2 ou superior.
- SQLite por PDO (não precisa instalar MySQL nem criar conta em serviço externo).
- Dados fictícios de livros, autores, clientes e compras.
- Catálogo, cadastro/login, carrinho e painel administrativo para demonstrar operações.
- Nenhum gateway de pagamento ou cobrança real.
- Banco SQLite salvo em `.local-data/livraria-demo.sqlite`, fora da pasta pública da aplicação e ignorado pelo Git.

> Este projeto é uma demonstração para estudo e portfólio. As contas e transações são fictícias. Não use os dados de demonstração para informações pessoais ou operação comercial.

## Como executar no Windows

1. Instale PHP 8.2+ (por exemplo, pelo XAMPP).
2. Confirme que as extensões `pdo_sqlite` e `fileinfo` estão habilitadas no PHP.
3. Abra o terminal na pasta `livraria-mvc-php-main`.
4. Execute uma vez para criar o banco e popular os dados fictícios:

   ```powershell
   php .\scripts\setup_demo.php
   ```

5. Inicie o projeto:

   ```powershell
   php -S localhost:8000
   ```

6. Abra [http://localhost:8000](http://localhost:8000).

Também é possível executar `iniciar-livraria.bat` no Windows; ele prepara o banco se ainda não existir e inicia o servidor local.

### Se o comando php não for reconhecido

Com XAMPP, execute usando o caminho completo:

```powershell
C:\xampp\php\php.exe .\scripts\setup_demo.php
C:\xampp\php\php.exe -S localhost:8000
```

Se `pdo_sqlite` não aparecer em `php -m`, habilite `extension=pdo_sqlite` e `extension=sqlite3` no `php.ini` usado pelo terminal e reinicie o terminal.

## Acesso de demonstração

O script cria contas locais fictícias apenas se elas ainda não existirem:

| Perfil | E-mail | Senha | Campo secreto |
| --- | --- | --- | --- |
| Administrador | `admin@livraria.local` | `AdminDemo@123` | `SegredoDemo@123` |
| Cliente | `cliente@livraria.local` | `ClienteDemo@123` | `SegredoCliente@123` |

Essas credenciais são públicas e servem exclusivamente para a demonstração local. Não exponha a aplicação na internet com essas contas.

## Banco de dados

O banco SQLite é criado em `../.local-data/livraria-demo.sqlite`, fora do diretório público da aplicação. Para reiniciar a demonstração do zero, pare o servidor e apague esse arquivo; depois execute novamente `php scripts/setup_demo.php`.

O diretório `.local-data/` está no `.gitignore`: o arquivo de banco, os clientes fictícios e as compras simuladas não são enviados ao GitHub.

## MySQL opcional

O suporte MySQL existente foi preservado. Para usá-lo, defina `LIVRARIA_DB_DRIVER=mysql` e configure `LIVRARIA_DB_HOST`, `LIVRARIA_DB_PORT`, `LIVRARIA_DB_NAME`, `LIVRARIA_DB_USER` e `LIVRARIA_DB_PASSWORD`. O modo padrão continua sendo SQLite local.

## Segurança e escopo

- O SQLite fica fora do diretório público.
- Senhas e segredos das contas demonstrativas são armazenados com hash.
- O projeto mantém as proteções existentes de sessão, CSRF, permissões e armazenamento privado de PDFs.
- O carrinho/compra é apenas uma simulação: não há PIX, cartão, gateway, cobrança nem processamento financeiro.
- Para publicar futuramente, será necessário revisar configurações e remover credenciais demonstrativas.

## Autor

**Igor Oliveira** · [GitHub](https://github.com/IgorOliveira334)
