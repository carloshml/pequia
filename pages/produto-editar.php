<?php
require_once __DIR__ . '/../config/auth.php';

// Editar produto: somente administrador.
exigirAdmin();

include_once('../dao/produto-dao.php');
include_once('componente-login.php');

if (empty($_GET['id'])) {
    irPara(urlProjeto('pages/produtos-modulo.php'));
}

$id_produto = (int) $_GET['id'];
$produtoJson = (new ProdutoDao())->buscarProdutoPeloId($id_produto);
$dadosProduto = is_string($produtoJson) ? json_decode($produtoJson, true) : null;

if (!is_array($dadosProduto) || empty($dadosProduto['id'])) {
    irPara(urlProjeto('pages/produtos-modulo.php'));
}

$temEditar = 1;
$valor = static fn (string $chave): string => htmlspecialchars(
    (string) ($dadosProduto[$chave] ?? ''),
    ENT_QUOTES,
    'UTF-8'
);
$fotoAtual = (string) ($dadosProduto['base64'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Pequiá — Editar Produto</title>
    <link rel="icon" type="image/x-icon" href="assets/img/favicon.ico" />
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js" crossorigin="anonymous"></script>
    <link href="../assets/css/styles.css?v=8" rel="stylesheet" />
    <link href="../assets/css/estilo.css?v=7" rel="stylesheet" />
    <script src="../assets/js/script-local.js?v=6"></script>
    <?php echo sessionJs(); ?>
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function () {
            const campoImagem = document.getElementById('imagem_file');

            if (!campoImagem) {
                return;
            }

            campoImagem.addEventListener('change', function (event) {
                const arquivo = event.target.files[0];
                const preview = document.getElementById('imagem-produto-preview');
                const vazio = document.getElementById('preview-vazio');

                if (arquivo && arquivo.type.startsWith('image/')) {
                    const leitor = new FileReader();

                    leitor.onload = function (e) {
                        preview.src = e.target.result;
                        preview.classList.remove('d-none');
                        vazio.classList.add('d-none');
                    };

                    leitor.readAsDataURL(arquivo);
                } else {
                    preview.src = '';
                    preview.classList.add('d-none');
                    vazio.classList.remove('d-none');
                }
            });
        });
    </script>
</head>

<body id="page-top">
    <!-- Navigation-->
    <script>
        const a = document.getElementById('page-top').innerHTML;
        document.getElementById('page-top').innerHTML = nav() + a;
    </script>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">
                <i class="fas fa-pencil-alt me-2"></i>Editar Produto
            </h1>
            <a href="produtos-modulo.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form method="post"
                    action="../controllers/produto-cadastrar.php?temEdicao=<?= $temEditar ?>&id_produto=<?= $id_produto ?>"
                    id="formCadastrarse" enctype="multipart/form-data">
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="mb-3">
                                <label for="nome_produto" class="form-label">Nome do produto</label>
                                <input id="nome_produto" name="produto" class="form-control" type="text"
                                    maxlength="50" value="<?= $valor('titulo') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="subtitulo" class="form-label">Subtítulo</label>
                                <input id="subtitulo" name="subtitulo" class="form-control" type="text"
                                    maxlength="50" value="<?= $valor('subtitulo') ?>">
                            </div>

                            <div class="mb-3">
                                <label for="descricao" class="form-label">Descrição</label>
                                <textarea id="descricao" name="descricao" maxlength="250" rows="4"
                                    class="form-control"><?= $valor('descricao') ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="preco_venda" class="form-label">Preço (R$)</label>
                                <input type="number" id="preco_venda" name="precovenda" class="form-control"
                                    min="0" step="0.01" value="<?= $valor('preco_venda') ?>" required>
                            </div>

                            <h2 class="h6 text-muted mt-4 mb-3">Tags</h2>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="tag1" class="form-label">Tag 1</label>
                                    <input id="tag1" name="tag1" class="form-control" maxlength="35"
                                        value="<?= $valor('tag1') ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="tag2" class="form-label">Tag 2</label>
                                    <input id="tag2" name="tag2" class="form-control" maxlength="35"
                                        value="<?= $valor('tag2') ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="tag3" class="form-label">Tag 3</label>
                                    <input id="tag3" name="tag3" class="form-control" maxlength="35"
                                        value="<?= $valor('tag3') ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="tag4" class="form-label">Tag 4</label>
                                    <input id="tag4" name="tag4" class="form-control" maxlength="35"
                                        value="<?= $valor('tag4') ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="tag5" class="form-label">Tag 5</label>
                                    <input id="tag5" name="tag5" class="form-control" maxlength="35"
                                        value="<?= $valor('tag5') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="border rounded-3 bg-light p-3 text-center">
                                <?php if ($fotoAtual !== ''): ?>
                                    <img id="imagem-atual" class="img-fluid rounded"
                                        src="data:image/jpeg;base64,<?= $fotoAtual ?>"
                                        alt="Imagem atual do produto" style="max-height: 260px;">
                                <?php else: ?>
                                    <div class="text-muted py-5">
                                        <i class="fas fa-image fa-2x mb-2"></i>
                                        <p class="mb-0">Sem imagem cadastrada</p>
                                    </div>
                                <?php endif; ?>

                                <div id="preview-vazio" class="text-muted py-4 d-none">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <p class="mb-0">Nenhuma nova imagem selecionada</p>
                                </div>
                                <img id="imagem-produto-preview" class="img-fluid rounded d-none"
                                    alt="Pré-visualização da nova imagem" style="max-height: 260px;">
                            </div>

                            <div class="mt-3">
                                <label for="imagem_file" class="form-label">
                                    <?= $fotoAtual === '' ? 'Foto do produto' : 'Trocar a foto (opcional)' ?>
                                </label>
                                <input type="file" id="imagem_file" name="imagem" class="form-control" accept="image/*"
                                    <?= $fotoAtual === '' ? 'required' : '' ?>>
                                <div class="form-text">
                                    <?= $fotoAtual === '' ? 'Obrigatória: este produto ainda não tem foto.' : 'Sem escolher um arquivo, a foto atual é mantida.' ?>
                                    JPG, PNG ou WebP até 20 MB.
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-end gap-2">
                        <a href="produtos-modulo.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-1"></i>Salvar alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/bootstrap-5.3.3-dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js"></script>
</body>

</html>
