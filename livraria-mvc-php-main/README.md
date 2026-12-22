# Livraria Universal

A **Livraria Universal** é uma aplicação web desenvolvida em PHP com banco de dados MySQL. O projeto reúne páginas de catálogo, conta de usuário e funcionalidades relacionadas à administração de uma livraria.

A organização do código utiliza diretórios separados para Controller, DAO e Model, seguindo uma divisão de responsabilidades inspirada no padrão MVC.

## Funcionalidades presentes na estrutura

- **Catálogo:** apresentação e consulta de livros, com dados como título, descrição, preço e informações relacionadas.
- **Usuários:** páginas de cadastro e login.
- **Autores:** cadastro e relacionamento entre autores e livros.
- **Compras:** registro de compras vinculado a livros e usuários.
- **Carrinho:** página dedicada ao fluxo de carrinho.
- **Administração:** diretório e páginas voltados à área administrativa.
- **Banco de dados:** script SQL para criação das tabelas e inserção de livros e autores de demonstração.

> A presença de uma página ou estrutura no repositório não significa que o sistema esteja pronto para operação comercial. Revise os fluxos e as regras de negócio antes de utilizá-lo em produção.

## Tecnologias

| Tecnologia | Aplicação no projeto |
| --- | --- |
| PHP | Lógica executada no servidor |
| MySQL | Persistência relacional |
| PDO | Comunicação entre PHP e banco de dados |
| HTML | Estrutura das páginas |
| JavaScript | Interações no navegador |
| Tailwind CSS | Estilização da interface |

## Organização dos diretórios

| Caminho | Responsabilidade |
| --- | --- |
| `admin/` | Páginas da área administrativa |
| `assets/` | Recursos estáticos |
| `Controller/` | Fluxos e controle da aplicação |
| `DAO/` | Acesso e operações no banco de dados |
| `Model/` | Modelos e regras relacionadas aos dados |
| `component/` | Componentes reutilizáveis da interface |
| `database_setup.sql` | Criação das tabelas e dados de catálogo |
| `scripts/create_admin.php` | Criação segura do primeiro administrador via CLI |

## Requisitos

- PHP 8.2 ou superior com suporte a PDO, PDO MySQL e Fileinfo.
- MySQL ou MariaDB.

## Como executar localmente

1. Clone o repositório:

   ```bash
   git clone https://github.com/IgorOliveira334/Livraria-Universal.git
   ```

2. Acesse a pasta que contém a aplicação:

   ```bash
   cd Livraria-Universal/livraria-mvc-php-main
   ```

3. Crie o banco de dados e os dados de catálogo:

   ```bash
   mysql -u root -p < database_setup.sql
   ```

4. Configure as cinco variáveis de ambiente usadas por `DAO/Connection.php`. Não coloque credenciais no código nem no Git.

   No PowerShell, para a sessão atual:

   ```powershell
   $env:LIVRARIA_DB_HOST = "127.0.0.1"
   $env:LIVRARIA_DB_PORT = "3306"
   $env:LIVRARIA_DB_NAME = "bookstore"
   $env:LIVRARIA_DB_USER = "seu_usuario_mysql"
   $env:LIVRARIA_DB_PASSWORD = "sua_senha_mysql"
   ```

   No Linux/macOS, exporte as mesmas variáveis no terminal. Em produção, configure-as no gerenciador de segredos do ambiente. A aplicação falha de forma segura se alguma variável obrigatória estiver ausente.

5. Crie o primeiro administrador. No PowerShell, defina as variáveis apenas na sessão atual:

   ```powershell
   $env:LIVRARIA_ADMIN_NAME = "Administrador"
   $env:LIVRARIA_ADMIN_EMAIL = "seu-email@exemplo.com"
   $securePassword = Read-Host "Crie uma senha forte (mínimo 12 caracteres)" -AsSecureString
   $secureSecret = Read-Host "Crie uma chave secreta (mínimo 12 caracteres)" -AsSecureString
   $passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
   $secretPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureSecret)
   try {
       $env:LIVRARIA_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
       $env:LIVRARIA_ADMIN_SECRET = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($secretPointer)
       php .\scripts\create_admin.php
   } finally {
       [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
       [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($secretPointer)
       Remove-Item Env:LIVRARIA_ADMIN_NAME, Env:LIVRARIA_ADMIN_EMAIL, Env:LIVRARIA_ADMIN_PASSWORD, Env:LIVRARIA_ADMIN_SECRET -ErrorAction SilentlyContinue
   }
   ```

   Em Linux/macOS, exporte as mesmas quatro variáveis, execute `php scripts/create_admin.php` e remova-as da sessão ao terminar. Use valores exclusivos, não os reutilize em outros serviços e não os coloque no código ou no histórico do Git.

   O script só funciona via CLI, armazena senha e chave secreta com `password_hash()` e recusa criar outro administrador quando já existe um. A conta pública criada pelo formulário de cadastro continua sem privilégios administrativos.

