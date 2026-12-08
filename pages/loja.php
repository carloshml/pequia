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
    <link href="../assets/css/styles.css" rel="stylesheet" />
    <link href="../assets/css/estilo.css?v=7" rel="stylesheet" />
    <script src="../assets/js/script-local.js?v=2"></script>
    <?php echo sessionJs(); ?>
    <script language="JavaScript" src="funcoes-sistema.js?v=3"></script>
    <script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function () {
            const mesangem = <?= json_encode($mesangem) ?>;
            if (mesangem === 'sucessoCompra') {
                escreverMensagemNaTela('Parabéns sua compra foi finalizada!');
            }
            $('#btn_login').click(function () {
                // POST: a senha vai no corpo, nunca na URL.
                const dadosLogin = $('#form-login').serialize();
                $.ajax({
                    url: '../controllers/usuarios-controller.php',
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
                                window.location.href = 'trocar-senha.php';
                                return;
                            }

                            if (data['tipo'] === 'CLIENTE') {
                                window.location.href = window.location.href;
                            } else {
                                window.location.href = 'home.php';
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
            });

            // Enter no formulário também entra pelo AJAX (sem recarregar a
            // página nem mandar os campos pela URL).
            $('#form-login').on('submit', function (evento) {
                evento.preventDefault();
                $('#btn_login').click();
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

    <!-- Bootstrap core JavaScript -->
    <!-- Bootstrap core JS --> 
    <script src="../assets/js/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/js/bootstrap.bundle.min.js"></script>
    <!-- Third party plugin JS-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-easing/1.4.1/jquery.easing.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js"></script>
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js"> </script>
    <!-- Core theme JS-->
    <script src="../assets/js/scripts.js"></script>
    <?php
    $produto_dao = new Componente();
    $produto_dao->modalLogin();
    ?>
</body>

</html>