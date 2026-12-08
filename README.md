# [Estudos]

Pequia 

Micro sistemas de Vendas

## Autenticação e acesso

A sessão do PHP é persistida no banco (tabela `sessoes`, criada automaticamente
na primeira requisição — veja `config/sessoes.sql`). O login vive em
`$_SESSION['usuario']` e é sempre conferido **no servidor**, antes de a página
gerar qualquer saída.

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
- login, exclusão de usuário e status de venda só aceitam `POST` com o token
  CSRF da sessão (`csrfProteger()`); sem token a resposta é 403;
- cadastro público sempre cria `CLIENTE` — só um administrador autenticado escolhe o perfil;
- `compra-detalhe` só mostra a compra do próprio cliente;
- ao excluir um usuário, as sessões dele são apagadas;
- o `localStorage` não autoriza mais nada: o menu usa `window.USUARIO_SESSAO`,
  preenchido pelo servidor em `sessionJs()`.

Usuário do seed (`config/tables.sql`): `carlos` / `12345`.

## Senhas

As senhas são gravadas com `password_hash()` (bcrypt) e conferidas com
`password_verify()`. Contas antigas com MD5 continuam entrando: no primeiro
login o hash é regravado em bcrypt (`UsuariosDAO::atualizarHashSenha()`), sem
pedir nada ao usuário.

MD5 tem 32 caracteres e a coluna `usuarios.senha` nasceu como `VARCHAR(35)`,
tamanho em que um hash bcrypt (60) seria truncado. A coluna agora é
`VARCHAR(255)`: `garantirSenhaHash()` (`config/migracoes.php`) confere e faz o
`ALTER` sozinho, e `config/migracao-senha.sql` traz a mesma instrução para
rodar à mão em produção.

## CSRF

Os POSTs de login, exclusão de usuário e status de venda enviam `csrf_token`,
comparado no servidor com `hash_equals()`:

- formulários HTML usam `csrfCampo()`;
- AJAX envia `sessaoAtual().csrfToken` (exposto por `sessionJs()`);
- `csrfProteger()` responde 403 e registra a tentativa no log quando o token
  falta ou não confere.
