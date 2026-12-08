<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/bd.class.php';
require_once __DIR__ . '/../config/api-config.php';
require_once __DIR__ . '/../config/imagem.php';

// Publicar ou editar produto é ação administrativa.
exigirAdmin();

/**
 * Tamanho máximo aceito do arquivo enviado pelo navegador.
 *
 * A foto é compactada antes de ir para o banco (config/imagem.php), então o
 * envio pode ser bem maior que o que fica gravado.
 */
const PRODUTO_IMAGEM_ENVIO_MAX = 20 * 1024 * 1024; // 20 MB

/**
 * Informa se o produto já tem uma foto gravada no banco.
 *
 * Usado na edição: a foto só é obrigatória quando o produto ainda não tem
 * nenhuma, porque o formulário de edição pode manter a imagem atual.
 */
function produtoTemFoto(int $id): bool
{
    try {
        $pdo = Banco::conectar();
        $stmt = $pdo->prepare(
            'SELECT fileFoto IS NOT NULL AND OCTET_LENGTH(fileFoto) > 0 FROM produtos WHERE id = ?'
        );
        $stmt->execute([$id]);
        $temFoto = (bool) $stmt->fetchColumn();
        Banco::desconectar();

        return $temFoto;
    } catch (PDOException $e) {
        error_log('Pequiá/produto: ' . $e->getMessage());

        return false;
    }
}

/**
 * Encerra a requisição com uma página de erro legível, sem stack trace.
 */
function produtoErro(string $mensagem, string $voltar): void
{
    http_response_code(400);
    header('Content-Type: text/html; charset=UTF-8');

    $mensagem = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');
    $voltar = htmlspecialchars($voltar, ENT_QUOTES, 'UTF-8');

    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Pequiá</title>
</head>
<body class="p-4">
    <div class="alert alert-warning" role="alert">
        <h4 class="alert-heading">Não foi possível salvar o produto</h4>
        <p>{$mensagem}</p>
        <hr>
        <a class="btn btn-primary" href="{$voltar}">Voltar</a>
    </div>
</body>
</html>
HTML;

    exit;
}

/**
 * Valida a imagem enviada e devolve os bytes que serão gravados no banco.
 * Devolve null quando o formulário veio sem imagem (edição sem troca de foto).
 */
