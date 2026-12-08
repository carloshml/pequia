<?php
require_once __DIR__ . '/../config/bd.class.php';
require_once __DIR__ . '/../config/api-config.php';
require_once __DIR__ . '/../dao/venda-dao.php';
require_once __DIR__ . '/../dao/venda-item-dao.php';
require_once __DIR__ . '/../modal/venda.php';
require_once __DIR__ . '/../modal/venda_item.php';


class VendaController
{

    public function byid($id)
    {
        $vendaDAO = new VendaDAO();
        $venda = $vendaDAO->buscarVendaPorId((int) $id);

        if ($venda === null) {
            http_response_code(404);
            echo '<div class="alert alert-warning m-4">Venda não encontrada.</div>';
            return;
        }

        $this->renderVenda($venda, true);
    }

    /**
     * Detalhe de uma compra do próprio cliente (não deixa ver a compra de outro).
     */
    public function byidDoCliente($id, $clienteId)
    {
        $vendaDAO = new VendaDAO();
        $venda = $vendaDAO->buscarVendaPorId((int) $id);

        if ($venda === null || (int) $venda->id_cliente !== (int) $clienteId) {
            http_response_code(403);
            echo '<div class="alert alert-warning m-4">Compra não encontrada para este usuário.</div>';
            return;
        }

        // Abrir a compra marca a observação como vista: a bolinha da lista some.
        $vendaDAO->marcarObservacaoComoVista((int) $venda->id, (int) $clienteId);
        $venda->observacao_adicionada = 0;

        $this->renderVenda($venda, false);
    }

    private function renderVenda(Venda $venda, bool $admin = false)
    {
        $vendaItemDAO = new VendaItemDAO();
        $itens = $vendaItemDAO->buscarItensDaVenda((int) $venda->id);
        $observacaoVendedor = trim((string) ($venda->observacao_vendedor ?? ''));

        $status = (string) $venda->status;
        $badgeClass = match ($status) {
            'ABERTA' => 'bg-warning',
            'FECHADA' => 'bg-primary',
            'CANCELADA' => 'bg-danger',
            default => 'bg-secondary'
        };

        echo '<div class="container my-4">';
        echo '  <div class="card shadow-sm">';
        echo '    <div class="card-body">';
        echo '      <h4 class="card-title text-primary">Detalhes</h4>';
        echo '      <p><strong>Cliente:</strong> ' . htmlspecialchars((string) $venda->nome_cliente) . '</p>';
        echo '      <p><strong>Status:</strong> <span class="badge ' . $badgeClass . '">' . htmlspecialchars($status) . '</span>';
        if (mb_strlen($observacaoVendedor) > 0) {
            echo ' <span class="badge bg-info text-dark ms-1" title="O vendedor deixou uma observação nesta compra"><i class="fas fa-comment-dots me-1"></i>Observação</span>';
        }
        echo '</p>';
        echo '      <p><strong>Telefone:</strong> ' . htmlspecialchars((string) $venda->cliente_telefone) . '</p>';
        $enderecoEntrega = trim((string) ($venda->cliente_endereco ?? ''));
        echo '      <p><strong>Endereço de entrega:</strong> ' . htmlspecialchars($enderecoEntrega !== '' ? $enderecoEntrega : '—') . '</p>';
        echo '      <p><strong>Data da Compra:</strong> ' . date('d/m/Y', strtotime((string) $venda->data_criacao)) . '</p>';
        echo '      <p><strong>Valor Total:</strong> R$ ' . number_format((float) $venda->vl_total, 2, ',', '.') . '</p>';
        echo '      <div class="mb-3">';
        echo '        <label for="descricao">Observação do cliente:</label>';
        echo '        <textarea class="form-control" id="descricao" rows="3" readonly>' . htmlspecialchars((string) $venda->descricao) . '</textarea>';
        echo '      </div>';
        echo '    </div>';
        echo '  </div>';

        if ($admin) {
            echo '<form method="post" action="../controllers/venda-atualizar-observacao.php">';
            echo csrfCampo();
            echo '  <input type="hidden" name="venda_id" value="' . (int) $venda->id . '">';
            echo '  <div class="card mt-4">';
            echo '    <div class="card-body">';
            echo '      <h5 class="card-title">Observação do vendedor</h5>';
            echo '      <textarea class="form-control" name="observacao_vendedor" rows="3" maxlength="2000" placeholder="Escreva uma observação para o cliente" aria-label="Observação do vendedor">' . htmlspecialchars($observacaoVendedor) . '</textarea>';
            echo '      <div class="d-flex justify-content-between align-items-center mt-3">';
            echo '        <small class="text-muted">O cliente vê esta observação em Minhas Compras.</small>';
            echo '        <button type="submit" class="btn btn-primary">Salvar observação</button>';
            echo '      </div>';
            echo '    </div>';
            echo '  </div>';
            echo '</form>';
        } elseif ($observacaoVendedor !== '') {
            echo '  <div class="card mt-4">';
            echo '    <div class="card-body">';
            echo '      <h5 class="card-title">Observação do vendedor</h5>';
            echo '      <textarea class="form-control" rows="3" readonly aria-label="Observação do vendedor">' . htmlspecialchars($observacaoVendedor) . '</textarea>';
            echo '    </div>';
            echo '  </div>';
        } else {
            echo '  <div class="card mt-4">';
            echo '    <div class="card-body">';
            echo '      <h5 class="card-title">Observação do vendedor</h5>';
            echo '      <p class="text-muted mb-0">O vendedor ainda não deixou observação.</p>';
            echo '    </div>';
            echo '  </div>';
        }

        echo '  <div class="card mt-4">';
        echo '    <div class="card-body">';
        echo '      <h5 class="card-title">Itens da Venda</h5>';
        echo '      <table class="table table-bordered table-hover">';
        echo '        <thead class="thead-light">';
        echo '          <tr>';
        echo '            <th>Produto</th>';
        echo '            <th>Quantidade</th>';
        echo '            <th>Total</th>';
        echo '          </tr>';
        echo '        </thead>';
        echo '        <tbody>';

        foreach ($itens as $item) {
            echo '          <tr>';
            echo '            <td>' . htmlspecialchars((string) $item['produto_nome']) . '</td>';
            echo '            <td>' . (int) $item['quantidade'] . '</td>';
            echo '            <td>R$ ' . number_format((float) $item['vl_total'], 2, ',', '.') . '</td>';
            echo '          </tr>';
        }

        echo '        </tbody>';
        echo '        <tfoot>';
        echo '          <tr>';
        echo '            <th colspan="2" class="text-end">Total Geral:</th>';
        echo '            <th>R$ ' . number_format((float) $venda->vl_total, 2, ',', '.') . '</th>';
        echo '          </tr>';
        echo '        </tfoot>';
        echo '      </table>';
        echo '    </div>';
        echo '  </div>';
        echo '</div>';
    }


