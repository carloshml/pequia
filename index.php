<?php
require_once __DIR__ . '/config/auth.php';
require_once('controllers/produto-controller.php');

$usuarioSessao = usuarioAtual();
$estaLogado = $usuarioSessao !== null;
$ehAdmin = $estaLogado && (($usuarioSessao['tipo'] ?? '') === 'ADMINISTRADOR');
$erro = isset($_GET['erro']) ? (int) $_GET['erro'] : 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Pequiá — artesanato brasileiro feito à mão, com origem e história.">
    <meta name="author" content="Pequiá">
    <title>Pequiá — Artesanato brasileiro</title>
    <script src="assets/fontawesome-free-5.15.1-web/js/all.js" crossorigin="anonymous"></script>

    <link href="assets/css/styles.css?v=8" rel="stylesheet" />
    <link href="assets/css/estilo.css?v=8" rel="stylesheet" />
    <link href="assets/css/home.css?v=1" rel="stylesheet" />
    <script src="assets/js/script-local.js?v=6"></script>
    <script src="pages/funcoes-sistema.js?v=4"></script>
    <?php echo sessionJs(); ?>
    <script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function () {
            const formLogin = document.getElementById('form-login');
            const botaoLogin = document.getElementById('btn_login');

            async function entrar() {
                if (!formLogin.reportValidity()) {
                    return;
                }

                try {
                    const resposta = await enviarPost(
                        'controllers/usuarios-controller.php',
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
                        window.location.href = 'pages/trocar-senha.php';
                        return;
                    }

                    window.location.href = dados.tipo === 'CLIENTE'
                        ? 'pages/loja.php'
                        : 'pages/home.php';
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
        })
    </script>
</head>

<body id="page-top" class="pagina-inicial">
    <div id="mensagem-upload" class="text-center"></div>

    <?php if ($erro === 1 || $erro === 2): ?>
        <div class="alert alert-warning text-center mb-0 alerta-topo" role="alert">
            <?= $erro === 2
                ? 'Acesso restrito: entre com uma conta de administrador.'
                : 'Faça login para continuar.' ?>
        </div>
    <?php endif; ?>

    <nav class="navbar navbar-expand-lg bg-secondary text-uppercase fixed-top" id="mainNav">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-seedling me-2"></i> Pequiá
            </a>
            <button
                class="navbar-toggler text-uppercase fw-bold bg-primary text-white rounded"
                type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive" aria-controls="navbarResponsive"
                aria-expanded="false" aria-label="Abrir menu">
                Menu <i class="fas fa-bars"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarResponsive">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item mx-0 mx-lg-1">
                        <a class="nav-link py-3 px-0 px-lg-3 rounded" href="pages/loja.php">
                            <i class="fas fa-store me-1"></i> Catálogo
                        </a>
                    </li>
                    <li class="nav-item mx-0 mx-lg-1">
                        <a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="#sobre">
                            Sobre
                        </a>
                    </li>
                    <li class="nav-item mx-0 mx-lg-1">
                        <a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="#contato">
                            Contato
                        </a>
                    </li>

                    <?php if (!$estaLogado): ?>
                        <li class="nav-item mx-0 mx-lg-1">
                            <a class="nav-link nav-link-entrar py-3 px-0 px-lg-3 rounded" href="#"
                                role="button" data-bs-toggle="modal" data-bs-target="#login-modal">
                                <i class="fas fa-user me-1"></i> Entrar
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item mx-0 mx-lg-1">
                            <a class="nav-link py-3 px-0 px-lg-3 rounded"
                                href="<?= $ehAdmin ? 'pages/home.php' : 'pages/compra-listar.php' ?>">
                                <i class="fas <?= $ehAdmin ? 'fa-home' : 'fa-shopping-bag' ?> me-1"></i>
                                <?= $ehAdmin ? 'Painel' : 'Minhas compras' ?>
                            </a>
                        </li>
                        <li class="nav-item mx-0 mx-lg-1">
                            <a class="nav-link py-3 px-0 px-lg-3 rounded"
                                href="<?= htmlspecialchars(urlProjeto('controllers/sair.php'), ENT_QUOTES, 'UTF-8') ?>">
                                <i class="fas fa-sign-out-alt me-1"></i> Sair
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <header class="hero-inicial">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="hero-eyebrow">
                        <i class="fas fa-hand-sparkles me-2"></i>Feito à mão, com história
                    </span>
                    <h1 class="hero-titulo">Artesanato brasileiro para levar cultura para casa</h1>
                    <p class="hero-texto">
                        Peças produzidas por artesãos e comunidades locais, com técnicas que atravessam
                        gerações. Comprar aqui é valorizar quem faz e manter viva a cultura do nosso país.
                    </p>

                    <div class="d-flex flex-wrap gap-3 hero-acoes">
                        <a class="btn btn-light btn-lg" href="pages/loja.php">
                            Ver catálogo <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                        <?php if (!$estaLogado): ?>
                            <a class="btn btn-outline-light btn-lg" href="#" role="button"
                                data-bs-toggle="modal" data-bs-target="#login-modal">
                                Entrar na minha conta
                            </a>
                        <?php else: ?>
                            <a class="btn btn-outline-light btn-lg"
                                href="<?= $ehAdmin ? 'pages/home.php' : 'pages/compra-listar.php' ?>">
                                <?= $ehAdmin ? 'Ir para o painel' : 'Ver minhas compras' ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="hero-selos">
                        <span><i class="fas fa-check-circle"></i> Produção local</span>
                        <span><i class="fas fa-check-circle"></i> Peças únicas</span>
                        <span><i class="fas fa-check-circle"></i> Compra direta</span>
                    </div>
                </div>

                <div class="col-lg-5 d-none d-lg-flex justify-content-center">
                    <div class="hero-destaque">
                        <div class="hero-destaque-icone">
                            <i class="fas fa-seedling"></i>
                        </div>
                        <span class="hero-destaque-rotulo">Pequiá</span>
                        <h2>Do Tocantins para o Brasil</h2>
                        <p>
                            Cada peça carrega o modo de fazer de um povo, a matéria-prima do seu território
                            e a renda de uma família.
                        </p>
                        <div class="hero-destaque-linha"></div>
                        <p class="hero-destaque-frase">
                            “Comprar artesanato é escolher uma história para levar com você.”
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <section class="faixa-beneficios" aria-label="Por que comprar na Pequiá">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="beneficio-item">
                        <i class="fas fa-hand-holding-heart"></i>
                        <div>
                            <strong>Feito à mão</strong>
                            <span>Peças únicas, sem produção em série.</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="beneficio-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong>Origem local</strong>
                            <span>Você compra direto de quem produz.</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="beneficio-item">
                        <i class="fas fa-leaf"></i>
                        <div>
                            <strong>Consumo consciente</strong>
                            <span>Valoriza saberes e matérias-primas do país.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="secao-inicial" id="sobre">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6">
                    <span class="rotulo-secao">Nossa essência</span>
                    <h2 class="titulo-secao">Artesanato com origem, técnica e propósito</h2>
                    <p class="texto-secao">
                        O artesanato é parte do patrimônio cultural de povos e comunidades brasileiras.
                        Representa tradições, costumes e a diversidade natural do nosso território.
                    </p>
                    <p class="texto-secao text-muted">
                        Aqui você encontra um Brasil de respeito e valorização da produção local. Sua
                        decisão de compra ajuda a fomentar a economia local e a manutenção dos povos em
                        seu ambiente de origem.
                    </p>
                    <a class="btn btn-outline-primary" href="pages/loja.php">
                        Conhecer as peças <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>

                <div class="col-lg-6">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="sobre-card">
                                <div class="sobre-card-icone"><i class="fas fa-hands"></i></div>
                                <h3>Saberes tradicionais</h3>
                                <p>Técnicas passadas de geração em geração.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="sobre-card">
                                <div class="sobre-card-icone"><i class="fas fa-map-marked-alt"></i></div>
                                <h3>Produção local</h3>
                                <p>Matéria-prima e trabalho do próprio território.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="sobre-card">
                                <div class="sobre-card-icone"><i class="fas fa-palette"></i></div>
                                <h3>Diversidade</h3>
                                <p>Influências indígenas, africanas, europeias e asiáticas.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="sobre-card sobre-card-destaque">
                                <div class="sobre-card-icone"><i class="fas fa-globe-americas"></i></div>
                                <h3>Do Brasil para você</h3>
                                <p>Peças que contam a história de quem faz.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="secao-produtos" id="novidades">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <span class="rotulo-secao">Vitrine</span>
                    <h2 class="titulo-secao mb-0">Últimos produtos</h2>
                </div>
                <a class="btn btn-outline-primary" href="pages/loja.php">
                    Ver catálogo completo <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>

            <?php
            $produto_dao = new ProdutoController();
            $produto_dao->buscarProdutosTelaInicial();
            ?>
        </div>
    </section>

    <section class="secao-contato" id="contato">
        <div class="container">
            <div class="contato-card">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-5">
                        <span class="rotulo-secao rotulo-claro">Contato</span>
                        <h2 class="titulo-secao text-white">Fale com a gente</h2>
                        <p class="texto-secao text-white-50 mb-0">
                            Tem dúvida sobre uma peça, quer encomendar algo ou saber mais sobre a Pequiá?
                            Estamos por aqui.
                        </p>
                    </div>
                    <div class="col-lg-7">
                        <div class="row g-3">
                            <div class="col-sm-4">
                                <a class="contato-item" href="tel:+556335548989">
                                    <i class="fas fa-phone"></i>
                                    <strong>Telefone</strong>
                                    <span>(63) 3554-8989</span>
                                </a>
                            </div>
                            <div class="col-sm-4">
                                <a class="contato-item" href="https://wa.me/556335548989" target="_blank"
                                    rel="noopener">
                                    <i class="fab fa-whatsapp"></i>
                                    <strong>WhatsApp</strong>
                                    <span>(63) 3554-8989</span>
                                </a>
                            </div>
                            <div class="col-sm-4">
                                <a class="contato-item" href="mailto:pequia@yahoo.com">
                                    <i class="fas fa-envelope"></i>
                                    <strong>E-mail</strong>
                                    <span>pequia@yahoo.com</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="rodape-inicial">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <a class="rodape-marca" href="index.php">
                        <i class="fas fa-seedling me-2"></i>Pequiá
                    </a>
                    <p class="mb-0 small">Artesanato brasileiro, feito à mão e com história.</p>
                </div>
                <nav class="d-flex flex-wrap gap-3" aria-label="Links do rodapé">
                    <a href="pages/loja.php">Catálogo</a>
                    <a href="#sobre">Sobre</a>
                    <a href="#contato">Contato</a>
                </nav>
                <small>&copy; <?= date('Y') ?> Pequiá</small>
            </div>
        </div>
    </footer>

    <!-- Bootstrap core JS -->
    <script src="assets/bootstrap-5.3.3-dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/fontawesome-free-5.15.1-web/js/all.js"></script>
    <script src="assets/js/scripts.js?v=4"></script>

    <!-- Modal de login -->
    <div class="modal fade" id="login-modal" tabindex="-1" aria-labelledby="login-modal-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-login">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-2">
                        <img height="36" src="assets/img/logo.png" alt="Pequiá">
                        <div>
                            <h5 class="modal-title mb-0" id="login-modal-titulo">Entrar</h5>
                            <small class="text-muted">Acesse sua conta Pequiá</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <form id="form-login" method="post" action="controllers/usuarios-controller.php">
                    <?= csrfCampo() ?>
                    <input type="hidden" name="acao" value="login">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="campo_usuario" class="form-label small fw-semibold">Usuário</label>
                            <input type="text" class="form-control" id="campo_usuario" name="usuario"
                                placeholder="Seu usuário" autocomplete="username" required>
                        </div>
                        <div class="mb-2">
                            <label for="campo_senha" class="form-label small fw-semibold">Senha</label>
                            <input type="password" class="form-control" id="campo_senha" name="senha"
                                placeholder="Sua senha" autocomplete="current-password" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 d-grid gap-2">
                        <button type="button" id="btn_login" class="btn btn-primary btn-lg">Entrar</button>
                        <a class="btn btn-outline-secondary" href="pages/login-cliente.php">Criar conta</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>

</html>
