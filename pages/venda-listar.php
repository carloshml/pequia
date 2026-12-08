<?php
require_once __DIR__ . '/../config/auth.php';

// Relatório de vendas: somente administrador.
exigirAdmin();

include_once('../config/bd.class.php');
include_once('../controllers/vendas-controller.php');
include_once('componente-login.php');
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
</head>


<body id="page-top">
    <!-- Navigation-->
    <script>
        const a = document.getElementById('page-top').innerHTML;
        document.getElementById('page-top').innerHTML = nav() + a;
    </script>

    <div class="container">
        <h1> Vendas</h1>
        <div>
            <?php
            $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
            $vendaDAO = new VendaController();
            $vendaDAO->buscarVendas($pagina);
            ?>
        </div>
    </div>
    <!-- Bootstrap core JavaScript -->
    <!-- Bootstrap core JS -->


    <script src="../assets/bootstrap-5.3.3-dist/js/bootstrap.bundle.min.js"></script>
    <!-- Third party plugin JS-->
    <script src="../assets/fontawesome-free-5.15.1-web/js/all.js"> </script>
    <!-- Core theme JS-->
    <script src="../assets/js/scripts.js?v=4"></script>
</body>

</html>