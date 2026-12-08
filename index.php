<?php
require_once __DIR__ . '/config/auth.php';
require_once('controllers/produto-controller.php');

$usuarioSessao = usuarioAtual();
$usuario_nome = $usuarioSessao['nome'] ?? null;
$erro = isset($_GET['erro']) ? (int) $_GET['erro'] : 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <title>Pequiá</title>
    <!-- Bootstrap core CSS -->
    <link href="assets/bootstrap-4.5.3-dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="assets/fontawesome-free-5.15.1-web/js/all.js" crossorigin="anonymous"></script>

    <link href="assets/css/styles.css" rel="stylesheet" />
    <link href="assets/css/estilo.css?v=7" rel="stylesheet" />
    <script src="assets/js/script-local.js?v=2"></script>
    <script src="pages/funcoes-sistema.js?v=3"></script>
    <?php echo sessionJs(); ?>
    <script type="text/javascript">

        document.addEventListener("DOMContentLoaded", function () {
            $('#btn_login').click(function () {
                // POST: a senha vai no corpo, nunca na URL.
                const dadosLogin = $('#form-login').serialize();
                $.ajax({
                    url: 'controllers/usuarios-controller.php',
                    method: 'post',
                    dataType: 'json',
                    data: dadosLogin,
                    success: function (data) {
                        if (!data.id) {
                            escreverMensagemNaTela(
                                (data && data.mensagem) || 'Usuário ou senha incorretos',
                                'erro'
                            );
                        } else {
                            if (data.precisa_trocar_senha) {
                                window.location.href = 'pages/trocar-senha.php';
                                return;
                            }

                            if (data['tipo'] === 'CLIENTE') {
                                window.location.href = 'pages/loja.php';
                            } else {
                                window.location.href = 'pages/home.php';
                            }
                        }
                    },
                    error: function (xhr) {
                        const resposta = xhr.responseJSON;
                        escreverMensagemNaTela(
                            (resposta && resposta.erro) || 'Não foi possível entrar. Recarregue a página e tente de novo.',
                            'erro'
                        );
                    }
                })
            })

            // Enter no formulário também entra pelo AJAX (sem recarregar a
            // página nem mandar os campos pela URL).
            $('#form-login').on('submit', function (evento) {
                evento.preventDefault();
                $('#btn_login').click();
            })
        }) 
    </script>
</head>

