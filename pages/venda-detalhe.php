<?php
require_once __DIR__ . '/../config/auth.php';

// Detalhe de venda: somente administrador.
exigirAdmin();

include_once('../controllers/vendas-controller.php');
include_once('componente-login.php');

$venda_id = isset($_GET['venda_id']) ? (int) $_GET['venda_id'] : 0;
$observacaoStatus = isset($_GET['observacao']) ? (int) $_GET['observacao'] : -1;

$vendaAtual = $venda_id > 0 ? (new VendaDAO())->buscarVendaPorId($venda_id) : null;
$statusAtual = $vendaAtual?->status ?? 'ABERTA';

$observacaoMensagem = match ($observacaoStatus) {
    1 => ['texto' => 'Observação do vendedor salva.', 'tipo' => 'sucesso'],
    0 => ['texto' => 'Não foi possível salvar a observação.', 'tipo' => 'erro'],
    default => null,
};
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
    <script src="funcoes-sistema.js?v=3"></script>
    <?php echo sessionJs(); ?>
    <?php if ($observacaoMensagem !== null): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                escreverMensagemNaTela(
                    <?= json_encode($observacaoMensagem['texto'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    <?= json_encode($observacaoMensagem['tipo']) ?>
                );
            });
        </script>
    <?php endif; ?>
</head>


<body id="page-top">
    <div id="mensagem-upload" class="text-center"></div>
    <!-- Navigation-->
    <script>
        const a = document.getElementById('page-top').innerHTML;
        document.getElementById('page-top').innerHTML = nav() + a;
    </script>
    <div class="container mt-4">
        <div class="row align-items-center mb-4">
            <!-- Título da página -->
            <div class="col-md-6 col-sm-12">
                <h1 class="mb-0">Venda</h1>
            </div>

            <!-- Formulário de alteração de status -->
            <div class="col-md-6 col-sm-12 text-md-end mt-2 mt-md-0">
                <form id="alterar-status" action="../controllers/venda-atualizar-status.php" method="POST"
                    class="d-flex flex-wrap align-items-center justify-content-md-end">
                    <?= csrfCampo() ?>
                    <input type="hidden" name="venda_id" value="<?php echo htmlspecialchars($venda_id); ?>">

                    <label for="status" class="me-2">Alterar Status:</label>
                    <select name="status" id="status" class="form-select w-auto me-2">
                        <?php foreach (['ABERTA', 'FECHADA', 'CANCELADA'] as $opcao): ?>
                            <option value="<?= $opcao ?>" <?= $statusAtual === $opcao ? 'selected' : '' ?>>
                                <?= $opcao ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn btn-primary">Atualizar</button>
                </form>
            </div>
        </div>

        <!-- Conteúdo da venda -->
        <div>
            <?php
            $vendaDAO = new VendaController();
            $vendaDAO->byid($venda_id);
            ?>
        </div>
    </div>

    <!-- Bootstrap core JavaScript -->
    <!-- Bootstrap core JS -->
    <!--  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script> -->

    <script src="../assets/js/jquery-3.5.1.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
    <script src="../assets/bootstrap-5.3.3-dist/js/bootstrap.bundle.min.js"></script>
    <!-- Third party plugin JS-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-easing/1.4.1/jquery.easing.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js"></script>
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js"> </script>
    <!-- Core theme JS-->
    <script src="../assets/js/scripts.js?v=3"></script>
</body>

</html>