6. Se a instalação já possuía PDFs enviados antes desta atualização, migre-os para fora da pasta pública:

   ```bash
   php scripts/migrate_private_pdfs.php
   ```

   Faça backup antes da migração. O comando move somente os arquivos referenciados pela tabela `books`. Em instalações novas, pule esta etapa.

7. Garanta que o usuário do PHP tenha permissão de escrita no diretório privado de PDFs (a aplicação o cria automaticamente no primeiro upload). Por padrão, ele fica em `private_uploads/pdfs`, um nível acima do `DOCUMENT_ROOT`. Se seu servidor usar uma estrutura diferente, defina `LIVRARIA_PRIVATE_STORAGE_DIR` com o caminho absoluto do diretório-base privado (a aplicação acrescentará `pdfs`). Use a mesma variável ao executar a migração de PDFs antigos. Esse diretório não deve ser publicado no Git nem exposto por HTTP.

8. Inicie o servidor PHP na pasta da aplicação:

   ```bash
   php -S localhost:8000
   ```

9. Acesse [http://localhost:8000](http://localhost:8000).

## Modelo de dados

O script SQL define tabelas para:

- `users` — usuários e indicador de administrador.
- `authors` — autores.
- `books` — livros, preço, descrição e referências a arquivos.
- `book_author` — relacionamento entre livros e autores.
- `purchases` — compras associadas a usuários e livros.

## Cuidados de segurança

- As credenciais do banco são obtidas exclusivamente do ambiente e não são exibidas em erros para o visitante.
- O preço da compra é consultado no banco pelo servidor; o valor enviado pelo navegador não é utilizado.
- Não existem mais contas de demonstração com senhas em texto puro no script SQL atual.
- Se você já importou a versão antiga do banco e as contas `admin@livraria.com` ou `user@teste.com` ainda forem apenas demonstrações, faça backup e remova essas contas e compras associadas antes de criar seu administrador:

  ```sql
  START TRANSACTION;
  DELETE FROM purchases
  WHERE id_user IN (SELECT id FROM users WHERE email IN ('admin@livraria.com', 'user@teste.com'));
  DELETE FROM users WHERE email IN ('admin@livraria.com', 'user@teste.com');
  COMMIT;
  ```

  Não execute esse trecho se esses endereços já pertencerem a usuários reais. A atualização do arquivo SQL não altera um banco já criado.
- As credenciais antigas de demonstração continuam no histórico Git. Elas eram valores de exemplo; não reutilize esses valores. Se alguma credencial real já foi publicada, troque-a imediatamente e considere a remoção do histórico como uma operação separada.
- Os formulários de login, cadastro, operações administrativas de livros/autores/compras e logout usam tokens CSRF. Faça uma revisão adicional sempre que criar novos formulários que alterem dados.
- Uploads de imagens e PDFs são validados por extensão e MIME; PDFs novos ficam fora da pasta pública e só são entregues pela rota autenticada `download_book.php`, após conferir a compra do usuário.
- Em instalações antigas, execute a migração dos PDFs antes de reabrir a aplicação. O bloqueio em `assets/pdfs/.htaccess` protege o diretório legado em Apache; em outros servidores, configure uma regra equivalente para negar acesso HTTP direto.
- Antes de uma implantação pública, configure HTTPS, cookies de sessão seguros, backups, permissões do diretório privado e monitore os logs. Os testes automatizados não substituem testes manuais no navegador e no ambiente real.

## Objetivo de aprendizagem

O projeto permite praticar desenvolvimento web com PHP, integração com banco relacional, operações CRUD, separação de responsabilidades e construção de páginas para um sistema de livraria.

## Autor

**Igor Oliveira**

- [GitHub](https://github.com/IgorOliveira334)
- [LinkedIn](https://www.linkedin.com/in/igor-oliveira-15b949320/)
- [E-mail](mailto:igor.oliveira7780@gmail.com)
