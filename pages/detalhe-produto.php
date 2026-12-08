<?php
require_once __DIR__ . '/../config/auth.php';

$usuarioLogado = usuarioAtual() !== null;
require_once('componente-login.php');
require_once('../config/bd.class.php');
require_once('../controllers/produto-controller.php');
require_once('../modal/venda_item.php');

$nome_produto = '';
$id_produto = null;
if (!empty($_GET['id_produto'])) {
    $id_produto = $_GET['id_produto'];
}
if (!empty($_GET['nome_produto'])) {
    $nome_produto = $_GET['nome_produto'];
}
$com_abrir_compra = 0;
if (!empty($_GET['com_abrir_compra'])) {
    if ($_GET['com_abrir_compra'] > 0) {
        $com_abrir_compra = $_GET['com_abrir_compra'];
    }
}
$error = 0;
if (!empty($_GET['error'])) {
    if ($_GET['error'] > 0) {
        $error = $_GET['error'];
    }
}
$retorno = $_SESSION['vendas'] ?? null;
$vendas = [];
if (is_string($retorno) && $retorno !== '') {
    $vendas = unserialize($retorno, ['allowed_classes' => [VendaItem::class]]);
    if (!is_array($vendas)) {
        $vendas = [];
    }
}
$vendasJson = json_encode($vendas);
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
    <script src="../assets/js/script-local.js?v=3"></script>
    <?php echo sessionJs(); ?>
    <script language="JavaScript" src="funcoes-sistema.js?v=3"></script>
    <script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function () {
            const params = new URLSearchParams(window.location.search);
            const adicionado = params.get("adicionado");
            if (adicionado) {
                escreverMensagemNaTela('Produto Adicionado');
            }
            const produtos = <?= $vendasJson ?>;
            let produtosEscrito = '';

            function escaparHtml(texto) {
                return String(texto).replace(/[&<>"']/g, function (caractere) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#39;'
                    }[caractere];
                });
            }

            function formatarMoeda(valor) {
                return Number(valor || 0).toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function mostrarProdutos() {
                const lista = document.getElementById('descricao_compra');
                const total = document.getElementById('carrinho-total-valor');
                const painel = document.getElementById('painel-compra');
                const revisar = document.getElementById('carrinho-revisar');

                if (!produtos.length) {
                    lista.innerHTML =
                        '<div class="carrinho-vazio">' +
                        '<i class="fas fa-shopping-cart"></i>' +
                        '<p class="mb-0">Seu carrinho está vazio.</p>' +
                        '</div>';
                    total.textContent = 'R$ 0,00';
                    revisar.classList.add('d-none');
                    painel.style.display = 'flex';
                    return;
                }

                let soma = 0;
                produtosEscrito = '';

                produtos.forEach(function (element) {
                    const valor = Number(element.vl_total) || 0;
                    soma += valor;

                    const acao = '../controllers/adicionar_venda_item.php' +
                        '?id_produto=' + encodeURIComponent(element.id_produto) +
                        '&preco_venda=' + encodeURIComponent(element.preco_venda) +
                        '&com_abrir_compra=1' +
                        '&nome_produto=' + encodeURIComponent(element.titulo);

                    produtosEscrito +=
                        '<div class="carrinho-item">' +
                        '<div class="carrinho-item-topo">' +
                        '<span class="carrinho-item-nome">' + escaparHtml(element.titulo) + '</span>' +
                        '<span class="carrinho-item-total">R$ ' + formatarMoeda(valor) + '</span>' +
                        '</div>' +
                        '<div class="carrinho-item-acoes">' +
                        '<form method="post" action="' + acao + '">' +
                        '<input type="hidden" name="quantidade" value="-1">' +
                        '<button type="submit" class="carrinho-btn carrinho-menos" aria-label="Diminuir quantidade">' +
                        '<i class="fas fa-minus"></i>' +
                        '</button>' +
                        '</form>' +
                        '<span class="carrinho-quantidade">' + escaparHtml(element.quantidade) + '</span>' +
                        '<form method="post" action="' + acao + '">' +
                        '<input type="hidden" name="quantidade" value="1">' +
                        '<button type="submit" class="carrinho-btn carrinho-mais" aria-label="Aumentar quantidade">' +
                        '<i class="fas fa-plus"></i>' +
                        '</button>' +
                        '</form>' +
                        '</div>' +
                        '</div>';
                });

                lista.innerHTML = produtosEscrito;
                total.textContent = 'R$ ' + formatarMoeda(soma);
                revisar.classList.remove('d-none');
                painel.style.display = 'flex';
            }

            function fecharPainel() {
                document.getElementById('painel-compra').style.display = 'none';
            }

            $('.btn_ver_compra').click(function () {
                mostrarProdutos();
            });

            $('#btn-fechar-painel-compra').click(fecharPainel);

            $('#painel-compra').on('click', function (evento) {
                if (evento.target === this) {
                    fecharPainel();
                }
            });

            $(document).keydown(function (evento) {
                if (evento.key === 'Escape') {
                    fecharPainel();
                }
            });

            if (<?= $com_abrir_compra ?> > 0) {
                mostrarProdutos();
            }

            if (<?= $error ?> > 0) {
                let mensagem = '';
                let corpoAviso = '';
                if (<?= $error ?> === 1) {
                    mensagem = 'Login é Necessário!';
                }
                escreverMensagemNaTela(mensagem);
                console.log('elementoAviso', elementoAviso);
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
    <div style="position: relative;">
        <div id="corpo_aviso" class="corpo-aviso" style="display: none;"> </div>
    </div>
    <!-- Navigation-->
    <script>
        const a = document.getElementById('page-top').innerHTML;
        document.getElementById('page-top').innerHTML = nav() + a;
    </script>
    <div class="modal-overlay" id="painel-compra">
        <div class="modal-content-total" role="dialog" aria-modal="true" aria-labelledby="painel-compra-titulo">
            <div class="modal-header">
                <h4 id="painel-compra-titulo"><i class="fas fa-shopping-cart me-2"></i>Seu carrinho</h4>
                <button type="button" id="btn-fechar-painel-compra" class="modal-close" aria-label="Fechar">&times;</button>
            </div>
            <div id="descricao_compra" class="carrinho-lista">
                <!-- Conteúdo dinâmico aqui -->
            </div>
            <div class="modal-footer">
                <div class="carrinho-total">
                    <span>Total</span>
                    <strong id="carrinho-total-valor">R$ 0,00</strong>
                </div>
                <a href="venda-finalizar.php" id="carrinho-revisar" class="btn-total btn-success">Revisar</a>
            </div>
        </div>
    </div>
    <section>
        <div class="container">
            <div class="row">
                <div class="col-md-2 d-none d-md-block">
                </div>
                <div class="col">
                    <?php
                    $produto = new ProdutoController();
                    $produto->buscarProdutoParaVenda($id_produto, $usuarioLogado);
                    ?>
                </div>
                <div class="col-md-2 d-none d-md-block">
                </div>
            </div>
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
    <!--  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script> -->
    <script src="../assets/js/jquery-3.5.1.min.js"></script>
    <script src="../assets/bootstrap-5.3.3-dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js"> </script>
    <!-- Core theme JS-->
    <script src="../assets/js/scripts.js?v=3"></script>
    <!-- MODAL-->
    <?php
    $produto_dao = new Componente();
    $produto_dao->modalLogin();
    ?>
</body>

</html>