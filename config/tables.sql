CREATE DATABASE IF NOT EXISTS pequia DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci;
USE pequia;

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nome` VARCHAR(50) COLLATE utf8_unicode_ci NOT NULL,
  `login` VARCHAR(50) COLLATE utf8_unicode_ci NOT NULL,
  `endereco` VARCHAR(80) COLLATE utf8_unicode_ci NOT NULL,
  `telefone` VARCHAR(35) COLLATE utf8_unicode_ci NOT NULL,
  `tipo` VARCHAR(35) COLLATE utf8_unicode_ci NOT NULL,
  `senha` VARCHAR(255) COLLATE utf8_unicode_ci NOT NULL,
  `precisa_trocar_senha` TINYINT(1) NOT NULL DEFAULT 0,
  `email` VARCHAR(40) COLLATE utf8_unicode_ci NOT NULL,
  `sexo` VARCHAR(1) COLLATE utf8_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Bancos criados antes da migração têm senha como VARCHAR(35), que só cabia em
-- MD5. Hash de password_hash() (bcrypt = 60) precisa de 255.
ALTER TABLE `usuarios` MODIFY `senha` VARCHAR(255) NOT NULL;

CREATE TABLE IF NOT EXISTS `produtos` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `titulo` VARCHAR(50) COLLATE utf8_unicode_ci NOT NULL,
  `subtitulo` VARCHAR(50) COLLATE utf8_unicode_ci NOT NULL,
  `localFoto` VARCHAR(80) COLLATE utf8_unicode_ci NOT NULL,
  `fileFoto` LONGBLOB,
  `descricao` VARCHAR(250) COLLATE utf8_unicode_ci NOT NULL,
  `tag1` VARCHAR(35) COLLATE utf8_unicode_ci NOT NULL,
  `tag2` VARCHAR(35) COLLATE utf8_unicode_ci,
  `tag3` VARCHAR(35) COLLATE utf8_unicode_ci,
  `tag4` VARCHAR(35) COLLATE utf8_unicode_ci,
  `tag5` VARCHAR(35) COLLATE utf8_unicode_ci,
  `id_usuario_publicacao` INT(11) UNSIGNED,
  `qtd_estoque` INT(11),
  `preco_venda` DECIMAL(10, 2),
  `data_publicacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_produto_usuario` FOREIGN KEY (`id_usuario_publicacao`) REFERENCES `usuarios` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendas` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `id_usuario` INT(11) UNSIGNED,
  `id_cliente` INT(11) UNSIGNED,
  `descricao` VARCHAR(250) COLLATE utf8_unicode_ci NOT NULL,
  `observacao_vendedor` TEXT COLLATE utf8_unicode_ci NULL,
  `observacao_adicionada` TINYINT(1) NOT NULL DEFAULT 0,
  `data_criacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `fechada` BOOLEAN DEFAULT FALSE,
  `vl_total` DECIMAL(10, 2),
  `status` VARCHAR(70) COLLATE utf8_unicode_ci,
  CONSTRAINT `fk_venda_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `usuarios` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendas_itens` (
  `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `id_venda` INT(11) UNSIGNED,
  `quantidade` INT(11),
  `id_produto` INT(11) UNSIGNED,
  `vl_total` DECIMAL(10, 2),
  CONSTRAINT `fk_item_venda` FOREIGN KEY (`id_venda`) REFERENCES `vendas` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_item_produto` FOREIGN KEY (`id_produto`) REFERENCES `produtos` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessoes` (
  `id` VARCHAR(128) NOT NULL,
  `usuario_id` INT(11) UNSIGNED NULL,
  `dados` MEDIUMTEXT NOT NULL,
  `ultimo_acesso` INT(11) UNSIGNED NOT NULL,
  `ip` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessoes_usuario` (`usuario_id`),
  KEY `idx_sessoes_acesso` (`ultimo_acesso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 👤 Seed admin user (senha: 12345, hash bcrypt gerado com password_hash)
INSERT INTO `usuarios` (`nome`, `login`, `endereco`, `telefone`, `senha`, `email`, `sexo`, `tipo`)
VALUES ('Carlos', 'carlos', 'casa', '6663356', '$2y$12$vOUKH4zNgFGLqFez7wHKm.zP5Gz6VnY9.5Rwf/kK.Na6FzUA2ve2G', 'lala@gmail.com', 'M', 'ADMINISTRADOR');