<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/bd.class.php';
require_once __DIR__ . '/../config/api-config.php';
require_once __DIR__ . '/../modal/venda_item.php';
require_once __DIR__ . '/../modal/venda.php';

// Fechar a compra exige usuário autenticado (a cesta vive na sessão).
exigirLogin();

$usuario = usuarioAtual();
$id_usuario_logado = (int) $usuario['id'];

$observacao_venda = isset($_POST['observacao_venda']) && is_string($_POST['observacao_venda'])
    ? trim($_POST['observacao_venda'])
    : '';

$retorno = $_SESSION['vendas'] ?? null;

$vendas = [];
if (is_string($retorno) && $retorno !== '') {
    $vendas = unserialize($retorno, ['allowed_classes' => [VendaItem::class]]);
    if (!is_array($vendas)) {
        $vendas = [];
    }
}

// Produto que virou rascunho (preço zero) não entra no fechamento da compra.
if (!usuarioEhAdmin()) {
    $vendas = array_values(array_filter($vendas, static function ($item) {
        return $item instanceof VendaItem && (float) $item->preco_venda > 0;
    }));
    $_SESSION['vendas'] = serialize($vendas);
}

$vl_total_venda = 0.0;

foreach ($vendas as $vendaItem) {
    if ($vendaItem instanceof VendaItem) {
        $vl_total_venda += (float) $vendaItem->vl_total;
    }
}

// Cesta vazia: nada a finalizar.
if (count($vendas) === 0) {
    irPara(urlProjeto('pages/loja.php'));
}

$pdo = Banco::conectar();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    $pdo->beginTransaction();

    // salvando a venda
    $sql = "INSERT INTO vendas( id_cliente,  descricao ,  data_criacao , vl_total , fechada, status )
            VALUES (?, ?, ?, ?, false, 'ABERTA')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $id_usuario_logado,
        $observacao_venda,
        date('Y-m-d H:i:s'),
        $vl_total_venda,
    ]);

    $id_venda = (int) $pdo->lastInsertId();

    // salvando os itens
    $sqlItem = "INSERT INTO vendas_itens( id_venda,  quantidade ,  id_produto , vl_total  ) VALUES (?, ?, ?, ?)";
    $stmtItem = $pdo->prepare($sqlItem);

    foreach ($vendas as $vendaItem) {
        if (!$vendaItem instanceof VendaItem) {
            continue;
        }

        $stmtItem->execute([
            $id_venda,
            (int) $vendaItem->quantidade,
            (int) $vendaItem->id_produto,
            (float) $vendaItem->vl_total,
        ]);
    }

    $pdo->commit();

    unset($_SESSION['vendas']);

    irPara(urlProjeto('pages/loja.php') . '?mesangem=sucessoCompra');
} catch (PDOException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Pequiá/finalizar venda: ' . $e->getMessage());
    echo 'Não foi possível finalizar a compra. Tente novamente.';
} finally {
    Banco::desconectar();
}
