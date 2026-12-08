-- MD5 tem 32 caracteres e cabia em VARCHAR(35); hash de password_hash()
-- (bcrypt = 60) precisa de espaço. MODIFY é idempotente: rodar de novo não
-- altera nada.

ALTER TABLE `usuarios` MODIFY `senha` VARCHAR(255) NOT NULL;
