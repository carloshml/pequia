<?php
require_once __DIR__ . '/../config/auth.php';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Pequia</title>
    <!-- Favicon-->
    <link rel="icon" type="image/x-icon" href="assets/img/favicon.ico" />
    <!-- Font Awesome icons (free version)-->
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js" crossorigin="anonymous"></script>
    <!-- Core theme CSS (includes Bootstrap)-->
    <link href="../assets/css/styles.css?v=8" rel="stylesheet" />
    <link href="../assets/css/estilo.css" rel="stylesheet" />
    <script src="../assets/js/script-local.js?v=6"></script>
    <?php echo sessionJs(); ?>
    <script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function () {
            const campoLogin = document.getElementById('in_m_c_login');
            const form = document.getElementById('form_contato');
            const botao = document.getElementById('btn_salvar_contato');

            function definirTexto(id, texto) {
                const elemento = document.getElementById(id);

                if (elemento) {
                    elemento.textContent = texto || '';
                }
            }

            async function verificarLogin(login) {
                if (!login) {
                    definirTexto('erro_login', '');
                    return;
                }

                try {
                    const url = '../controllers/usuarios-controller.php?verificar-login=1&login=' +
                        encodeURIComponent(login);
                    const resposta = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const texto = await resposta.text();

                    definirTexto('erro_login', texto);
                    definirTexto('erro_loginup', texto);
                } catch (erro) {
                    definirTexto('erro_login', '');
                }
            }

            campoLogin.addEventListener('input', function () {
                verificarLogin(campoLogin.value);
            });

            const erros = {
                'erro_nome': 1,
                'erro_endereco': 2,
                'erro_telefone': 3,
                'erro_email1': 4,
                'erro_email2': 5,
                'erro_sexo': 6,
                'erro_senha': 7,
                'erro_senha2': 8,
                'erro_login': 9
            };

            botao.addEventListener('click', async function () {
                const dados = new FormData(form);
                dados.append('tipo', 'CLIENTE');

                try {
                    const resposta = await enviarPost('../controllers/usuarios-controller.php', dados);
                    const retorno = resposta.json || {};
                    const validacao = retorno.error || [];

                    if (validacao[0] && validacao[0].valido !== 'false') {
                        window.location.href = 'loja.php';
                        return;
                    }

                    Object.keys(erros).forEach(function (id) {
                        definirTexto(id, '');
                    });

                    Object.keys(erros).forEach(function (id) {
                        const item = validacao[erros[id]];

                        if (item && item.temErro) {
                            definirTexto(id, item.motivo);
                        }
                    });
                } catch (erro) {
                    definirTexto('erro_login', 'Não foi possível cadastrar. Tente novamente.');
                }
            });
        });
    </script>

</head>

<body id="page-top">
    <div style="position: relative;">
        <div id="corpo_aviso" class="corpo-aviso" style="display: none;"> </div>
    </div>
    <!-- Navigation-->
    <script>
        const a = document.getElementById('page-top').innerHTML;
        document.getElementById('page-top').innerHTML = nav() + a;
    </script>
    <div class="container">
        <form method="post" id="form_contato" enctype="multipart/form-data">
            <!-- action="index.php" method="post" -->
            <div class="control-group">
                <label class="control-label">Nome: </label>
                <div class="controls">
                    <input id="in_m_c_nome" size="50" class="form-control" name="nome" type="text" placeholder="Nome"
                        required="" value="">
                    <span id="erro_nome" class="help-inline text-warning"></span>
                </div>
            </div>
            <div class="control-group">
                <label class="control-label">Login</label>
                <div class="controls">
                    <input id="in_m_c_login" size="50" autocomplete="off" class="form-control" name="login" type="text"
                        placeholder="login" required="" value="">
                    <span id="erro_login" class="help-inline text-warning"></span>
                </div>
            </div>
            <div class="control-group ">
                <label class="control-label">Endereço</label>
                <div class="controls">
                    <input id="in_m_c_endereco" size="80" class="form-control" name="endereco" type="text"
                        placeholder="Endereço" required="" value="">
                    <span id="erro_endereco" class="help-inline text-warning"></span>
                </div>
            </div>
            <div class="row">
                <div class="col">
                    <div class="control-group ">
                        <label class="control-label">Telefone <span style="font-size: 12px; color:orangered;">
                                importante, caso necessário te ligaram por aqui </span></label>
                        <div class="controls">
                            <input id="in_m_c_telefone" size="35" class="form-control" name="telefone" type="text"
                                placeholder="Telefone" required="" value="">
                            <span id="erro_telefone" class="help-inline text-warning"></span>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="control-group ">
                        <label class="control-label">Email</label>
                        <div class="controls">
                            <input id="in_m_c_email" size="40" class="form-control" name="email" type="text"
                                placeholder="Email" required="" value="">
                            <span id="erro_email1" class="help-inline text-warning"></span>
                            <span id="erro_email2" class="help-inline text-warning"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col">
                    <div class="control-group ">
                        <label class="control-label">Senha</label>
                        <div class="controls">
                            <input id="in_m_c_senha" size="80" class="form-control" name="senha" type="password"
                                placeholder="senha" required="true" value="">

                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="control-group ">
                        <label class="control-label">Repita a Senha</label>
                        <div class="controls">
                            <input id="in_m_c_senha2" size="80" class="form-control" name="senha2" type="password"
                                placeholder="senha" required="true" value="">
                        </div>
                    </div>
                </div>
            </div>
            <span id="erro_senha" class="help-inline text-warning"></span>
            <span id="erro_senha2" class="help-inline text-warning"></span>
            <div class="control-group ">
                <label class="control-label">Sexo</label>
                <span id="erro_sexo" class="help-inline text-warning"></span>
                <div class="controls">
                    <div class="form-check">
                        <p class="form-check-label">
                            <input class="form-check-input" type="radio" checked name="sexo" id="sexoM" value="M" />
                            Masculino
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="sexo" id="sexoF" value="F" /> Feminino
                    </div>
                    </p>

                </div>
            </div>
            <div class="pra-direita">
                <button id="btn_salvar_contato" type="button" class="btn btn-success">Adicionar</button>
            </div>
        </form>
    </div>
    <!-- Bootstrap core JavaScript -->
    <!-- Bootstrap core JS -->
    <script src="../assets/bootstrap-5.3.3-dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js"> </script>
    <!-- Core theme JS-->
    <script src="../assets/js/scripts.js?v=4"></script>
</body>

</html>

<!-- MODAL-->
<?php
include_once('componente-login.php');
$produto_dao = new Componente();
$produto_dao->modalLogin();
?>