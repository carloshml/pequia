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

        $this->renderVenda($venda);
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

        $this->renderVenda($venda);
    }

    private function renderVenda(Venda $venda)
    {
        $vendaItemDAO = new VendaItemDAO();
        $itens = $vendaItemDAO->buscarItensDaVenda((int) $venda->id);

        $status = (string) $venda->status;
        $badgeClass = match ($status) {
            'ABERTA' => 'badge-warning',
            'FECHADA' => 'badge-primary',
            'CANCELADA' => 'badge-danger',
            default => 'badge-secondary'
        };

        echo '<div class="container my-4">';
        echo '  <div class="card shadow-sm">';
        echo '    <div class="card-body">';
        echo '      <h4 class="card-title text-primary">Detalhes</h4>';
        echo '      <p><strong>Cliente:</strong> ' . htmlspecialchars((string) $venda->nome_cliente) . '</p>';
        echo '      <p><strong>Status:</strong> <span class="badge ' . $badgeClass . '">' . htmlspecialchars($status) . '</span></p>';
        echo '      <p><strong>Telefone:</strong> ' . htmlspecialchars((string) $venda->cliente_telefone) . '</p>';
        echo '      <p><strong>Data da Compra:</strong> ' . date('d/m/Y', strtotime((string) $venda->data_criacao)) . '</p>';
        echo '      <p><strong>Valor Total:</strong> R$ ' . number_format((float) $venda->vl_total, 2, ',', '.') . '</p>';
        echo '      <div class="form-group">';
        echo '        <label for="descricao">Observação do cliente:</label>';
        echo '        <textarea class="form-control" id="descricao" rows="3" readonly>' . htmlspecialchars((string) $venda->descricao) . '</textarea>';
        echo '      </div>';
        echo '    </div>';
        echo '  </div>';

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
        echo '            <th colspan="2" class="text-right">Total Geral:</th>';
        echo '            <th>R$ ' . number_format((float) $venda->vl_total, 2, ',', '.') . '</th>';
        echo '          </tr>';
        echo '        </tfoot>';
        echo '      </table>';
        echo '    </div>';
        echo '  </div>';
        echo '</div>';
    }


    public function buscarVendas()
    {
        $vendaDAO = new VendaDAO();
        $vendas = $vendaDAO->buscarVendas();
        echo '<div class="container mt-4">';
        echo '<table class="table table-bordered table-hover">';
        echo '  <thead class="thead-dark">';
        echo '    <tr>';
        echo '      <th>Status</th>';
        echo '      <th>Cliente</th>';
        echo '      <th>Data da Compra</th>';
        echo '      <th>Total</th>';
        echo '      <th class="text-right">Detalhes</th>';
        echo '    </tr>';
        echo '  </thead>';
        echo '  <tbody>';

        foreach ($vendas as $venda) {
            $this->renderResumoVenda($venda);
        }

        echo '  </tbody>';
        echo '</table>';
        echo '</div>';
    }


    private function renderResumoVenda(Venda $venda)
    {
        $status = (string) $venda->status;
        $badgeClass = match ($status) {
            'ABERTA' => 'badge-warning',
            'FECHADA' => 'badge-primary',
            'CANCELADA' => 'badge-danger',
            default => 'badge-secondary'
        };

        echo '<tr>';
        echo '  <td><span class="badge ' . $badgeClass . '">' . htmlspecialchars($status) . '</span></td>';
        echo '  <td>' . htmlspecialchars((string) $venda->nome_cliente) . '</td>';
        echo '  <td>' . date('d/m/Y', strtotime((string) $venda->data_criacao)) . '</td>';
        echo '  <td>R$ ' . number_format((float) $venda->vl_total, 2, ',', '.') . '</td>';
        echo '  <td class="text-right">';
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
            'ABERTA' => 'badge-warning',
            'FECHADA' => 'badge-primary',
            'CANCELADA' => 'badge-danger',
            default => 'badge-secondary'
        };

        echo '<tr>';
        echo '  <td><span class="badge ' . $badgeClass . '">' . htmlspecialchars($status) . '</span></td>';
        echo '  <td>' . htmlspecialchars((string) $venda->nome_cliente) . '</td>';
        echo '  <td>' . date('d/m/Y', strtotime((string) $venda->data_criacao)) . '</td>';
        echo '  <td>R$ ' . number_format((float) $venda->vl_total, 2, ',', '.') . '</td>';
        echo '  <td class="text-right">';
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
        echo '      <th class="text-right">Detalhes</th>';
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
