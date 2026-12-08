# Pequiá

Micro sistema de vendas de artesanato: catálogo, carrinho, pedidos e um painel
administrativo para produtos, usuários e vendas.

## Requisitos

- PHP 8.2 ou superior (com `pdo_mysql`, `mbstring`; GD/EXIF são opcionais e só
  afetam a compactação de fotos);
- MySQL 8 ou MariaDB 10.4+;
- Apache com `mod_rewrite` e `AllowOverride All` (o projeto usa `.htaccess`).

O front-end usa **Bootstrap 5.3.3** local (`assets/bootstrap-5.3.3-dist`), com
o tema Start Bootstrap Freelancer por cima. jQuery 3.5.1 continua carregado
porque o código da aplicação ainda usa `$` para AJAX e seletores — o Bootstrap
5 não depende dele.

No XAMPP, a pasta do projeto fica em `htdocs/pequia` e o endereço é
`http://localhost/pequia/`.

## Como rodar

1. Copie o modelo de configuração e ajuste as credenciais:

   ```bash
   cp .env.example .env
   ```

2. Crie a estrutura do banco. Em banco novo, importe `config/tables.sql`
   (cria o banco `pequia`, as tabelas e o usuário de exemplo). Para um banco
   que já existe, pule esta etapa.

3. Aplique as migrações pendentes:

   ```bash
   php bin/migrate.php
   ```

4. Acesse `http://localhost/pequia/`.

O usuário do seed (`config/tables.sql`) é `carlos` / `12345` — troque a senha
em qualquer ambiente que não seja de estudo.

### Variáveis do `.env`

| Variável | Padrão | Uso |
|---|---|---|
| `DB_HOST` | `localhost` | host do MySQL/MariaDB |
| `DB_NAME` | `pequia` | nome do banco |
| `DB_USER` | `root` | usuário |
| `DB_PASSWORD` | vazio | senha |

O `.env` fica fora do Git e é bloqueado pelo `.htaccess`. O carregamento é
feito por `config/env.php`, sem dependências externas.

## Estrutura

```text
pequia/
├── bin/migrate.php        aplica migrations/*.sql
├── config/                bootstrap, sessão/CSRF, banco, imagens, schema base
├── controllers/           endpoints HTTP (inclui os controllers que renderizam HTML)
├── dao/                   acesso a dados
├── migrations/            alterações de schema versionadas
├── modal/                 modelos (Venda, VendaItem, Usuario, Produto)
├── pages/                 telas
├── assets/                CSS (Bootstrap 5.3.3 + tema), JS, Font Awesome
├── index.php              entrada pública
└── .htaccess              proteção de arquivos internos
```

## Banco e migrações

- **banco novo**: importe `config/tables.sql` (estrutura + seed);
- **qualquer ambiente**: `php bin/migrate.php` aplica o que faltar.

Cada arquivo de `migrations/` roda uma única vez; o controle fica na tabela
`schema_migrations`. O nome segue `AAAAMMDD_NNNN_descricao.sql`. Migrações
atuais:

| Arquivo | O que faz |
|---|---|
| `20261208_0001_cria_tabela_sessoes.sql` | cria `sessoes` (sessões PHP no banco) |
| `20261208_0002_amplia_usuarios_senha.sql` | leva `usuarios.senha` a `VARCHAR(255)` |
| `20261208_0003_adiciona_vendas_observacao_vendedor.sql` | cria `vendas.observacao_vendedor` |
| `20261208_0004_adiciona_usuarios_precisa_trocar_senha.sql` | cria `usuarios.precisa_trocar_senha` |

O runner reconhece estruturas que já existem (coluna, índice ou tabela criados
à mão) e marca a migração como aplicada. Nenhuma requisição altera schema:
`CREATE TABLE` e `ALTER TABLE` vivem só em `migrations/`.

## Autenticação e acesso

A sessão do PHP é persistida na tabela `sessoes` (migração `0001`). O login
vive em `$_SESSION['usuario']` e é sempre conferido **no servidor**, antes de a
página gerar qualquer saída.

Cada entrada (página ou controller) começa assim:

```php
require_once __DIR__ . '/../config/auth.php';

exigirAdmin();        // páginas
exigirAdmin(true);    // endpoints AJAX (responde 401/403 em JSON)
exigirLogin();        // qualquer usuário autenticado
```

