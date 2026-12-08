<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/bd.class.php';
require_once __DIR__ . '/../config/api-config.php';

// Excluir usuário é ação administrativa: valida no servidor, não no navegador.
exigirAdmin(true);

header('Content-Type: application/json; charset=UTF-8');

$id = 0;

if (!empty($_GET['id'])) {
    $id = (int) $_GET['id'];
}

$usuarioLogado = usuarioAtual();

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'erro' => 'Informe o usuário que deve ser excluído.']);
    exit;
}

if ($usuarioLogado !== null && (int) $usuarioLogado['id'] === $id) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'erro' => 'Você não pode excluir o próprio usuário.']);
    exit;
}

$pdo = null;

try {
    $pdo = Banco::conectar();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();

    // Encerra as sessões abertas do usuário excluído.
    $stmtSessoes = $pdo->prepare('DELETE FROM sessoes WHERE usuario_id = ?');
    $stmtSessoes->execute([$id]);

    $q = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
    $q->execute([$id]);
    $removidos = $q->rowCount();

    $pdo->commit();

    echo json_encode(['ok' => $removidos > 0]);
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Pequiá/excluir usuário: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'erro' => 'Não foi possível excluir o usuário.']);
} finally {
    Banco::desconectar();
}
