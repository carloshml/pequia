<?php

include_once(__DIR__ . '/../config/bd.class.php');
include_once(__DIR__ . '/../config/api-config.php');
include_once(__DIR__ . '/../modal/venda.php');
include_once(__DIR__ . '/../modal/venda_item.php');


class VendaDao
{

    public function numeroTotal()
    {
        try {
            $total = null;
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sql = "SELECT COUNT(id) as total FROM vendas;";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $stmt->bindColumn('total', $total);
            $stmt->fetch(PDO::FETCH_BOUND);
            Banco::desconectar();
            return $total;
        } catch (Exception $e) {
            echo 'Exceção capturada: ' . $e->getMessage() . "\n";
        }
    }

    public function fecharVenda($venda_id, $novo_status)
    {


        try {
            $pdo = Banco::conectar();
            $sql = "UPDATE vendas SET status = :status WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':status', $novo_status);
            $stmt->bindParam(':id', $venda_id);
            $stmt->execute();


        } catch (PDOException $e) {
            echo "Erro ao atualizar status: " . $e->getMessage();
        }

        Banco::desconectar();
    }

    /**
     * @return Venda|null
     */
    public function buscarVendaPorId(int $id): ?Venda
    {
        $pdo = Banco::conectar();
        $sql = "SELECT vendas.id, vendas.id_cliente, usuarios.nome AS nome_cliente,
                   usuarios.telefone AS cliente_telefone, usuarios.endereco AS cliente_endereco,
                   descricao, observacao_vendedor, observacao_adicionada, data_criacao, vl_total, fechada, status
            FROM vendas
            INNER JOIN usuarios ON vendas.id_cliente = usuarios.id
            WHERE vendas.id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        Banco::desconectar();

        if (!$row) {
            return null;
        }

        $venda = new Venda();
        $venda->id = $row['id'];
        $venda->id_cliente = $row['id_cliente'];
        $venda->nome_cliente = $row['nome_cliente'];
        $venda->cliente_telefone = $row['cliente_telefone'];
        $venda->cliente_endereco = $row['cliente_endereco'] ?? '';
        $venda->descricao = $row['descricao'];
        $venda->observacao_vendedor = $row['observacao_vendedor'] ?? null;
        $venda->observacao_adicionada = (int) ($row['observacao_adicionada'] ?? 0);
        $venda->data_criacao = $row['data_criacao'];
        $venda->vl_total = $row['vl_total'];
        $venda->fechada = $row['fechada'];
        $venda->status = $row['status'];

        return $venda;
    }

    /**
     * Grava a observação do vendedor (recado visível para o cliente).
     */
    public function salvarObservacaoVendedor(int $vendaId, string $observacao): bool
    {
        try {
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare(
                'UPDATE vendas SET observacao_vendedor = ?, observacao_adicionada = ? WHERE id = ?'
            );

            return $stmt->execute([$observacao, $observacao !== '' ? 1 : 0, $vendaId]);
        } catch (Throwable $e) {
            error_log('Pequiá/observação do vendedor: ' . $e->getMessage());

            return false;
        } finally {
            Banco::desconectar();
        }
    }

    /**
     * Marca a observação como vista pelo cliente (some a bolinha da lista).
     */
    public function marcarObservacaoComoVista(int $vendaId, int $clienteId): bool
    {
        try {
            $pdo = Banco::conectar();
            $stmt = $pdo->prepare(
                'UPDATE vendas SET observacao_adicionada = 0 WHERE id = ? AND id_cliente = ?'
            );

            return $stmt->execute([$vendaId, $clienteId]);
        } catch (Throwable $e) {
            error_log('Pequiá/observação vista: ' . $e->getMessage());

            return false;
        } finally {
            Banco::desconectar();
        }
    }

    /**
     * @return Venda[]  // array of Venda objects
     */
    public function buscarVendas(int $limite = 8, int $offset = 0): array
    {
        $vendas = [];

        try {
            $pdo = Banco::conectar();
            $sql = "SELECT vendas.id, vendas.id_cliente, usuarios.nome AS nome_cliente, descricao, data_criacao, vl_total, fechada, status, observacao_adicionada
                FROM vendas
                INNER JOIN usuarios ON vendas.id_cliente = usuarios.id
                ORDER BY vendas.id DESC";

            if ($limite > 0) {
                $sql .= ' LIMIT ' . (int) $limite . ' OFFSET ' . max(0, (int) $offset);
            }

            $sql .= ';';
            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $venda = new Venda();
                $venda->id = $row['id'];
                $venda->id_cliente = $row['id_cliente'];
                $venda->nome_cliente = $row['nome_cliente'];
                $venda->descricao = $row['descricao'];
                $venda->data_criacao = $row['data_criacao'];
                $venda->vl_total = $row['vl_total'];
                $venda->fechada = $row['fechada'];
                $venda->status = $row['status'];
                $venda->observacao_adicionada = (int) ($row['observacao_adicionada'] ?? 0);
                $vendas[] = $venda;
            }

        } catch (PDOException $e) {
            print $e->getMessage();
        }

        Banco::desconectar();
        return $vendas;
    }

    public function contarVendas(): int
    {
        try {
            $pdo = Banco::conectar();

            return (int) $pdo->query('SELECT COUNT(*) FROM vendas')->fetchColumn();
        } catch (Throwable $e) {
            error_log('Pequiá/contar vendas: ' . $e->getMessage());

            return 0;
        } finally {
            Banco::desconectar();
        }
    }

    /**
     * @return Venda[]  // array of Venda objects
     */
    public function buscarVendaPorIdCliente(int $cliente_id): array
    {
        $vendas = [];

        try {
            $pdo = Banco::conectar();
            $sql = "SELECT vendas.id, vendas.id_cliente, usuarios.nome AS nome_cliente, descricao, data_criacao, vl_total, fechada, status, observacao_adicionada
                FROM vendas           
                INNER JOIN usuarios ON vendas.id_cliente = usuarios.id
                WHERE vendas.id_cliente = ?
                ORDER BY vendas.id DESC LIMIT 6;";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cliente_id]);

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $venda = new Venda();
                $venda->id = $row['id'];
                $venda->id_cliente = $row['id_cliente'];
                $venda->nome_cliente = $row['nome_cliente'];
                $venda->descricao = $row['descricao'];
                $venda->data_criacao = $row['data_criacao'];
                $venda->vl_total = $row['vl_total'];
                $venda->fechada = $row['fechada'];
                $venda->status = $row['status'];
                $venda->observacao_adicionada = (int) ($row['observacao_adicionada'] ?? 0);
                $vendas[] = $venda;
            }

        } catch (PDOException $e) {
            print $e->getMessage();
        }

        Banco::desconectar();
        return $vendas;
    }
}
?>