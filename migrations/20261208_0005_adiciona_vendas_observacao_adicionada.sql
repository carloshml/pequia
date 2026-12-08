ALTER TABLE vendas
    ADD COLUMN observacao_adicionada TINYINT(1) NOT NULL DEFAULT 0 AFTER observacao_vendedor;

UPDATE vendas
SET observacao_adicionada = 1
WHERE observacao_vendedor IS NOT NULL
  AND TRIM(observacao_vendedor) <> '';
