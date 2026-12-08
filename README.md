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

- login gera um ID de sessão novo (`session_regenerate_id`), contra fixação de sessão;
- sessão ociosa por mais de 1 hora é descartada, e a linha é apagada após 2 horas;
- o cookie usa `HttpOnly` + `SameSite=Lax` e `session.use_strict_mode`;
- cadastro público sempre cria `CLIENTE` — só um administrador autenticado escolhe o perfil;
- `compra-detalhe` só mostra a compra do próprio cliente;
- ao excluir um usuário, as sessões dele são apagadas;
- o `localStorage` não autoriza mais nada: o menu usa `window.USUARIO_SESSAO`,
  preenchido pelo servidor em `sessionJs()`.

Usuário do seed (`config/tables.sql`): `carlos` / `12345`.

> A senha ainda é gravada em MD5 e a coluna `usuarios.senha` está como
> `VARCHAR(35)` neste banco — para migrar para `password_hash` é preciso
> alargar a coluna (`ALTER TABLE usuarios MODIFY senha VARCHAR(255)`) antes,
> senão o hash é truncado e o login para de funcionar.