| Acesso | Quem entra | Onde |
|---|---|---|
| público | visitante | `index.php`, `pages/loja.php`, `pages/detalhe-produto.php`, `pages/login-cliente.php` |
| autenticado | cliente ou administrador | carrinho (`venda-finalizar`), `compra-listar`, `compra-detalhe` |
| administrador | `tipo = ADMINISTRADOR` | `home`, produtos, usuários e vendas |

Regras aplicadas junto com a sessão:

- login só por `POST`, com token CSRF — a senha nunca vai na URL;
- login gera um ID de sessão novo (`session_regenerate_id`), contra fixação de sessão;
- sessão ociosa por mais de 1 hora é descartada, e a linha é apagada após 2 horas;
- o cookie usa `HttpOnly` + `SameSite=Lax` e `session.use_strict_mode`;
- login, exclusão de usuário, status de venda e observação do vendedor só
  aceitam `POST` com o token CSRF da sessão (`csrfProteger()`); sem token a
  resposta é 403;
- cadastro público sempre cria `CLIENTE` — só um administrador autenticado escolhe o perfil;
- `compra-detalhe` só mostra a compra do próprio cliente;
- ao excluir um usuário, as sessões dele são apagadas;
- conta com troca de senha pendente é levada a `pages/trocar-senha.php` e não
  acessa as demais páginas até definir a nova senha;
- o `localStorage` não autoriza mais nada: o menu usa `window.USUARIO_SESSAO`,
  preenchido pelo servidor em `sessionJs()`.

## Senhas

As senhas são gravadas com `password_hash()` (bcrypt) e conferidas com
`password_verify()`. Contas antigas com MD5 continuam entrando: no primeiro
login o hash é regravado em bcrypt (`UsuariosDAO::atualizarHashSenha()`), sem
pedir nada ao usuário.

MD5 tem 32 caracteres e a coluna `usuarios.senha` nasceu como `VARCHAR(35)`,
tamanho em que um hash bcrypt (60) seria truncado. A migração `0002` leva a
coluna para `VARCHAR(255)`.

O administrador pode exigir a troca no próximo login pelo botão **Forçar troca
de senha** em `pages/usuarios-modulo.php`. A flag `precisa_trocar_senha` derruba
as sessões abertas do usuário; depois do login, ele só acessa a tela de troca
até gravar a nova senha.

Na mesma tela o administrador altera o **tipo** do usuário (CLIENTE ou
ADMINISTRADOR), mas não pode remover o próprio acesso de administrador.

## CSRF

Os POSTs de login, exclusão de usuário, status de venda e observação do
vendedor enviam `csrf_token`, comparado no servidor com `hash_equals()`:

- formulários HTML usam `csrfCampo()`;
- AJAX envia `sessaoAtual().csrfToken` (exposto por `sessionJs()`);
- `csrfProteger()` responde 403 e registra a tentativa no log quando o token
  falta ou não confere.

## Arquivos protegidos

O `.htaccess` da raiz bloqueia `.git`, `.env`, `config/`, `dao/`, `modal/`,
`migrations/` e `bin/`, além de `*.sql`, `*.env`, `*.log`, `*.ini` e `*.lock`.
Isso é uma rede de segurança: a solução definitiva é o document root apontar
para `public/`.

## Próximos passos (dívidas conhecidas)

- **document root em `public/`**: tira `config/`, `dao/` e `migrations/` de
  baixo do webroot de vez;
- **Composer + PSR-4**: autoload e namespaces no lugar dos `require_once`
  relativos (e `modal/` pode virar `Model`);
- **views fora dos controllers**: `vendas-controller.php` hoje renderiza HTML;
  o ideal é controller devolvendo dados e `views/` cuidando do markup;
- **CSRF em todos os POSTs**: cadastro, edição de usuário e carrinho ainda não
  exigem token;
- **CORS**: `config/api-config.php` responde `Access-Control-Allow-Origin: *`
  em endpoints administrativos e deveria sair;
- **remover jQuery**: o Bootstrap 5 não exige mais; falta trocar os `$` de AJAX
  e seletores por `fetch`/DOM nativo;
- **testes**: PHPUnit para os fluxos críticos (login, CSRF, carrinho, venda).