function produtoImagemProcessada(string $voltar): ?string
{
    if (!isset($_FILES['imagem']) || !is_array($_FILES['imagem'])) {
        return null;
    }

    $arquivo = $_FILES['imagem'];
    $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($erro === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($erro !== UPLOAD_ERR_OK) {
        $motivos = [
            UPLOAD_ERR_INI_SIZE => 'A imagem é maior do que o servidor aceita (' . ini_get('upload_max_filesize') . ').',
            UPLOAD_ERR_FORM_SIZE => 'A imagem é maior do que o formulário permite.',
            UPLOAD_ERR_PARTIAL => 'O envio da imagem foi interrompido. Tente novamente.',
            UPLOAD_ERR_NO_TMP_DIR => 'A pasta temporária do PHP não existe.',
            UPLOAD_ERR_CANT_WRITE => 'O servidor não conseguiu gravar a imagem temporária.',
            UPLOAD_ERR_EXTENSION => 'O envio da imagem foi bloqueado pelo PHP.',
        ];

        produtoErro($motivos[$erro] ?? 'Falha desconhecida no envio da imagem.', $voltar);
    }

    $tamanho = (int) ($arquivo['size'] ?? 0);

    if ($tamanho <= 0) {
        produtoErro('A imagem enviada está vazia.', $voltar);
    }

    if ($tamanho > PRODUTO_IMAGEM_ENVIO_MAX) {
        produtoErro(
            'A imagem tem ' . number_format($tamanho / 1048576, 1, ',', '.') . ' MB e o envio aceita até '
            . number_format(PRODUTO_IMAGEM_ENVIO_MAX / 1048576, 0, ',', '.') . ' MB.',
            $voltar
        );
    }

    if (!is_uploaded_file($arquivo['tmp_name'])) {
        produtoErro('Envio de imagem inválido.', $voltar);
    }

    // getimagesize faz parte do núcleo do PHP (não depende da extensão GD).
    $info = @getimagesize($arquivo['tmp_name']);

    if ($info === false) {
        produtoErro('O arquivo enviado não é uma imagem válida.', $voltar);
    }

    $bruto = file_get_contents($arquivo['tmp_name']);

    if ($bruto === false || $bruto === '') {
        produtoErro('Não foi possível ler a imagem enviada.', $voltar);
    }

    // Já é um JPEG pequeno o bastante: grava como veio, sem recompressão.
    if (
        ($info[2] ?? 0) === IMAGETYPE_JPEG
        && strlen($bruto) <= IMAGEM_ALVO_BYTES
        && max((int) $info[0], (int) $info[1]) <= IMAGEM_LADO_MAX
    ) {
        return $bruto;
    }

    // Sem GD não há como reduzir: aceita o original, mas só até 8 MB.
    if (!extension_loaded('gd')) {
        if (strlen($bruto) > 8 * 1024 * 1024) {
            produtoErro(
                'A imagem tem ' . number_format(strlen($bruto) / 1048576, 1, ',', '.')
                . ' MB e o servidor está sem a extensão GD para reduzi-la. Envie uma foto menor que 8 MB.',
                $voltar
            );
        }

        return $bruto;
    }

    try {
        $compactada = imagemCompactar($bruto, $arquivo['tmp_name']);
    } catch (RuntimeException $e) {
        error_log('Pequiá/imagem: ' . $e->getMessage());

        produtoErro('Não foi possível processar a imagem enviada.', $voltar);
    }

    return $compactada['bytes'];
}

$id_produto = (int) ($_GET['id_produto'] ?? 0);
$temEdicao = (int) ($_GET['temEdicao'] ?? 0);

$voltar = $temEdicao === 1 && $id_produto > 0
    ? urlProjeto('pages/produto-editar.php') . '?id=' . $id_produto
    : urlProjeto('pages/produtos-modulo.php');

$imagemBytes = produtoImagemProcessada($voltar);

$produto = trim((string) ($_POST['produto'] ?? ''));
$precoInformado = trim((string) ($_POST['precovenda'] ?? ''));
$preco_venda = 0.0;
$subtitulo = trim((string) ($_POST['subtitulo'] ?? ''));
$descricao = trim((string) ($_POST['descricao'] ?? ''));
$tag1 = (string) ($_POST['tag1'] ?? '');
$tag2 = (string) ($_POST['tag2'] ?? '');
$tag3 = (string) ($_POST['tag3'] ?? '');
$tag4 = (string) ($_POST['tag4'] ?? '');
$tag5 = (string) ($_POST['tag5'] ?? '');

$usuarioLogado = usuarioAtual();
$usuario_id = (int) $usuarioLogado['id'];

if ($produto === '') {
    produtoErro('Informe o nome do produto.', $voltar);
}

$precoNormalizado = str_replace(',', '.', $precoInformado);

if ($precoInformado === '' || !is_numeric($precoNormalizado)) {
    produtoErro('Informe o preço do produto.', $voltar);
}

$preco_venda = (float) $precoNormalizado;

if ($preco_venda < 0) {
    produtoErro('O preço do produto não pode ser negativo.', $voltar);
}

if ($temEdicao === 1 && $id_produto <= 0) {
    produtoErro('Produto inválido para edição.', $voltar);
}

// Publicar exige foto; editar só exige quando o produto ainda não tem uma.
if ($imagemBytes === null && ($temEdicao === 0 || !produtoTemFoto($id_produto))) {
    produtoErro('Envie uma foto do produto.', $voltar);
}

// Nada nesta requisição altera a sessão: grava agora e libera a sessão. Assim,
// se o banco cair no meio, o PHP não tenta gravar a sessão numa conexão morta.
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$pdo = Banco::conectar();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    if ($temEdicao === 1) {
        $sql = "UPDATE produtos SET
                    titulo = :titulo,
                    subtitulo = :subtitulo,
                    localFoto = :localFoto,
                    descricao = :descricao,
                    tag1 = :tag1,
                    tag2 = :tag2,
                    tag3 = :tag3,
                    tag4 = :tag4,
                    tag5 = :tag5,
                    id_usuario_publicacao = :id_usuario,
                    data_publicacao = :data_publicacao,
                    preco_venda = :preco_venda";

        // A foto só é trocada se uma nova imagem foi enviada.
        if ($imagemBytes !== null) {
            $sql .= ", fileFoto = :fileFoto";
        }

        $sql .= " WHERE id = :id_produto";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':titulo', $produto);
        $stmt->bindParam(':subtitulo', $subtitulo);
        $stmt->bindValue(':localFoto', '');
        $stmt->bindParam(':descricao', $descricao);
        $stmt->bindParam(':tag1', $tag1);
        $stmt->bindParam(':tag2', $tag2);
        $stmt->bindParam(':tag3', $tag3);
        $stmt->bindParam(':tag4', $tag4);
        $stmt->bindParam(':tag5', $tag5);
        $stmt->bindParam(':id_usuario', $usuario_id, PDO::PARAM_INT);
        $stmt->bindValue(':data_publicacao', date('Y-m-d H:i:s'));
        $stmt->bindParam(':preco_venda', $preco_venda);
        $stmt->bindParam(':id_produto', $id_produto, PDO::PARAM_INT);
    } else {
        $sql = "INSERT INTO produtos (
                    titulo, subtitulo, localFoto, descricao, tag1, tag2, tag3, tag4, tag5,
                    id_usuario_publicacao, data_publicacao, preco_venda, fileFoto
                ) VALUES (
                    :titulo, :subtitulo, :localFoto, :descricao, :tag1, :tag2, :tag3, :tag4, :tag5,
                    :id_usuario, :data_publicacao, :preco_venda, :fileFoto
                )";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':titulo', $produto);
        $stmt->bindParam(':subtitulo', $subtitulo);
        $stmt->bindValue(':localFoto', '');
        $stmt->bindParam(':descricao', $descricao);
        $stmt->bindParam(':tag1', $tag1);
        $stmt->bindParam(':tag2', $tag2);
        $stmt->bindParam(':tag3', $tag3);
        $stmt->bindParam(':tag4', $tag4);
        $stmt->bindParam(':tag5', $tag5);
        $stmt->bindParam(':id_usuario', $usuario_id, PDO::PARAM_INT);
        $stmt->bindValue(':data_publicacao', date('Y-m-d H:i:s'));
        $stmt->bindParam(':preco_venda', $preco_venda);

        if ($imagemBytes === null) {
            $stmt->bindValue(':fileFoto', null, PDO::PARAM_NULL);
        }
    }

    if ($imagemBytes !== null) {
        $stmt->bindParam(':fileFoto', $imagemBytes, PDO::PARAM_LOB);
    }

    $stmt->execute();

    Banco::desconectar();

    irPara(urlProjeto('pages/produtos-modulo.php'));
} catch (PDOException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    Banco::desconectar();

    error_log('Pequiá/salvar produto: ' . $e->getMessage());

    $codigo = $e->errorInfo[1] ?? 0;

    if ($codigo === 1153 || $codigo === 2006 || str_contains($e->getMessage(), 'max_allowed_packet')) {
        produtoErro(
            'A imagem é grande demais para o banco de dados. Tente enviar a foto novamente.',
            $voltar
        );
    }

    produtoErro('Não foi possível salvar o produto. Tente novamente.', $voltar);
}