    public function buscarVendas(int $pagina = 1, int $porPagina = 8)
    {
        $vendaDAO = new VendaDAO();
        $total = $vendaDAO->contarVendas();
        $paginas = max(1, (int) ceil($total / $porPagina));
        $pagina = min(max(1, $pagina), $paginas);
        $vendas = $vendaDAO->buscarVendas($porPagina, ($pagina - 1) * $porPagina);
        echo '<div class="container mt-4">';
        echo '<table class="table table-bordered table-hover">';
        echo '  <thead class="thead-dark">';
        echo '    <tr>';
        echo '      <th>Status</th>';
        echo '      <th>Cliente</th>';
        echo '      <th>Data da Compra</th>';
        echo '      <th>Total</th>';
        echo '      <th class="text-end">Detalhes</th>';
        echo '    </tr>';
        echo '  </thead>';
        echo '  <tbody>';

        foreach ($vendas as $venda) {
            $this->renderResumoVenda($venda);
        }

        echo '  </tbody>';
        echo '</table>';
        echo '</div>';
        $this->renderPaginacaoVendas($pagina, $paginas);
    }

    private function renderPaginacaoVendas(int $pagina, int $paginas): void
    {
        if ($paginas <= 1) {
            return;
        }

        $link = function (int $numero, string $rotulo, bool $ativo, bool $desabilitado): string {
            $classes = 'page-item' . ($ativo ? ' active' : '') . ($desabilitado ? ' disabled' : '');

            if ($desabilitado || $ativo) {
                return '<li class="' . $classes . '"><span class="page-link">' . $rotulo . '</span></li>';
            }

            return '<li class="' . $classes . '"><a class="page-link" href="?pagina=' . $numero . '">'
                . $rotulo . '</a></li>';
        };

        echo '<nav class="mt-3" aria-label="Paginação de vendas">';
        echo '<ul class="pagination pagination-sm justify-content-center mb-0">';
        echo $link($pagina - 1, '&laquo;', false, $pagina <= 1);

        for ($numero = 1; $numero <= $paginas; $numero++) {
            echo $link($numero, (string) $numero, $numero === $pagina, false);
        }

        echo $link($pagina + 1, '&raquo;', false, $pagina >= $paginas);
        echo '</ul>';
        echo '</nav>';
    }


