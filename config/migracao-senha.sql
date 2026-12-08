-- Pequiá — alarga usuarios.senha para caber hash de password_hash().
--
-- MD5 tem 32 caracteres e cabia em VARCHAR(35). Bcrypt tem 60 e argon2id passa
-- de 90, então a coluna precisa de 255. O mesmo ajuste é feito automaticamente
-- por garantirSenhaHash() (config/migracoes.php); esta versão serve para rodar
-- à mão em banco de produção, onde a aplicação não deve ter permissão de ALTER.

ALTER TABLE `usuarios` MODIFY `senha` VARCHAR(255) NOT NULL;
