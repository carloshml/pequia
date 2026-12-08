-- Sessões do Pequiá (geridas por config/auth.php)
--
-- A tabela é criada automaticamente na primeira requisição; este arquivo serve
-- para criar na mão (phpMyAdmin) ou versionar o schema.
USE pequia;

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
