-- Pequiá — observação do vendedor na venda.
--
-- A tela de venda-detalhe (administrador) grava um recado para o cliente, que
-- aparece em compra-detalhe. O mesmo ajuste é feito automaticamente por
-- garantirObservacaoVendedor() (config/migracoes.php); esta versão serve para
-- rodar à mão em produção, onde a aplicação não deve ter permissão de ALTER.

ALTER TABLE `vendas` ADD COLUMN `observacao_vendedor` TEXT NULL AFTER `descricao`;
