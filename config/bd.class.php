<?php
require_once __DIR__ . '/env.php';

class Banco
{
    private static $cont = null;

    public function __construct()
    {
        die('A função Init nao é permitido!');
    }

    public static function conectar()
    {
        if (null == self::$cont) {
            try {
                $dsn = 'mysql:host=' . env('DB_HOST', 'localhost')
                    . ';dbname=' . env('DB_NAME', 'pequia')
                    . ';charset=utf8mb4';

                self::$cont = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASSWORD'));
            } catch (PDOException $exception) {
                error_log('Pequiá/banco: ' . $exception->getMessage());

                if (PHP_SAPI === 'cli') {
                    fwrite(STDERR, 'Não foi possível conectar ao banco: ' . $exception->getMessage() . PHP_EOL);
                    exit(1);
                }

                http_response_code(500);
                die('Não foi possível conectar ao banco de dados.');
            }
        }
        return self::$cont;
    }

    public static function desconectar()
    {
        self::$cont = null;
    }
}
?>