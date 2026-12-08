<?php
/**
 * Pequiá — migrações de estrutura necessárias em tempo de execução.
 *
 * A coluna usuarios.senha nasceu como VARCHAR(35), tamanho que só cabia num
 * hash MD5 (32 caracteres). Hash de password_hash() tem 60 caracteres (bcrypt)
 * ou mais (argon2), então a coluna precisa ser alargada antes de gravar.
 *
 * garantirSenhaHash() faz essa conferência e o ALTER sozinha, uma vez por
 * requisição, e devolve false quando o banco não pôde ser preparado — nesse
 * caso quem grava senha deve abortar, para nunca salvar um hash truncado.
 *
 * A mesma instrução está em config/migracao-senha.sql, para rodar à mão
 * quando o banco estiver num servidor de produção.
 */

require_once __DIR__ . '/bd.class.php';

/** Tamanho de usuarios.senha que comporta qualquer hash do password_hash(). */
const SENHA_HASH_TAMANHO = 255;

/**
 * Garante que usuarios.senha aceite um hash moderno (>= 255 caracteres).
 *
 * @return bool true se a coluna comporta o hash; false se não foi possível
 */
function garantirSenhaHash(): bool
{
    static $resultado = null;

    if (is_bool($resultado)) {
        return $resultado;
    }

    try {
        $pdo = Banco::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->query(
            "SELECT CHARACTER_MAXIMUM_LENGTH
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'usuarios'
                AND COLUMN_NAME = 'senha'"
        );

        $tamanho = $stmt->fetchColumn();

        if ($tamanho === false || $tamanho === null) {
            error_log('Pequiá/migração: coluna usuarios.senha não encontrada.');

            return $resultado = false;
        }

        $tamanho = (int) $tamanho;

        if ($tamanho < SENHA_HASH_TAMANHO) {
            $pdo->exec('ALTER TABLE usuarios MODIFY senha VARCHAR(255) NOT NULL');
            error_log('Pequiá/migração: usuarios.senha ampliada de ' . $tamanho . ' para ' . SENHA_HASH_TAMANHO . '.');
        }

        return $resultado = true;
    } catch (Throwable $e) {
        error_log('Pequiá/migração senha: ' . $e->getMessage());

        return $resultado = false;
    }
}

/**
 * Garante a coluna vendas.observacao_vendedor (texto do vendedor na venda).
 *
 * Bancos criados antes deste recurso não têm a coluna; o ALTER é feito uma vez
 * por requisição. A mesma instrução está em config/migracao-venda.sql.
 */
function garantirObservacaoVendedor(): bool
{
    static $resultado = null;

    if (is_bool($resultado)) {
        return $resultado;
    }

    try {
        $pdo = Banco::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->query(
            "SELECT COUNT(*)
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'vendas'
                AND COLUMN_NAME = 'observacao_vendedor'"
        );

        if ((int) $stmt->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE vendas ADD COLUMN observacao_vendedor TEXT NULL AFTER descricao');
            error_log('Pequiá/migração: coluna vendas.observacao_vendedor criada.');
        }

        return $resultado = true;
    } catch (Throwable $e) {
        error_log('Pequiá/migração observação do vendedor: ' . $e->getMessage());

        return $resultado = false;
    }
}
