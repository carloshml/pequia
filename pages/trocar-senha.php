<?php
require_once __DIR__ . '/../config/auth.php';

exigirLogin();

$usuario = usuarioAtual();
$pendente = trocaSenhaPendente();
$ok = isset($_GET['ok']);
$erro = isset($_GET['erro']) ? (int) $_GET['erro'] : 0;

$mensagensErro = [
    1 => 'A senha atual está incorreta.',
    2 => 'As senhas novas não conferem.',
    3 => 'A nova senha precisa ter pelo menos 6 caracteres.',
    4 => 'Não foi possível salvar a nova senha. Tente novamente.',
];

$destino = ($usuario['tipo'] ?? '') === 'ADMINISTRADOR'
    ? urlProjeto('pages/home.php')
    : urlProjeto('pages/loja.php');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Pequiá — Trocar senha</title>
    <link href="../assets/css/styles.css" rel="stylesheet" />
    <link href="../assets/css/estilo.css?v=7" rel="stylesheet" />
    <script src="../assets/js/script-local.js?v=2"></script>
    <script src="funcoes-sistema.js?v=3"></script>
    <?php echo sessionJs(); ?>
    <?php if ($ok): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                escreverMensagemNaTela('Senha alterada com sucesso.');
                setTimeout(function () {
                    window.location.href = <?= json_encode($destino, JSON_UNESCAPED_SLASHES) ?>;
                }, 2200);
            });
        </script>
    <?php endif; ?>
</head>

<body id="page-top">
    <div id="mensagem-upload" class="text-center"></div>
    <script>
        const a = document.getElementById('page-top').innerHTML;
        document.getElementById('page-top').innerHTML = nav() + a;
    </script>

    <div class="container" style="max-width: 560px;">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-1">Trocar senha</h1>
                <p class="text-muted">Olá, <?= htmlspecialchars((string) ($usuario['nome'] ?? '')) ?>.</p>

                <?php if ($pendente && !$ok): ?>
                    <div class="alert alert-warning" role="alert">
                        O administrador exigiu a troca da senha antes de continuar.
                    </div>
                <?php endif; ?>

                <?php if ($ok): ?>
                    <div class="alert alert-success" role="alert">Senha alterada com sucesso.</div>
                    <a href="<?= htmlspecialchars($destino) ?>" class="btn btn-primary">Continuar</a>
                <?php else: ?>
                    <?php if (isset($mensagensErro[$erro])): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($mensagensErro[$erro]) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="../controllers/trocar-senha.php">
                        <?= csrfCampo() ?>

                        <div class="form-group">
                            <label for="senha_atual">Senha atual</label>
                            <input type="password" class="form-control" id="senha_atual" name="senha_atual"
                                autocomplete="current-password" required>
                        </div>

                        <div class="form-group">
                            <label for="senha_nova">Nova senha</label>
                            <input type="password" class="form-control" id="senha_nova" name="senha_nova"
                                minlength="6" autocomplete="new-password" required>
                        </div>

                        <div class="form-group">
                            <label for="senha_nova2">Repita a nova senha</label>
                            <input type="password" class="form-control" id="senha_nova2" name="senha_nova2"
                                minlength="6" autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Salvar nova senha</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../assets/js/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js"></script>
    <script src="../assets/js/scripts.js"></script>
</body>

</html>
