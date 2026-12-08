<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../modal/usuario.php';
require_once __DIR__ . '/../dao/usuario-dao.php';

// A própria tela de troca é liberada por bloquearTrocaSenhaPendente().
exigirLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo 'Use POST para trocar a senha.';
    exit;
}

csrfProteger(false);

$usuario = usuarioAtual();

$senhaAtual = (string) ($_POST['senha_atual'] ?? '');
$senhaNova = (string) ($_POST['senha_nova'] ?? '');
$senhaNova2 = (string) ($_POST['senha_nova2'] ?? '');

$url = urlProjeto('pages/trocar-senha.php');

if (mb_strlen($senhaNova) < 6) {
    irPara($url . '?erro=3');
}

if ($senhaNova !== $senhaNova2) {
    irPara($url . '?erro=2');
}

$usuarioDao = new UsuariosDAO();

if (!$usuarioDao->senhaConfereDoUsuario((int) $usuario['id'], $senhaAtual)) {
    irPara($url . '?erro=1');
}

if (!$usuarioDao->alterarSenha((int) $usuario['id'], $senhaNova)) {
    irPara($url . '?erro=4');
}

$_SESSION['usuario']['precisa_trocar_senha'] = false;

irPara($url . '?ok=1');
