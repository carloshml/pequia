-- Recado do vendedor, exibido ao cliente em compra-detalhe.
--
-- Em bancos que já têm a coluna o migrate.php reconhece o erro de coluna
-- duplicada e marca a migração como aplicada.

ALTER TABLE `vendas` ADD COLUMN `observacao_vendedor` TEXT NULL AFTER `descricao`;
