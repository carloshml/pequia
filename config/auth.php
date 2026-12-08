<?php
/**
 * Pequiá — autenticação e sessão.
 *
 * A sessão do PHP é persistida no banco de dados (tabela `sessoes`) por meio de
 * um SessionHandlerInterface próprio. O usuário autenticado fica em
 * $_SESSION['usuario'].
 *
 * Toda decisão de acesso é tomada NO SERVIDOR: as páginas e os controllers
 * chamam exigirLogin() ou exigirAdmin() antes de produzir qualquer saída. O
 * localStorage do navegador não é mais usado para autorizar nada.
 *
 * Basta incluir este arquivo no topo de cada entrada (página ou controller):
 *
 *     require_once __DIR__ . '/../config/auth.php';
 *     exigirAdmin();                 // ou exigirLogin()
 *     exigirAdmin(true);             // idem, mas responde JSON (endpoints AJAX)
 */

require_once __DIR__ . '/bd.class.php';

/** Nome do cookie de sessão. */
const SESSAO_NOME = 'PEQUIASESSID';

/** Tempo máximo sem atividade (segundos) antes de exigir novo login. */
const SESSAO_IDLE_MAX = 3600;

/** Tempo máximo de vida de uma sessão no banco (segundos). */
const SESSAO_GC_MAXLIFE = 7200;

/** Tipos de usuário aceitos. */
const SESSAO_TIPOS = ['ADMINISTRADOR', 'CLIENTE'];

/**
 * Grava as sessões na tabela `sessoes` (id, usuário, dados, último acesso).
 */
final class SessaoBanco implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private const TABELA = 'sessoes';

    private static ?SessaoBanco $instancia = null;

    private PDO $pdo;

    /** Usuário dono da sessão atual (coluna usuario_id). */
    private ?int $usuarioId = null;

    private function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        // Erros de sessão não podem passar em silêncio: sem sessão ninguém entra.
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public static function registrar(): self
    {
        if (self::$instancia instanceof self) {
            return self::$instancia;
        }

        $instancia = new self(Banco::conectar());
        session_set_save_handler($instancia, true);

        self::$instancia = $instancia;

        return $instancia;
    }

    public static function instancia(): ?self
    {
        return self::$instancia;
    }

    /**
     * Liga a sessão atual ao usuário autenticado (permite auditoria e
     * encerramento de sessões ao excluir um usuário).
     */
    public function vincularUsuario(?int $usuarioId): void
    {
        $this->usuarioId = $usuarioId;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        try {
            $stmt = $this->pdo->prepare(
                'UPDATE ' . self::TABELA . ' SET usuario_id = ? WHERE id = ?'
            );
            $stmt->execute([$usuarioId, session_id()]);
        } catch (Throwable $e) {
            error_log('Pequiá/sessão (vincular): ' . $e->getMessage());
        }
    }

    public function desvincularUsuario(): void
    {
        $this->vincularUsuario(null);
    }

    public function open($savePath, $sessionName): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read($id): string|false
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT dados, usuario_id, ultimo_acesso FROM ' . self::TABELA . ' WHERE id = ? LIMIT 1'
            );
            $stmt->execute([$id]);
            $linha = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$linha) {
                return '';
            }

            if ((int) $linha['ultimo_acesso'] < time() - SESSAO_GC_MAXLIFE) {
                $this->destroy($id);

                return '';
            }

            $this->usuarioId = $linha['usuario_id'] !== null ? (int) $linha['usuario_id'] : null;

            $dados = base64_decode((string) $linha['dados'], true);

            return $dados === false ? '' : $dados;
        } catch (Throwable $e) {
            error_log('Pequiá/sessão (read): ' . $e->getMessage());

            return '';
        }
    }

    public function write($id, $data): bool
    {
        try {
            $sql = 'INSERT INTO ' . self::TABELA . ' (id, usuario_id, dados, ultimo_acesso, ip, user_agent)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        usuario_id = VALUES(usuario_id),
                        dados = VALUES(dados),
                        ultimo_acesso = VALUES(ultimo_acesso),
                        ip = VALUES(ip),
                        user_agent = VALUES(user_agent)';

            $stmt = $this->pdo->prepare($sql);

            return $stmt->execute([
                $id,
                $this->usuarioId,
                base64_encode((string) $data),
                time(),
                $this->ip(),
                $this->userAgent(),
            ]);
        } catch (Throwable $e) {
            error_log('Pequiá/sessão (write): ' . $e->getMessage());

            return false;
        }
    }

    public function destroy($id): bool
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM ' . self::TABELA . ' WHERE id = ?');

            return $stmt->execute([$id]);
        } catch (Throwable $e) {
            error_log('Pequiá/sessão (destroy): ' . $e->getMessage());

            return false;
        }
    }

    public function gc($maxLifetime): int|false
    {
        try {
            $limite = time() - max(60, (int) $maxLifetime);
            $stmt = $this->pdo->prepare('DELETE FROM ' . self::TABELA . ' WHERE ultimo_acesso < ?');
            $stmt->execute([$limite]);

            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('Pequiá/sessão (gc): ' . $e->getMessage());

            return false;
        }
    }

    /**
     * session.use_strict_mode: só aceita um ID que já exista no banco.
     */
    public function validateId($id): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT ultimo_acesso FROM ' . self::TABELA . ' WHERE id = ? LIMIT 1'
            );
            $stmt->execute([$id]);
            $acesso = $stmt->fetchColumn();

            if ($acesso === false) {
                return false;
            }

            if ((int) $acesso < time() - SESSAO_GC_MAXLIFE) {
                $this->destroy($id);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            error_log('Pequiá/sessão (validateId): ' . $e->getMessage());

            return false;
        }
    }

    public function updateTimestamp($id, $data): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE ' . self::TABELA . ' SET ultimo_acesso = ? WHERE id = ?'
            );
            $stmt->execute([time(), $id]);

            if ($stmt->rowCount() === 0 && $data !== '') {
                // A linha ainda não existe (primeiro acesso): cria agora.
                return $this->write($id, $data);
            }

            return true;
        } catch (Throwable $e) {
            error_log('Pequiá/sessão (updateTimestamp): ' . $e->getMessage());

            return false;
        }
    }

    private function ip(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        return $ip === '' ? null : substr($ip, 0, 45);
    }

    private function userAgent(): ?string
    {
        $agente = $_SERVER['HTTP_USER_AGENT'] ?? '';

        return $agente === '' ? null : substr($agente, 0, 255);
    }
}

