<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../dao/venda-dao.php';

// Alterar o status de uma venda é ação administrativa.
exigirAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $venda_id = (int) ($_POST['venda_id'] ?? 0);
    $novo_status = (string) ($_POST['status'] ?? '');

    if (!in_array($novo_status, ['ABERTA', 'FECHADA', 'CANCELADA'], true)) {
        $novo_status = 'ABERTA';
    }

    if ($venda_id > 0) {
        $venda_dao = new VendaDAO();
        $venda_dao->fecharVenda($venda_id, $novo_status);
    }

    irPara(urlProjeto('pages/venda-detalhe.php') . '?venda_id=' . $venda_id);
}