<body id="page-top">
    <div id="mensagem-upload" class="text-center"></div>
    <?php if ($erro === 1 || $erro === 2): ?>
        <div class="alert alert-warning text-center mb-0" role="alert" style="margin-top: 56px;">
            <?= $erro === 2
                ? 'Acesso restrito: entre com uma conta de administrador.'
                : 'Faça login para continuar.' ?>
        </div>
    <?php endif; ?>
    <!-- Floating elements for visual interest -->
    <div class="floating-element floating-1"></div>
    <div class="floating-element floating-2"></div>
    <div class="floating-element floating-3"></div>

    <nav class="navbar navbar-expand-lg bg-secondary text-uppercase fixed-top" id="mainNav">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-seedling me-2"></i> Pequiá
            </a>
            <button
                class="navbar-toggler navbar-toggler-right text-uppercase font-weight-bold bg-primary text-white rounded"
                type="button" data-toggle="collapse" data-target="#navbarResponsive" aria-controls="navbarResponsive"
                aria-expanded="false" aria-label="Toggle navigation">
                Menu <i class="fas fa-bars"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarResponsive">
                <ul class="navbar-nav ms-auto">

                    <?php
                    if ($usuarioSessao === null) {
                        echo '  <li class="nav-item mx-0 mx-lg-1">
                                <a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" aria-current="page" href="#"
                                    role="button" data-toggle="modal" data-target="#login-modal">
                                    Entrar
                                </a>
                            </li>';
                    }
                    ?>

                    <?php
                    if ($usuarioSessao !== null) {
                        if (($usuarioSessao['tipo'] ?? '') === 'ADMINISTRADOR') {
                            echo '<li class="nav-item mx-0 mx-lg-1">
                                <a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="pages/home.php">
                                    <i class="fas fa-home"></i> home
                                </a>
                            </li>';
                        } else {
                            echo '<li class="nav-item mx-0 mx-lg-1">
                                <a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="pages/compra-listar.php">
                                    <i class="fas fa-shopping-cart"></i> minhas compras
                                </a>
                            </li>';
                        }

                        echo ' <li class="nav-item mx-0 mx-lg-1">
                                <a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="' . htmlspecialchars(urlProjeto('controllers/sair.php'), ENT_QUOTES, 'UTF-8') . '">
                                    <i class="fas fa-sign-out-alt"></i>sair
                                </a>
                        </li>';
                    }
                    ?>
                </ul>
            </div>
        </div>
    </nav>



    <!-- Masthead-->
    <header class="masthead">
        <div class="container h-100">
            <div class="row h-100 align-items-center justify-content-center text-center">
                <div class="col-lg-10 align-self-end">
                    <h1 class="text-uppercase text-white font-weight-bold">PEQUIÁ-Artesanatos brasileiros</h1>
                    <hr class="divider my-4" />
                </div>
                <div class="col-lg-8 align-self-baseline">
                    <p class="text-white-75 font-weight-light mb-5">
                        O artesanato é parte do patrimônio cultural de povos e comunidades brasileiras, representando
                        suas tradições, costumes e as diversidades naturais.
                        Aqui você encontra um Brasil de respeito e valorização da produção local.
                        Sua decisão de compra ajuda a fomentar a economia local e a manutenção dos povos em seu ambiente
                        de origem.
                    </p>
                    <a class="btn btn-primary btn-xl js-scroll-trigger" href="pages/loja.php">Catálogo</a>
                </div>
            </div>
        </div>
    </header>
    <section class="page-section  bg-primary" id="about">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="section-heading">Artesanato pra você </h2>
                    <hr class="divider my-4" />
                    <p class="text-faded">
                        O artesanato é parte do patrimônio cultural de povos e comunidades, pois
                        representa as suas tradições, costumes e preservam conhecimentos e técnicas
                        populares. Além de ter papel relevante na preservação da riqueza da arte
                        tradicional e de saberes populares, o artesanato é um recurso para o
                        desenvolvimento econômico de muitas famílias brasileiras. O artesanato
                        brasileiro é muito diversificado, principalmente devido à pluralidade cultural
                        existente no país, influenciada por diferentes povos: indígenas, africanos,
                        europeus e asiáticos. Seus materiais exploram também a diversidade natural,
                        utilizando diferentes recursos.
                    </p>
                    <!--      <a class="btn btn-light btn-xl js-scroll-trigger" href="#services">Get Started!</a>-->
                </div>
            </div>
        </div>
    </section>


    <section class="page-section bg-primary" id="novidades">
        <div class="container">
            <h2 class="section-heading text-center branco"> <strong> Últimos produtos </strong> </h2>
            <?php
            $produto_dao = new ProdutoController();
            $produto_dao->buscarProdutosTelaInicial();
            ?>
        </div>
    </section>
    <section id="contact">
        <div class="container">
            <hr class="divider my-4" />
            <h2 class="text-center mt-0">Nossos Contatos</h2>
            <hr class="divider my-4" />
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <p class="mb-5">Pronto pra comprar biojoias conosco, nos ligue ou envie um e-mail.</p>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-4 ml-auto text-center">
                    <i class="fa fa-phone fa-3x mb-3 sr-contact"></i>
                    <p>(63) 3554-8989</p>
                </div>
                <div class="col-lg-4 ml-auto text-center">
                    <i class="fab fa-whatsapp fa-3x mb-3 sr-contact"></i>
                    <p>(63) 3554-8989</p>
                </div>
                <div class="col-lg-4 mr-auto text-center">
                    <i class="fa fa-envelope fa-3x mb-3 sr-contact"></i>
                    <p>
                        <a href="mailto:your-email@your-domain.com">pequia@yahoo.com</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
    <footer style="text-align:right ">

    </footer>
    <!-- Bootstrap core JavaScript -->
    <!-- Bootstrap core JS -->
    <script src="assets/js/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/js/bootstrap.bundle.min.js"></script>
    <!-- Third party plugin JS-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-easing/1.4.1/jquery.easing.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js"></script>
    <script src="assets/fontawesome-free-5.15.1-web/js/all.js"> </script>
    <!-- Core theme JS-->
    <script src="assets/js/scripts.js"></script>
</body>

</html>


<!-- BEGIN # MODAL LOGIN -->
<div class="modal fade" id="login-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true"
    style="display: none ">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header text-center">
                <img class="" height="40px" id="img_logo" src="assets/img/logo.png">
                <button id="btn-fechar-modal" type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times </span>
                </button>
            </div>
            <!-- Begin # Login Form -->
            <form id="form-login" class="form-horizontal" method="post" action="controllers/usuarios-controller.php">
                <?= csrfCampo() ?>
                <input type="hidden" name="acao" value="login">
                <div class="modal-body">
                    <div id="div-login-msg" class="text-center">
                        <i class="fas fa-chevron-right"></i>
                        <span id="text-login-msg">Escreva seu usuário e senha:</span>
                    </div>
                    <label for="">usuário:</label>
                    <input type="text" class="form-control" id="campo_usuario" name="usuario" placeholder="Usuário" />
                    <label for="">senha:</label>
                    <input type="password" class="form-control red" id="campo_senha" name="senha" placeholder="Senha" />
                    <div class="checkbox">
                        <label>
                            <input type="checkbox"> Remember me
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <div id="btn_login" class="btn btn-primary btn-lg btn-block">Login </div>
                    <a class="btn btn-primary btn-lg btn-block" href="pages/login-cliente.php">Criar conta </a>
                </div>
            </form>
            <!-- End # Login Form -->

        </div>
    </div>
</div>
<!-- END # MODAL LOGIN -->