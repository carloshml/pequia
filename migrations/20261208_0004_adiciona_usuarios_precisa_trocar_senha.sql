-- Marca que o usuário deve definir uma nova senha no próximo login.
-- O administrador aciona a flag em usuarios-modulo.php e a troca acontece em
-- pages/trocar-senha.php.

ALTER TABLE `usuarios` ADD COLUMN `precisa_trocar_senha` TINYINT(1) NOT NULL DEFAULT 0 AFTER `senha`;