    private function renderResumoVenda(Venda $venda)
    {
        $status = (string) $venda->status;
        $badgeClass = match ($status) {
            'ABERTA' => 'bg-warning',
            'FECHADA' => 'bg-primary',
            'CANCELADA' => 'bg-danger',
            default => 'bg-secondary'
        };

        echo '<tr>';
        echo '  <td><span class="badge ' . $badgeClass . '">' . htmlspecialchars($status) . '</span>';
        if (!empty($venda->observacao_adicionada)) {
            echo ' <span class="d-inline-block rounded-circle bg-danger ms-1" style="width: 9px; height: 9px; vertical-align: middle;" role="img" aria-label="Nova observação" title="Nova observação"></span>';
        }
        echo '</td>';
        echo '  <td>' . htmlspecialchars((string) $venda->nome_cliente) . '</td>';
        echo '  <td>' . date('d/m/Y', strtotime((string) $venda->data_criacao)) . '</td>';
        echo '  <td>R$ ' . number_format((float) $venda->vl_total, 2, ',', '.') . '</td>';
        echo '  <td class="text-end">';
        echo '    <a href="venda-detalhe.php?venda_id=' . (int) $venda->id . '" class="btn btn-sm btn-outline-primary">';
        echo '      <i class="far fa-eye"></i> Ver';
        echo '    </a>';
        echo '  </td>';
        echo '</tr>';
    }

    private function renderResumoCompra(Venda $venda)
    {
        $status = (string) $venda->status;
        $badgeClass = match ($status) {
            'ABERTA' => 'bg-warning',
            'FECHADA' => 'bg-primary',
            'CANCELADA' => 'bg-danger',
            default => 'bg-secondary'
        };

        echo '<tr>';
        echo '  <td><span class="badge ' . $badgeClass . '">' . htmlspecialchars($status) . '</span>';
        if (!empty($venda->observacao_adicionada)) {
            echo ' <span class="d-inline-block rounded-circle bg-danger ms-1" style="width: 9px; height: 9px; vertical-align: middle;" role="img" aria-label="Nova observação" title="Nova observação"></span>';
        }
        echo '</td>';
        echo '  <td>' . htmlspecialchars((string) $venda->nome_cliente) . '</td>';
        echo '  <td>' . date('d/m/Y', strtotime((string) $venda->data_criacao)) . '</td>';
        echo '  <td>R$ ' . number_format((float) $venda->vl_total, 2, ',', '.') . '</td>';
        echo '  <td class="text-end">';
        echo '    <a href="compra-detalhe.php?venda_id=' . (int) $venda->id . '" class="btn btn-sm btn-outline-primary">';
        echo '      <i class="far fa-eye"></i> Ver';
        echo '    </a>';
        echo '  </td>';
        echo '</tr>';
    }


    public function buscarVendaPorIdCliente($id_usuario_logado)
    {
        $vendaDAO = new VendaDAO();
        $vendas = $vendaDAO->buscarVendaPorIdCliente((int) $id_usuario_logado);
        echo '<div class="container mt-4">';
        echo '<table class="table table-bordered table-hover">';
        echo '  <thead class="thead-dark">';
        echo '    <tr>';
        echo '      <th>Status</th>';
        echo '      <th>Cliente</th>';
        echo '      <th>Data da Compra</th>';
        echo '      <th>Total</th>';
        echo '      <th class="text-end">Detalhes</th>';
        echo '    </tr>';
        echo '  </thead>';
        echo '  <tbody>';

        foreach ($vendas as $venda) {
            $this->renderResumoCompra($venda);
        }

        echo '  </tbody>';
        echo '</table>';
        echo '</div>';
    }

}
