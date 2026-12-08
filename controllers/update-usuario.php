<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/bd.class.php';

// Atualizar usuários é ação administrativa.
exigirAdmin(true);

header('Content-Type: application/json');

if (empty($_POST)) {
    http_response_code(400);
    echo json_encode(['valido' => false, 'msg' => 'Nada para atualizar.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$nome = trim((string) ($_POST['nome'] ?? ''));
$endereco = trim((string) ($_POST['endereco'] ?? ''));
$telefone = trim((string) ($_POST['telefone'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$sexo = (string) ($_POST['sexo'] ?? '');
$login = trim((string) ($_POST['login'] ?? ''));
$tipo = strtoupper(trim((string) ($_POST['tipo'] ?? '')));

$erros = [
    'nome' => '',
    'endereco' => '',
    'telefone' => '',
    'email' => '',
    'sexo' => '',
    'login' => '',
    'tipo' => '',
];

$valido = true;

if ($id <= 0) {
    $erros['nome'] = 'Impossível atualizar sem o ID.';
    $valido = false;
}

if ($nome === '') {
    $erros['nome'] = 'Por favor digite o nome!';
    $valido = false;
}

if ($email === '') {
    $erros['email'] = 'Por favor digite o email!';
    $valido = false;
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros['email'] = 'Por favor digite um email válido!';
    $valido = false;
}

if ($endereco === '') {
    $erros['endereco'] = 'Por favor digite o endereço!';
    $valido = false;
}

if ($telefone === '') {
    $erros['telefone'] = 'Por favor digite o telefone!';
    $valido = false;
}

if ($sexo === '') {
    $erros['sexo'] = 'Por favor selecione o sexo!';
    $valido = false;
}

if ($login === '') {
    $erros['login'] = 'Por favor preencha o login!';
    $valido = false;
}

if (!in_array($tipo, ['ADMINISTRADOR', 'CLIENTE'], true)) {
    $erros['tipo'] = 'Selecione o tipo de usuário.';
    $valido = false;
}

$usuarioLogado = usuarioAtual();

// Um administrador não pode se rebaixar e ficar sem nenhum acesso.
if ($valido && $usuarioLogado !== null && (int) $usuarioLogado['id'] === $id && $tipo !== 'ADMINISTRADOR') {
    $erros['tipo'] = 'Você não pode remover seu próprio acesso de administrador.';
    $valido = false;
}

if (!$valido) {
    echo json_encode(['valido' => false, 'erros' => $erros], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = Banco::conectar();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmtTipo = $pdo->prepare('SELECT tipo FROM usuarios WHERE id = ?');
    $stmtTipo->execute([$id]);
    $tipoAnterior = (string) $stmtTipo->fetchColumn();

    $sql = 'UPDATE usuarios SET nome = ?, endereco = ?, telefone = ?, email = ?, sexo = ?, login = ?, tipo = ? WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nome, $endereco, $telefone, $email, $sexo, $login, $tipo, $id]);

    // Mudança de perfil encerra as sessões: o usuário entra de novo com o novo papel.
    if ($tipoAnterior !== '' && $tipoAnterior !== $tipo) {
        $pdo->prepare('DELETE FROM sessoes WHERE usuario_id = ?')->execute([$id]);
    }

    Banco::desconectar();

    echo json_encode(['valido' => true, 'msg' => 'Dados atualizados com sucesso!'], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    Banco::desconectar();

    error_log('Pequiá/atualizar usuário: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['valido' => false, 'msg' => 'Erro ao atualizar. Tente novamente.'], JSON_UNESCAPED_UNICODE);
}
