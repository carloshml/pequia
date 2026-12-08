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
            $usuario->precisa_trocar_senha = (int) ($data['precisa_trocar_senha'] ?? 0);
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

    public function atualizar(int $limite = 0, int $offset = 0): array
    {
        $usuarios = [];

        try {
            $pdo = Banco::conectar();
            $sql = 'SELECT * FROM usuarios ORDER BY id DESC';

            if ($limite > 0) {
                $sql .= ' LIMIT ' . (int) $limite . ' OFFSET ' . max(0, (int) $offset);
            }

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
                $usuario->precisa_trocar_senha = (int) ($data['precisa_trocar_senha'] ?? 0);
                $usuarios[] = $usuario;
            }
        } catch (\Throwable $th) {
            error_log('Pequiá/listar usuários: ' . $th->getMessage());
        } finally {
            Banco::desconectar();
        }

        return $usuarios;
    }

    public function contarUsuarios(): int
    {
        try {
            $pdo = Banco::conectar();

            return (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
        } catch (\Throwable $th) {
            error_log('Pequiá/contar usuários: ' . $th->getMessage());

            return 0;
        } finally {
            Banco::desconectar();
        }
    }

    /**
     * Valida login e senha.
     *
     * O hash conferido é sempre o do password_hash(). Contas antigas com MD5
     * continuam entrando e são regravadas em bcrypt no mesmo login.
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

            $hash = (string) ($data['senha'] ?? '');

            if (!$this->senhaConfere($senha, $hash)) {
                return null;
            }

            // Hash antigo ou parâmetros defasados: regrava no formato atual.
            $this->atualizarHashSenha($pdo, (int) $data['id'], $senha, $hash);

            return $this->montarUsuario($data);
        } catch (\Throwable $th) {
            error_log('Pequiá/login: ' . $th->getMessage());

            return null;
        } finally {
            Banco::desconectar();
        }
    }

    /**
     * Confere a senha contra o hash guardado.
     *
     * Aceita também o MD5 do projeto antigo (32 caracteres hexadecimais): é
     * só a ponte para o usuário entrar e ter o hash trocado no login seguinte.
     */
    private function senhaConfere(string $senha, string $hash): bool
    {
        if ($hash === '') {
            return false;
        }

        $info = password_get_info($hash);

        if (!empty($info['algo']) && password_verify($senha, $hash)) {
            return true;
        }

        return preg_match('/^[0-9a-f]{32}$/i', $hash) === 1
            && hash_equals(strtolower($hash), md5($senha));
    }

    /**
     * Regrava a senha quando o hash é MD5 ou quando password_needs_rehash()
     * indica parâmetros defasados.
     */
    private function atualizarHashSenha(PDO $pdo, int $id, string $senha, string $hashAtual): void
    {
        $legado = preg_match('/^[0-9a-f]{32}$/i', $hashAtual) === 1;

        if (!$legado && !password_needs_rehash($hashAtual, PASSWORD_DEFAULT)) {
            return;
        }

        try {
            $novo = password_hash($senha, PASSWORD_DEFAULT);

            if ($novo === false) {
                return;
            }

            $stmt = $pdo->prepare('UPDATE usuarios SET senha = ? WHERE id = ?');
            $stmt->execute([$novo, $id]);
        } catch (\Throwable $th) {
            error_log('Pequiá/login (rehash): ' . $th->getMessage());
        }
    }

    /**
     * Confere a senha atual de um usuário pelo id (tela de troca de senha).
     */
    public function senhaConfereDoUsuario(int $id, string $senha): bool
    {
        try {
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare('SELECT senha FROM usuarios WHERE id = ?');
            $stmt->execute([$id]);
            $hash = $stmt->fetchColumn();

            return is_string($hash) && $this->senhaConfere($senha, $hash);
        } catch (\Throwable $th) {
            error_log('Pequiá/senha atual: ' . $th->getMessage());

            return false;
        } finally {
            Banco::desconectar();
        }
    }

    /**
     * Exige a troca de senha no próximo login.
     */
    public function marcarTrocaSenhaObrigatoria(int $id): bool
    {
        try {
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare('UPDATE usuarios SET precisa_trocar_senha = 1 WHERE id = ?');

            return $stmt->execute([$id]);
        } catch (\Throwable $th) {
            error_log('Pequiá/forçar troca de senha: ' . $th->getMessage());

            return false;
        } finally {
            Banco::desconectar();
        }
    }

    /**
     * Grava a nova senha e limpa a exigência de troca.
     */
    public function alterarSenha(int $id, string $senha): bool
    {
        try {
            $novo = password_hash($senha, PASSWORD_DEFAULT);

            if ($novo === false) {
                return false;
            }

            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare('UPDATE usuarios SET senha = ?, precisa_trocar_senha = 0 WHERE id = ?');

            return $stmt->execute([$novo, $id]);
        } catch (\Throwable $th) {
            error_log('Pequiá/trocar senha: ' . $th->getMessage());

            return false;
        } finally {
            Banco::desconectar();
        }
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
        $usuario->precisa_trocar_senha = (int) ($data['precisa_trocar_senha'] ?? 0);

        return $usuario;
    }
}
?>
