<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/bd.class.php';
require_once __DIR__ . '/../modal/venda_item.php';

// Só um usuário autenticado mexe na cesta.
if (usuarioAtual() === null) {
    irPara(urlProjeto('pages/detalhe-produto.php') . '?error=1');
}

$id_produto = isset($_GET['id_produto']) && is_string($_GET['id_produto']) ? $_GET['id_produto'] : '';
$nome_produto = isset($_GET['nome_produto']) && is_string($_GET['nome_produto']) ? $_GET['nome_produto'] : '';
$quantidade = (int) ($_POST['quantidade'] ?? 0);

// O preço vem do banco, não da URL: além de evitar adulteração, impede que um
// produto com preço zero (rascunho) entre na cesta de um cliente.
$precoBanco = null;

try {
    $pdo = Banco::conectar();
    $stmt = $pdo->prepare('SELECT preco_venda FROM produtos WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id_produto]);
    $precoBanco = $stmt->fetchColumn();
    Banco::desconectar();
} catch (PDOException $e) {
    error_log('Pequiá/carrinho: ' . $e->getMessage());
}

$ehAdmin = isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'ADMINISTRADOR';

if ($precoBanco === false || $precoBanco === null || (!$ehAdmin && (float) $precoBanco <= 0)) {
    irPara(urlProjeto('pages/loja.php'));
}

$preco_venda = (float) $precoBanco;

$com_abrir_compra = 0;
if (!empty($_GET['com_abrir_compra']) && (int) $_GET['com_abrir_compra'] > 0) {
    $com_abrir_compra = (int) $_GET['com_abrir_compra'];
}

$ir_para = 0;
if (!empty($_GET['ir_para']) && (int) $_GET['ir_para'] > 0) {
    $ir_para = (int) $_GET['ir_para'];
}

$retorno = $_SESSION['vendas'] ?? null;

$vendas = [];
if (is_string($retorno) && $retorno !== '') {
    $vendas = unserialize($retorno, ['allowed_classes' => [VendaItem::class]]);
    if (!is_array($vendas)) {
        $vendas = [];
    }
}

$adicionaNovoProduto = true;

foreach ($vendas as $vendaItem) {
    if (!$vendaItem instanceof VendaItem) {
        continue;
    }

    if ((string) $vendaItem->id_produto === (string) $id_produto) {
        $vendaItem->quantidade = (int) $vendaItem->quantidade + $quantidade;
        $vendaItem->vl_total = $preco_venda * (int) $vendaItem->quantidade;
        $adicionaNovoProduto = false;
    }
}

if ($adicionaNovoProduto && $quantidade > 0) {
    $vendas_item = new VendaItem();
    $vendas_item->id_produto = $id_produto;
    $vendas_item->quantidade = $quantidade;
    $vendas_item->titulo = $nome_produto;
    $vendas_item->preco_venda = $preco_venda;
    $vendas_item->vl_total = $preco_venda * $quantidade;
    $vendas[] = $vendas_item;
}

// Ao diminuir a quantidade até zero, o item sai da cesta.
$vendas = array_values(array_filter($vendas, static function ($item) {
    return $item instanceof VendaItem && (int) $item->quantidade > 0;
}));

$_SESSION['vendas'] = serialize($vendas);

if ($ir_para > 0) {
    irPara(urlProjeto('pages/venda-finalizar.php'));
}

irPara(urlProjeto('pages/detalhe-produto.php')
    . '?id_produto=' . urlencode((string) $id_produto)
    . '&nome_produto=' . urlencode($nome_produto)
    . '&com_abrir_compra=' . $com_abrir_compra
    . '&adicionado=1');
