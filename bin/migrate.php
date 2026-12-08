<?php
/**
 * Pequiá — aplica as migrações pendentes.
 *
 * Uso: php bin/migrate.php
 *
 * Cada arquivo em migrations/*.sql roda uma única vez; o controle fica na
 * tabela schema_migrations. Estruturas que já existem (coluna/índice/tabela
 * criados à mão) são reconhecidas e a migração é marcada como aplicada.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Execute pela linha de comando: php bin/migrate.php');
}

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/bd.class.php';

const MIGRACOES_DIR = __DIR__ . '/../migrations';

/** Códigos de erro do MySQL/MariaDB para "a estrutura já existe". */
const ERROS_ESTRUTURA_EXISTENTE = [1050, 1060, 1061];

/**
 * Remove comentários de linha e separa o arquivo em comandos.
 *
 * @return string[]
 */
function separarComandos(string $sql): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $comandos = array_map('trim', explode(';', $sql));

    return array_values(array_filter($comandos, static fn (string $c): bool => $c !== ''));
}

function garantirTabelaControle(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            arquivo VARCHAR(255) NOT NULL,
            executado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (arquivo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

$pdo = Banco::conectar();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$tabelasBase = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('usuarios', 'vendas')"
)->fetchColumn();

if ($tabelasBase < 2) {
    fwrite(STDERR, 'Estrutura base ausente: importe config/tables.sql antes de migrar.' . PHP_EOL);
    exit(1);
}

garantirTabelaControle($pdo);

$arquivos = glob(MIGRACOES_DIR . '/*.sql') ?: [];
sort($arquivos, SORT_STRING);

$aplicadas = $pdo->query('SELECT arquivo FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$aplicadas = array_flip($aplicadas);

$aplicadasAgora = 0;
$erros = 0;

foreach ($arquivos as $caminho) {
    $nome = basename($caminho);

    if (isset($aplicadas[$nome])) {
        continue;
    }

    $sql = file_get_contents($caminho);

    if ($sql === false) {
        fwrite(STDERR, "[erro] não foi possível ler {$nome}" . PHP_EOL);
        $erros++;
        continue;
    }

    $jaExistia = false;

    try {
        foreach (separarComandos($sql) as $comando) {
            $pdo->exec($comando);
        }
    } catch (PDOException $e) {
        $codigo = (int) ($e->errorInfo[1] ?? 0);

        if (!in_array($codigo, ERROS_ESTRUTURA_EXISTENTE, true)) {
            fwrite(STDERR, "[erro] {$nome}: " . $e->getMessage() . PHP_EOL);
            $erros++;
            continue;
        }

        $jaExistia = true;
    }

    $pdo->prepare('INSERT INTO schema_migrations (arquivo) VALUES (?)')->execute([$nome]);

    echo ($jaExistia ? '[já existia] ' : '[aplicada]  ') . $nome . PHP_EOL;
    $aplicadasAgora++;
}

if ($erros > 0) {
    fwrite(STDERR, "{$erros} migração(ões) falharam." . PHP_EOL);
    exit(1);
}

if ($aplicadasAgora === 0) {
    echo 'Nada a aplicar: banco já está atualizado.' . PHP_EOL;
} else {
    echo "{$aplicadasAgora} migração(ões) aplicada(s)." . PHP_EOL;
}
