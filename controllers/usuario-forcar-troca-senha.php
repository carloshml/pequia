<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/bd.class.php';
require_once __DIR__ . '/../dao/usuario-dao.php';

// Forçar a troca de senha é ação administrativa.
exigirAdmin(true);

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['ok' => false, 'erro' => 'Use POST para forçar a troca de senha.']);
    exit;
}

csrfProteger(true);

$id = (int) ($_POST['id'] ?? 0);
$usuario = usuarioAtual();

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'erro' => 'Informe o usuário.']);
    exit;
}

if ($usuario !== null && (int) $usuario['id'] === $id) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'erro' => 'Não é possível forçar a própria troca de senha.']);
    exit;
}

$usuarioDao = new UsuariosDAO();

if (!$usuarioDao->marcarTrocaSenhaObrigatoria($id)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'erro' => 'Não foi possível marcar a troca de senha.']);
    exit;
}

// Encerra as sessões abertas: o usuário volta pelo login e cai na troca.
try {
    $pdo = Banco::conectar();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->prepare('DELETE FROM sessoes WHERE usuario_id = ?');
    $stmt->execute([$id]);
} catch (Throwable $e) {
    error_log('Pequiá/forçar troca de senha (sessões): ' . $e->getMessage());
} finally {
    Banco::desconectar();
}

echo json_encode(['ok' => true]);
