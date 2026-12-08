<?php
require_once __DIR__ . '/../config/auth.php';

include_once('../controllers/produto-controller.php');
include_once('componente-login.php');
$usuarioLogado = usuarioAtual() !== null;
$erro = isset($_GET['erro']) ? $_GET['erro'] : 0;
$mesangem = isset($_GET['mesangem']) && is_string($_GET['mesangem']) ? $_GET['mesangem'] : '';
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
    <link href="../assets/css/estilo.css?v=7" rel="stylesheet" />
    <script src="../assets/js/script-local.js?v=6"></script>
    <?php echo sessionJs(); ?>
    <script language="JavaScript" src="funcoes-sistema.js?v=4"></script>
    <script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function () {
            const mesangem = <?= json_encode($mesangem) ?>;
            if (mesangem === 'sucessoCompra') {
                escreverMensagemNaTela('Parabéns sua compra foi finalizada!');
            }

            const formLogin = document.getElementById('form-login');
            const botaoLogin = document.getElementById('btn_login');

            async function entrar() {
                try {
                    const resposta = await enviarPost(
                        '../controllers/usuarios-controller.php',
                        new FormData(formLogin)
                    );
                    const dados = resposta.json || {};

                    if (!dados.id) {
                        escreverMensagemNaTela(
                            dados.mensagem || 'Usuário ou senha incorretos',
                            'erro'
                        );
                        return;
                    }

                    if (dados.precisa_trocar_senha) {
                        window.location.href = 'trocar-senha.php';
                        return;
                    }

                    if (dados.tipo === 'CLIENTE') {
                        window.location.href = window.location.href;
                    } else {
                        window.location.href = 'home.php';
                    }
                } catch (erro) {
                    escreverMensagemNaTela(
                        'Não foi possível entrar. Recarregue a página e tente de novo.',
                        'erro'
                    );
                }
            }

            botaoLogin.addEventListener('click', entrar);

            formLogin.addEventListener('submit', function (evento) {
                evento.preventDefault();
                entrar();
            });
        });
    </script>
</head>

<body id="page-top">
    <div id="mensagem-upload" class="text-center"></div>
    <!-- Navigation-->
    <script>
        const a = document.getElementById('page-top').innerHTML;
        document.getElementById('page-top').innerHTML = nav() + a;
    </script>
    <!--Produtos da Loja-->
    <section>
        <div class="container " block>            
            <hr>
            <?php
            $produto_dao = new ProdutoController();
            $produto_dao->buscarProdutosLoja();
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
                <div class="col-lg-4 ms-auto text-center">
                    <i class="fa fa-phone fa-3x mb-3 sr-contact"></i>
                    <p>(63) 3554-8989</p>
                </div>
                <div class="col-lg-4 ms-auto text-center">
                    <i class="fab fa-whatsapp fa-3x mb-3 sr-contact"></i>
                    <p>(63) 3554-8989</p>
                </div>
                <div class="col-lg-4 me-auto text-center">
                    <i class="fa fa-envelope fa-3x mb-3 sr-contact"></i>
                    <p>
                        <a href="mailto:your-email@your-domain.com">pequia@yahoo.com</a>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Bootstrap core JavaScript -->
    <!-- Bootstrap core JS --> 
    <script src="../assets/bootstrap-5.3.3-dist/js/bootstrap.bundle.min.js"></script>
    <!-- Third party plugin JS-->
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js"> </script>
    <!-- Core theme JS-->
    <script src="../assets/js/scripts.js?v=4"></script>
    <?php
    $produto_dao = new Componente();
    $produto_dao->modalLogin();
    ?>
</body>

</html>