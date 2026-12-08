<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/bd.class.php';
require_once __DIR__ . '/../config/api-config.php';
require_once __DIR__ . '/../config/migracoes.php';
require_once __DIR__ . '/../modal/usuario.php';
require_once __DIR__ . '/../dao/usuario-dao.php';

// ===================== ROTAS USUARIO ==================================

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header("Content-Type: application/json; charset=UTF-8");

    $verificaLogin = $_GET['verificar-login'] ?? '';
    $atualizarUsuarios = $_GET['atulizar-usuarios'] ?? '';
    $contarUsuarios = $_GET['contar-usuarios'] ?? '';

    if ($verificaLogin) {
        // Rota pública: usada no cadastro para avisar sobre login repetido.
        $usuario_dao = new UsuariosDAO();
        $usuario_dao->verificarLoginEmUso((string) ($_GET['login'] ?? ''));
    } else if ($contarUsuarios) {
        exigirAdmin(true);
        $usuario_dao = new UsuariosDAO();
        $usuario_dao->numeroTotal();
    } else if ($atualizarUsuarios) {
        exigirAdmin(true);
        $usuario_dao = new UsuariosDAO();
        $usuario_dao->atualizar();
    } else if (!empty($_GET['id'])) {
        exigirAdmin(true);
        $usuario_dao = new UsuariosDAO();
        $usuario_dao->buscarUsuarioPeloId($_GET['id']);
    }
    // O login NÃO acontece por GET: a senha iria na URL (histórico, log de
    // acesso, referer). Ele é tratado no POST abaixo, com token CSRF.
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header("Content-Type: application/json; charset=UTF-8");

    $acao = isset($_POST['acao']) && is_string($_POST['acao']) ? $_POST['acao'] : '';

    // ------------------------- LOGIN -------------------------
    if ($acao === 'login') {
        csrfProteger(true);

        $loginInformado = isset($_POST['usuario']) && is_string($_POST['usuario'])
            ? trim($_POST['usuario'])
            : '';
        $senhaTexto = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';

        if ($loginInformado === '' || $senhaTexto === '') {
            echo json_encode(
                ['id' => null, 'mensagem' => 'Informe usuário e senha.'],
                JSON_UNESCAPED_UNICODE
            );
            exit;
        }

        $usuario_dao = new UsuariosDAO();
        $usuario = $usuario_dao->fazerLogin($loginInformado, $senhaTexto);

        if ($usuario === null || empty($usuario->id)) {
            // Resposta 200 com id nulo: o JavaScript do login usa isso para
            // exibir "Usuário ou senha incorretos".
            echo json_encode(
                ['id' => null, 'mensagem' => 'Usuário ou senha inválidos'],
                JSON_UNESCAPED_UNICODE
            );
            exit;
        }

        // Sessão criada no servidor, com ID novo (contra fixação).
        registrarLogin([
            'id'    => $usuario->id,
            'nome'  => $usuario->nome,
            'login' => $usuario->login,
            'email' => $usuario->email,
            'tipo'  => $usuario->tipo,
        ]);

        echo json_encode($usuario, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ----------------------- CADASTRO ------------------------
    $senhaTexto = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';

    if ($senhaTexto !== '') {
        //Acompanha os erros de validação
        $nomeError = null;
        $enderecoErro = null;
        $telefoneErro = null;
        $emailErro = null;
        $emailError = null;
        $sexoErro = null;
        $loginErro = null;
        $senhaErro = null;
        $senhaErro2 = null;

        // Só um administrador autenticado escolhe o perfil do novo usuário.
        // Cadastro público sempre cria CLIENTE (evita virar admin por POST).
        $tipo = 'CLIENTE';
        if (usuarioEhAdmin() && !empty($_POST['tipo'])) {
            $tipo = normalizarTipo((string) $_POST['tipo']);
        }

        $nome = (string) ($_POST['nome'] ?? '');
        $endereco = (string) ($_POST['endereco'] ?? '');
        $telefone = (string) ($_POST['telefone'] ?? '');
        $email = (string) ($_POST['email'] ?? '');
        $sexo = (string) ($_POST['sexo'] ?? '');
        $login = (string) ($_POST['login'] ?? '');
        $senha2 = isset($_POST['senha2']) && is_string($_POST['senha2']) ? $_POST['senha2'] : '';

        //Validaçao dos campos:
        $valido = true;

        if ($senhaTexto === '') {
            $senhaErro = 'Por favor digite  a senha!';
            $valido = false;
        }

        if ($senhaTexto !== $senha2) {
            $senhaErro2 = 'Senhas não coincidem!';
            $valido = false;
        }

        if (empty($nome)) {
            $nomeError = 'Por favor digite o seu nome!';
            $valido = false;
        }

        if (empty($endereco)) {
            $enderecoErro = 'Por favor digite o seu endereço!';
            $valido = false;
        }

        if (empty($login)) {
            $loginErro = 'Por favor digite o seu Login!';
            $valido = false;
        }

        if (empty($telefone)) {
            $telefoneErro = 'Por favor digite o número do telefone!';
            $valido = false;
        }

        if (empty($email)) {
            $emailErro = 'Por favor digite o endereço de email';
            $valido = false;
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailError = 'Por favor digite um endereço de email válido!';
            $valido = false;
        }

        if (empty($sexo)) {
            $sexoErro = 'Por favor digite esse campo!';
            $valido = false;
        }

        if (!empty($login)) {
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
                    $valido = false;
                    $loginErro = 'Login já está sendo utilizado!';
                }
                Banco::desconectar();
            } catch (Exception $e) {
                echo 'Exceção capturada: ' . $e->getMessage() . "\n";
            }
        }

        //Inserindo no Banco:
        if ($valido) {
            // O hash do password_hash() (bcrypt) tem 60 caracteres: a coluna
            // precisa ser larga antes de gravar, senão o hash é truncado.
            if (!garantirSenhaHash()) {
                error_log('Pequiá/cadastro: usuarios.senha não comporta hash de senha.');

                http_response_code(500);
                echo json_encode(
                    [
                        'error' => [['valido' => 'false']],
                        'mensagem' => 'O banco não está preparado para senhas seguras. Avise o administrador.',
                    ],
                    JSON_UNESCAPED_UNICODE
                );
                exit;
            }

            $hashSenha = password_hash($senhaTexto, PASSWORD_DEFAULT);

            if ($hashSenha === false) {
                error_log('Pequiá/cadastro: password_hash() falhou.');

                http_response_code(500);
                echo json_encode(
                    [
                        'error' => [['valido' => 'false']],
                        'mensagem' => 'Não foi possível proteger a senha. Tente novamente.',
                    ],
                    JSON_UNESCAPED_UNICODE
                );
                exit;
            }

            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sql = "INSERT INTO usuarios (nome, endereco, telefone, email, sexo, senha, login, tipo) VALUES(?,?,?,?,?,?,?, ?)";
            $q = $pdo->prepare($sql);
            $q->execute(array(
                $nome,
                $endereco,
                $telefone,
                $email,
                $sexo,
                $hashSenha,
                $login,
                $tipo,
            ));
            Banco::desconectar();

            $response = [
                "error" => [
                    ["valido" => 'true']
                ]
            ];

            echo json_encode($response);
        } else {
            $valido = $valido ? 'true' : 'false';
            $temErroNome = $nomeError ? 'true' : 'false';
            $temErroEndereco = $enderecoErro ? 'true' : 'false';
            $temErroTelefone = $telefoneErro ? 'true' : 'false';
            $temErroEmailTamanho = $emailErro ? 'true' : 'false';
            $temErroEmailValidade = $emailError ? 'true' : 'false';
            $temErroSexo = $sexoErro ? 'true' : 'false';
            $temErroSenha = $senhaErro ? 'true' : 'false';
            $temErroSenha2 = $senhaErro2 ? 'true' : 'false';
            $temErroLogin = $loginErro ? 'true' : 'false';

            $response = [
                "error" => [
                    ["valido" => $valido],
                    ["temErro" => $temErroNome, "motivo" => $nomeError],
                    ["temErro" => $temErroEndereco, "motivo" => $enderecoErro],
                    ["temErro" => $temErroTelefone, "motivo" => $telefoneErro],
                    ["temErro" => $temErroEmailTamanho, "motivo" => $emailErro],
                    ["temErro" => $temErroEmailValidade, "motivo" => $emailError],
                    ["temErro" => $temErroSexo, "motivo" => $sexoErro],
                    ["temErro" => $temErroSenha, "motivo" => $senhaErro],
                    ["temErro" => $temErroSenha2, "motivo" => $senhaErro2],
                    ["temErro" => $temErroLogin, "motivo" => $loginErro]
                ]
            ];

            echo json_encode($response);
        }
    }
}
?>
