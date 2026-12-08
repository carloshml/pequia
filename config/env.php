<?php
/**
 * Pequiá — configuração local (.env).
 *
 * O arquivo .env fica na raiz do projeto, não vai para o Git e é bloqueado
 * pelo .htaccess. Use .env.example como modelo.
 *
 * Formato aceito: CHAVE=valor, com # para comentários e aspas opcionais.
 */

/**
 * Lê o .env uma única vez por processo e publica as variáveis em $_ENV.
 */
function carregarEnv(?string $arquivo = null): void
{
    static $carregado = false;

    if ($carregado) {
        return;
    }

    $carregado = true;
    $arquivo = $arquivo ?? dirname(__DIR__) . '/.env';

    if (!is_file($arquivo) || !is_readable($arquivo)) {
        return;
    }

    $linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($linhas === false) {
        return;
    }

    foreach ($linhas as $linha) {
        $linha = trim($linha);

        if ($linha === '' || str_starts_with($linha, '#') || !str_contains($linha, '=')) {
            continue;
        }

        [$chave, $valor] = explode('=', $linha, 2);
        $chave = trim($chave);
        $valor = trim($valor);

        if ($chave === '') {
            continue;
        }

        if (strlen($valor) >= 2) {
            $primeiro = $valor[0];
            $ultimo = $valor[strlen($valor) - 1];

            if (($primeiro === '"' && $ultimo === '"') || ($primeiro === "'" && $ultimo === "'")) {
                $valor = substr($valor, 1, -1);
            }
        }

        $_ENV[$chave] = $valor;
        putenv($chave . '=' . $valor);
    }
}

/**
 * Lê uma variável do .env (ou do ambiente) com valor padrão.
 */
function env(string $chave, string $padrao = ''): string
{
    carregarEnv();

    $valor = $_ENV[$chave] ?? getenv($chave);

    if ($valor === false || $valor === null || $valor === '') {
        return $padrao;
    }

    return (string) $valor;
}