/**
 * Inicia a sessão (uma única vez por requisição).
 */
function iniciarSessao(): void
{
    static $iniciada = false;

    if ($iniciada || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $iniciada = true;

    if (session_status() === PHP_SESSION_DISABLED) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) SESSAO_GC_MAXLIFE);
    ini_set('session.cookie_httponly', '1');

    session_name(SESSAO_NOME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    SessaoBanco::registrar();
    session_start();

    if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        return;
    }

    $ultimoAcesso = $_SESSION['ultimo_acesso'] ?? null;

    if ($ultimoAcesso !== null && (time() - (int) $ultimoAcesso) > SESSAO_IDLE_MAX) {
        // Sessão ociosa demais: descarta o login e a cesta.
        limparSessao();

        return;
    }

    $_SESSION['ultimo_acesso'] = time();
}

/**
 * Remove os dados da sessão atual e troca o ID (mantém a sessão ativa).
 */
function limparSessao(): void
{
    iniciarSessao();

    foreach (array_keys($_SESSION) as $chave) {
        unset($_SESSION[$chave]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Usuário autenticado na requisição, ou null.
 *
 * @return array{id:int,nome:string,login:string,email:string,tipo:string}|null
 */
function usuarioAtual(): ?array
{
    iniciarSessao();

    $usuario = $_SESSION['usuario'] ?? null;

    if (!is_array($usuario) || empty($usuario['id'])) {
        return null;
    }

    return $usuario;
}

function usuarioEhAdmin(): bool
{
    $usuario = usuarioAtual();

    return $usuario !== null && ($usuario['tipo'] ?? '') === 'ADMINISTRADOR';
}

function usuarioEhCliente(): bool
{
    $usuario = usuarioAtual();

    return $usuario !== null && ($usuario['tipo'] ?? '') === 'CLIENTE';
}

/**
 * Normaliza o tipo vindo do banco (o código antigo gravava "ADMINISTADOR").
 */
function normalizarTipo(?string $tipo): string
{
    $tipo = strtoupper(trim((string) $tipo));

    return in_array($tipo, SESSAO_TIPOS, true) ? $tipo : 'CLIENTE';
}

/**
 * Registra o login: novo ID de sessão (contra fixação) e dados do usuário.
 *
 * @param array{id:int|string,nome?:string,login?:string,email?:string,tipo?:string,precisa_trocar_senha?:mixed} $usuario
 */
function registrarLogin(array $usuario): void
{
    iniciarSessao();

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $dados = [
        'id'    => (int) $usuario['id'],
        'nome'  => (string) ($usuario['nome'] ?? ''),
        'login' => (string) ($usuario['login'] ?? ''),
        'email' => (string) ($usuario['email'] ?? ''),
        'tipo'  => normalizarTipo($usuario['tipo'] ?? null),
        'precisa_trocar_senha' => !empty($usuario['precisa_trocar_senha']),
    ];

    $_SESSION['usuario'] = $dados;

    // Chaves antigas, mantidas porque o restante do código ainda as usa.
    $_SESSION['id_usuario'] = $dados['id'];
    $_SESSION['nome_usuario'] = $dados['nome'];
    $_SESSION['usuario_nome'] = $dados['nome'];
    $_SESSION['email_usuario'] = $dados['email'];
    $_SESSION['tipo'] = $dados['tipo'];

    $_SESSION['autenticado_em'] = time();
    $_SESSION['ultimo_acesso'] = time();

    SessaoBanco::instancia()?->vincularUsuario($dados['id']);
}

/**
 * Encerra a sessão de verdade: apaga a linha no banco e o cookie.
 */
function finalizarSessao(): void
{
    iniciarSessao();

    SessaoBanco::instancia()?->desvincularUsuario();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $parametros['path'] ?: '/',
            'domain'   => $parametros['domain'] ?? '',
            'secure'   => (bool) ($parametros['secure'] ?? false),
            'httponly' => (bool) ($parametros['httponly'] ?? true),
            'samesite' => $parametros['samesite'] ?? 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Caminho web da raiz do projeto (ex.: "/pequia", ou "" na raiz do host).
 */
function raizWeb(): string
{
    static $raiz = null;

    if ($raiz !== null) {
        return $raiz;
    }

    $raiz = '';
    $raizFs = realpath(dirname(__DIR__));
    $script = $_SERVER['SCRIPT_FILENAME'] ?? '';

    if ($raizFs === false || $script === '') {
        return $raiz;
    }

    $scriptReal = realpath($script);
    $scriptReal = $scriptReal === false ? $script : $scriptReal;

    $raizFs = str_replace('\\', '/', $raizFs);
    $scriptReal = str_replace('\\', '/', $scriptReal);
    $nomeScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');

    if (stripos($scriptReal, $raizFs . '/') !== 0) {
        $raiz = rtrim(str_replace('\\', '/', dirname($nomeScript)), '/');

        return $raiz;
    }

    $relativo = substr($scriptReal, strlen($raizFs) + 1);

    if ($relativo !== '' && strcasecmp(substr($nomeScript, -strlen($relativo)), $relativo) === 0) {
        $raiz = rtrim(substr($nomeScript, 0, strlen($nomeScript) - strlen($relativo)), '/');
    } else {
        $raiz = rtrim(str_replace('\\', '/', dirname($nomeScript)), '/');
    }

    return $raiz;
}

/**
 * URL absoluta (a partir da raiz do host) para um caminho do projeto.
 */
function urlProjeto(string $caminho = ''): string
{
    $caminho = ltrim($caminho, '/');

    return raizWeb() . '/' . $caminho;
}

function irPara(string $url): void
{
    if (!headers_sent()) {
        header('Location: ' . $url);
    }

    exit;
}

/**
 * Bloqueia a requisição: JSON para endpoints, redirecionamento para páginas.
 */
function negarAcesso(bool $json, int $codigo, string $mensagem): void
{
    if ($json) {
        if (!headers_sent()) {
            http_response_code($codigo);
            header('Content-Type: application/json; charset=UTF-8');
        }

        echo json_encode(
            ['autenticado' => false, 'erro' => $mensagem],
            JSON_UNESCAPED_UNICODE
        );

        exit;
    }

    irPara(urlProjeto('index.php') . '?erro=' . ($codigo === 403 ? '2' : '1'));
}

/* =========================================================================
 * CSRF
 * -------------------------------------------------------------------------
 * Todo POST que muda estado envia um token ligado à sessão. O token é
 * comparado no servidor com hash_equals(); sem ele, a requisição é recusada
 * com 403. Para os formulários HTML use csrfCampo(); para AJAX, envie
 * sessaoAtual().csrfToken (exposto por sessionJs()) no corpo do POST.
 * ========================================================================= */

/** Nome do campo (e da chave na sessão) que guarda o token CSRF. */
const CSRF_CAMPO = 'csrf_token';

/**
 * Token CSRF da sessão atual, criado na primeira chamada.
 */
function csrfToken(): string
{
    iniciarSessao();

    $token = $_SESSION[CSRF_CAMPO] ?? null;

    if (!is_string($token) || strlen($token) < 32) {
        $token = bin2hex(random_bytes(32));
        $_SESSION[CSRF_CAMPO] = $token;
    }

    return $token;
}

/**
 * Campo oculto com o token, para inserir dentro de um <form>.
 */
function csrfCampo(): string
{
    return '<input type="hidden" name="' . CSRF_CAMPO . '" value="'
        . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Confere, em tempo constante, se o token recebido é o da sessão.
 */
function csrfValido(?string $token): bool
{
    iniciarSessao();

    $esperado = $_SESSION[CSRF_CAMPO] ?? null;

    return is_string($esperado)
        && $esperado !== ''
        && is_string($token)
        && $token !== ''
        && hash_equals($esperado, $token);
}

/**
 * Recusa a requisição quando falta o token CSRF (ou ele não confere).
 *
 * @param bool $json true para endpoints AJAX (resposta JSON), false para
 *                   formulários HTML (página de erro)
 */
function csrfProteger(bool $json = true): void
{
    $token = $_POST[CSRF_CAMPO] ?? null;

    if (csrfValido(is_string($token) ? $token : null)) {
        return;
    }

    error_log(
        'Pequiá/CSRF: token ausente ou inválido em '
        . ($_SERVER['REQUEST_METHOD'] ?? '?') . ' ' . ($_SERVER['REQUEST_URI'] ?? '?')
    );

    if (!headers_sent()) {
        // 403 (e não 419, usado por alguns frameworks): o Apache troca
        // códigos que não conhece por 500, o que pareceria erro do servidor.
        http_response_code(403);
    }

    if ($json) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(
            [
                'ok'     => false,
                'erro'   => 'Sessão expirada ou formulário inválido. Recarregue a página e tente de novo.',
            ],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }

    header('Content-Type: text/html; charset=UTF-8');
    $inicio = htmlspecialchars(urlProjeto('index.php'), ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="pt-br"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Sessão expirada</title></head><body style="font-family:sans-serif;max-width:40rem;margin:4rem auto;padding:0 1rem;">'
        . '<h1>Sessão expirada</h1>'
        . '<p>O formulário enviado não é mais válido. Recarregue a página e tente novamente.</p>'
        . '<p><a href="' . $inicio . '">Voltar ao início</a></p>'
        . '</body></html>';
    exit;
}

/**
 * O usuário logado precisa definir outra senha?
 */
function trocaSenhaPendente(): bool
{
    $usuario = usuarioAtual();

    return $usuario !== null && !empty($usuario['precisa_trocar_senha']);
}

/**
 * Enquanto a troca estiver pendente, manda o usuário para a tela de troca.
 *
 * A própria tela e o logout passam; endpoints AJAX recebem 403 em JSON.
 */
function bloquearTrocaSenhaPendente(bool $json = false): void
{
    if (!trocaSenhaPendente()) {
        return;
    }

    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));

    if (in_array($script, ['trocar-senha.php', 'sair.php'], true)) {
        return;
    }

    if ($json) {
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
        }

        echo json_encode(
            ['autenticado' => false, 'erro' => 'Troque a senha para continuar.'],
            JSON_UNESCAPED_UNICODE
        );

        exit;
    }

    irPara(urlProjeto('pages/trocar-senha.php'));
}

/**
 * Exige um usuário autenticado (cliente ou administrador).
 */
function exigirLogin(bool $json = false): void
{
    if (usuarioAtual() === null) {
        negarAcesso($json, 401, 'Faça login para continuar.');
    }

    bloquearTrocaSenhaPendente($json);
}

/**
 * Exige um usuário autenticado com perfil ADMINISTRADOR.
 */
function exigirAdmin(bool $json = false): void
{
    $usuario = usuarioAtual();

    if ($usuario === null) {
        negarAcesso($json, 401, 'Faça login para continuar.');
    }

    bloquearTrocaSenhaPendente($json);

    if (($usuario['tipo'] ?? '') !== 'ADMINISTRADOR') {
        negarAcesso($json, 403, 'Acesso restrito a administradores.');
    }
}

/**
 * Script com os dados da sessão para o JavaScript (menu e logout).
 */
function sessionJs(): string
{
    $usuario = usuarioAtual();

    $dados = [
        'autenticado' => $usuario !== null,
        'id'          => $usuario['id'] ?? null,
        'nome'        => $usuario['nome'] ?? null,
        'login'       => $usuario['login'] ?? null,
        'email'       => $usuario['email'] ?? null,
        'tipo'        => $usuario['tipo'] ?? null,
        'precisa_trocar_senha' => !empty($usuario['precisa_trocar_senha']),
        'sairUrl'     => urlProjeto('controllers/sair.php'),
        'csrfToken'   => csrfToken(),
    ];

    $json = json_encode(
        $dados,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    );

    return '<script>window.USUARIO_SESSAO = ' . $json . ';</script>';
}

iniciarSessao();
