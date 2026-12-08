<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../dao/venda-dao.php';

// Escrever a observação é ação do vendedor (administrador).
exigirAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo 'Use POST para salvar a observação.';
    exit;
}

csrfProteger(false);

$venda_id = (int) ($_POST['venda_id'] ?? 0);
$observacao = trim((string) ($_POST['observacao_vendedor'] ?? ''));

if ($venda_id <= 0) {
    irPara(urlProjeto('pages/venda-listar.php'));
}

// A coluna é TEXT, mas o recado deve continuar curto.
if (mb_strlen($observacao) > 2000) {
    $observacao = mb_substr($observacao, 0, 2000);
}

$venda_dao = new VendaDAO();
$salvou = $venda_dao->salvarObservacaoVendedor($venda_id, $observacao);

irPara(
    urlProjeto('pages/venda-detalhe.php')
    . '?venda_id=' . $venda_id
    . '&observacao=' . ($salvou ? '1' : '0')
);
