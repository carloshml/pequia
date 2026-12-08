<?php

class UsuariosDAO
{
    public function verificarLoginEmUso($login)
    {
        try {
            $total = null;
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sql = "SELECT COUNT(id) as total FROM usuarios where login =  ?  ;";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array($login));
            $stmt->bindColumn('total', $total);
            $stmt->fetch(PDO::FETCH_BOUND);
            if ($total > 0) {
                echo 'Login já está sendo utilizado!';
            }
            Banco::desconectar();
        } catch (Exception $e) {
            echo 'Exceção capturada: ' . $e->getMessage() . "\n";
        }
    }

    public function numeroTotal()
    {
        try {
            $total = null;
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sql = "SELECT COUNT(id) as total FROM usuarios;";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $stmt->bindColumn('total', $total);
            $stmt->fetch(PDO::FETCH_BOUND);
            echo $total;
            Banco::desconectar();
        } catch (Exception $e) {
            echo 'Exceção capturada: ' . $e->getMessage() . "\n";
        }
    }

    public function buscarUsuarioPeloId($id)
    {

        try {
            $usuario = new Usuario();
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sql = "SELECT * FROM usuarios where id = ?";
            $q = $pdo->prepare($sql);
            $q->execute(array($id));
            $data = $q->fetch(PDO::FETCH_ASSOC);
            $usuario->id = $data['id'];
            $usuario->nome = $data['nome'];
            $usuario->endereco = $data['endereco'];
            $usuario->telefone = $data['telefone'];
            $usuario->email = $data['email'];
            $usuario->login = $data['login'];
            $usuario->sexo = $data['sexo'];
            $usuario->tipo = $data['tipo'];
            echo json_encode($usuario);
            Banco::desconectar();
        } catch (\Throwable $th) {
            echo 'Exceção capturada: ' . $th->getMessage() . "\n";
            echo $th;
            echo "<script type=\"text/javascript\">; 
            console.log('Não moveu a imagem'); 
            </script>";
            //throw $th;
        }
    }

    public function atualizar()
    {

        try {
            $pdo = Banco::conectar();
            $sql = 'SELECT * FROM usuarios ORDER BY id DESC';
            $usuarios = array();
            foreach ($pdo->query($sql) as $data) {
                $usuario = new Usuario();
                $usuario->id = $data['id'];
                $usuario->nome = $data['nome'];
                $usuario->endereco = $data['endereco'];
                $usuario->telefone = $data['telefone'];
                $usuario->email = $data['email'];
                $usuario->login = $data['login'];
                $usuario->sexo = $data['sexo'];
                $usuario->tipo = $data['tipo'];
                array_push($usuarios, $usuario);
            }
            echo json_encode($usuarios);
            Banco::desconectar();
        } catch (\Throwable $th) {
            echo 'Exceção capturada: ' . $th->getMessage() . "\n";
            echo $th;
            echo "<script type=\"text/javascript\">; 
            console.log('Não moveu a imagem'); 
            </script>";
            //throw $th;
        }
    }

    /**
     * Valida login e senha.
     *
     * @return Usuario|null usuário autenticado, ou null se as credenciais não conferem
     */
    public function fazerLogin(string $login, string $senha): ?Usuario
    {
        try {
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $sql = "SELECT * FROM usuarios WHERE login = ? LIMIT 1";
            $q = $pdo->prepare($sql);
            $q->execute([$login]);
            $data = $q->fetch(PDO::FETCH_ASSOC);

            if (!$data) {
                return null;
            }

            if (!$this->senhaConfere($senha, $data)) {
                return null;
            }

            return $this->montarUsuario($data);
        } catch (\Throwable $th) {
            error_log('Pequiá/login: ' . $th->getMessage());

            return null;
        } finally {
            Banco::desconectar();
        }
    }

    /**
     * Confere a senha no formato usado pelo projeto (MD5).
     *
     * Também aceita um hash já migrado para password_hash, para que a troca
     * de formato possa ser feita sem derrubar quem já tem hash novo.
     *
     * @param array<string,mixed> $data linha da tabela usuarios
     */
    private function senhaConfere(string $senha, array $data): bool
    {
        $hash = (string) ($data['senha'] ?? '');

        if ($hash === '') {
            return false;
        }

        if (hash_equals(strtolower($hash), md5($senha))) {
            return true;
        }

        $info = password_get_info($hash);

        return !empty($info['algo']) && password_verify($senha, $hash);
    }

    /**
     * @param array<string,mixed> $data
     */
    private function montarUsuario(array $data): Usuario
    {
        $usuario = new Usuario();
        $usuario->id = $data['id'];
        $usuario->nome = $data['nome'];
        $usuario->endereco = $data['endereco'];
        $usuario->telefone = $data['telefone'];
        $usuario->email = $data['email'];
        $usuario->login = $data['login'];
        $usuario->sexo = $data['sexo'];
        $usuario->tipo = $data['tipo'];

        return $usuario;
    }
}
?>
