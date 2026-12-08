<?php
$usuarioLogado = isset($_SESSION['id_usuario']);
require_once __DIR__ . '/../config/bd.class.php';
require_once __DIR__ . '/../modal/produtos.php';
require_once __DIR__ . '/../dao/produto-dao.php';

class ProdutoController
{

    public function buscarProdutosLoja()
    {

        $id_produto = null;
        $tag1 = null;
        $tag2 = null;
        $tag3 = null;
        $tag4 = null;
        $tag5 = null;
        $descricao = null;
        $subtitulo = null;
        $titulo = null;
        $localFoto = null;
        $data_publicacao = '';
        $nome_autor = null;
        $fileFoto = null;
        $preco_venda = null;
        try {
            $pdo = Banco::conectar();
            $sql = "  SELECT  produtos.id as id_produto,  tag1, tag2, tag3, tag4, tag5,  descricao, subtitulo, titulo, localFoto"
                . " , data_publicacao ,  usuarios.nome as nome_autor , fileFoto, preco_venda "
                . "  FROM produtos inner join usuarios  on   produtos.id_usuario_publicacao =  usuarios.id   "
                . "  WHERE produtos.preco_venda > 0 "
                . "  ORDER BY produtos.id DESC limit  6;";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $stmt->bindColumn('id_produto', $id_produto);
            $stmt->bindColumn('tag1', $tag1);
            $stmt->bindColumn('tag2', $tag2);
            $stmt->bindColumn('tag3', $tag3);
            $stmt->bindColumn('tag4', $tag4);
            $stmt->bindColumn('tag5', $tag5);
            $stmt->bindColumn('descricao', $descricao);
            $stmt->bindColumn('subtitulo', $subtitulo);
            $stmt->bindColumn('titulo', $titulo);
            $stmt->bindColumn('data_publicacao', $data_publicacao);
            $stmt->bindColumn('nome_autor', $nome_autor);
            $stmt->bindColumn('localFoto', $localFoto);
            $stmt->bindColumn('fileFoto', $fileFoto);
            $stmt->bindColumn('preco_venda', $preco_venda);
            echo '<div class="row">';
            while ($row = $stmt->fetch(PDO::FETCH_BOUND)) {
                $array = array(
                    "id_produto" => $id_produto,
                    "tag1" => $tag1,
                    "tag2" => $tag2,
                    "tag3" => $tag3,
                    "tag4" => $tag4,
                    "tag5" => $tag5,
                    "descricao" => $descricao,
                    "subtitulo" => $subtitulo,
                    "titulo" => $titulo,
                    "localFoto" => $localFoto,
                    "fileFoto" => $fileFoto
                );

                $foto_content = $fileFoto;
                if (is_resource($foto_content)) {
                    $foto_content = stream_get_contents($foto_content);
                }
                $base64 = $foto_content ? base64_encode($foto_content) : '';

                echo '<div class="col-12 col-sm-6 col-lg-4 mb-4">';
                echo '  <div class="card h-100 shadow-sm">';
                echo '    <img class="card-img-top" src="data:image/jpeg;base64,' . $base64 . '" alt="' . htmlspecialchars($titulo) . '" style="height: 232px; width: 100%; object-fit: cover;">';
                echo '    <div class="card-body">';
                echo '      <div class="d-flex align-items-start justify-content-between mb-2">';
                echo '          <a class="text-primary fw-bold me-2" style="flex: 1 1 auto; min-width: 0;" href="detalhe-produto.php?id_produto=' . $id_produto . '&nome_produto=' . urlencode($titulo) . '" >';
                echo htmlspecialchars($titulo);
                echo '         </a>';
                echo '          <a class="btn btn-success btn-sm" style="flex: 0 0 auto;" href="detalhe-produto.php?id_produto=' . $id_produto . '&nome_produto=' . urlencode($titulo) . '" >Comprar</a>';
                echo '      </div>';
                echo '      <h6 class="card-subtitle mb-2 text-muted">' . htmlspecialchars($subtitulo) . '</h6>';
                echo '      <p class="card-text fw-bold text-primary mb-2">R$ ' . number_format((float) $preco_venda, 2, ',', '.') . '</p>';
                echo '      <p class="card-text">' . htmlspecialchars($descricao) . '</p>';
                echo '      <ul class="list-unstyled">';
                foreach ([$tag1, $tag2, $tag3, $tag4, $tag5] as $tag) {
                    if (!empty($tag)) {
                        echo '<li><i class="fas fa-tag text-secondary me-2"></i>' . htmlspecialchars($tag) . '</li>';
                    }
                }
                echo '      </ul>';
                echo '    </div>';
                echo '    <div class="card-footer text-muted small">';
                echo '      Publicado em ' . date('d/m/Y', strtotime($data_publicacao)) . ' por ' . htmlspecialchars($nome_autor);
                echo '    </div>';
                echo '  </div>';
                echo '</div>';

            }
            echo '</div>';
        } catch (PDOException $e) {
            echo '<hr class="divider my-4" />';
            return $e->getMessage();
        }
        Banco::desconectar();
    }

    public function buscarProdutosParaEdicao()
    {
        $produtoDao = new ProdutoDao();
        $produtos = $produtoDao->buscarProdutos();

        echo '<div class="row">';

        foreach ($produtos as $produto) {
            // Processa imagem
            $foto_content = $produto->fileFoto;
            if (is_resource($foto_content)) {
                $foto_content = stream_get_contents($foto_content);
            }
            $base64 = $foto_content ? base64_encode($foto_content) : '';

            echo '<div class="col-md-4 mb-4">';
            echo '  <div class="card h-100 shadow-sm">';
            echo '    <img class="card-img-top" src="data:image/jpeg;base64,' . $base64 . '" alt="' . htmlspecialchars($produto->titulo) . '"';
            echo '                                   style="object-fit: cover; height: 200px;">';
            echo '    <div class="card-body">';
            echo '      <h5 class="card-title">' . htmlspecialchars($produto->titulo) . '</h5>';
            echo '      <h6 class="card-subtitle mb-2 text-muted">' . htmlspecialchars($produto->subtitulo) . '</h6>';
            echo '      <p class="mb-2"><strong>R$ ' . number_format((float) $produto->preco_venda, 2, ',', '.') . '</strong>';
            if ((float) $produto->preco_venda <= 0) {
                echo ' <span class="badge bg-warning text-dark">Oculto na loja</span>';
            }
            echo '      </p>';
            echo '      <p class="card-text">' . htmlspecialchars($produto->descricao) . '</p>';
            echo '      <ul class="list-unstyled">';
            foreach (['tag1', 'tag2', 'tag3', 'tag4', 'tag5'] as $tag) {
                if (!empty($produto->$tag)) {
                    echo '<li><i class="fas fa-tag text-secondary me-1"></i>' . htmlspecialchars($produto->$tag) . '</li>';
                }
            }
            echo '      </ul>';
            echo '    </div>';
            echo '    <div class="card-footer d-flex justify-content-between align-items-center">';
            echo '      <small class="text-muted">Publicado em: ' . date('d/m/Y', strtotime($produto->data_publicacao)) . '</small>';
            echo '      <a href="produto-editar.php?id=' . $produto->id . '" class="btn btn-sm btn-outline-primary">';
            echo '        <i class="fas fa-edit"></i> Editar';
            echo '      </a>';
            echo '    </div>';
            echo '  </div>';
            echo '</div>';
        }

        echo '</div>';
    }

    public function buscarProdutosTelaInicial()
    {
        $produto = new Produto();
        $fileFoto = null;
        $preco_venda = null;
        try {
            $pdo = Banco::conectar();
            $sql = "SELECT  id,  tag1, tag2, tag3, descricao, subtitulo, titulo, localFoto, fileFoto, preco_venda "
                . " FROM produtos WHERE preco_venda > 0 ORDER BY produtos.id DESC limit  6;";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $stmt->bindColumn('id', $produto->id);
            $stmt->bindColumn('tag1', $produto->tag1);
            $stmt->bindColumn('tag2', $produto->tag2);
            $stmt->bindColumn('tag3', $produto->tag3);
            $stmt->bindColumn('descricao', $produto->descricao);
            $stmt->bindColumn('subtitulo', $produto->subtitulo);
            $stmt->bindColumn('titulo', $produto->titulo);
            $stmt->bindColumn('localFoto', $produto->localFoto);
            $stmt->bindColumn('fileFoto', $fileFoto);
            $stmt->bindColumn('preco_venda', $preco_venda);
            $foto_content = $fileFoto;

            echo '<div class="row g-4">';
            while ($stmt->fetch(PDO::FETCH_BOUND)) {
                $foto_content = $fileFoto;
                if (is_resource($foto_content)) {
                    $foto_content = stream_get_contents($foto_content);
                }
                $base64 = $foto_content ? base64_encode($foto_content) : '';

                echo '<div class="col-12 col-sm-6 col-lg-4">';
                echo '  <div class="card h-100 shadow-sm border-0">';
                echo '    <img src="data:image/jpeg;base64,' . $base64 . '" class="card-img-top" alt="' . htmlspecialchars($produto->titulo) . '" style="height: 200px; object-fit: cover;">';
                echo '    <div class="card-body d-flex flex-column">';
                echo '      <h5 class="card-title text-primary">' . htmlspecialchars($produto->titulo) . '</h5>';
                echo '      <p class="card-text fw-bold text-primary mb-1">R$ ' . number_format((float) $preco_venda, 2, ',', '.') . '</p>';
                echo '      <p class="card-text text-muted" style="flex-grow:1;">' . htmlspecialchars($produto->subtitulo) . '</p>';
                echo '      <a href="pages/detalhe-produto.php?id_produto=' . $produto->id . '" class="btn btn-outline-primary mt-auto w-100">Ver Detalhes</a>';
                echo '    </div>';
                echo '  </div>';
                echo '</div>';
            }
            echo '</div>';

        } catch (PDOException $e) {
            echo $e->getMessage();
        }
        Banco::desconectar();
    }

    public function abrirProduto($id_produto)
    {
        header('Location: detalhe-produto.php?id_produto=' . $id_produto);
    }

    public function numeroTotal()
    {
        try {
            $total = null;
            $pdo = Banco::conectar();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sql = "SELECT COUNT(id) as total FROM produtos;";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $stmt->bindColumn('total', $total);
            $stmt->fetch(PDO::FETCH_BOUND);
            return $total;
            Banco::desconectar();
        } catch (Exception $e) {
            echo 'Exceção capturada: ' . $e->getMessage() . "\n";
        }
    }

    public function buscarProdutoParaVenda($id_produto, $usuarioLogado)
    {
        $produto = new Produto();
        $produto->id = null;
        $produto->tag1 = null;
        $produto->tag2 = null;
        $produto->tag3 = null;
        $produto->tag4 = null;
        $produto->tag5 = null;
        $produto->descricao = null;
        $produto->subtitulo = null;
        $produto->titulo = null;
        $produto->localFoto = '';
        $produto->data_publicacao = '';
        $nome_autor = null;
        $fileFoto = null;
        $base64 = null;
        $ehAdmin = isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'ADMINISTRADOR';
        $encontrado = false;

        try {
            $pdo = Banco::conectar();
            $sql = "SELECT  produtos.id as id,   tag1, tag2, tag3, tag4, tag5, descricao, subtitulo,"
                . "  titulo, localFoto ,  usuarios.nome as nome_autor , preco_venda, produtos.fileFoto"
                . "  FROM produtos inner join usuarios  on   produtos.id_usuario_publicacao =  usuarios.id   "
                . "  where produtos.id = ?";

            // Preço zero é rascunho: só o administrador pode visualizar.
            if (!$ehAdmin) {
                $sql .= " AND produtos.preco_venda > 0";
            }

            $sql .= ";";
            $stmt = $pdo->prepare($sql);
            $stmt->bindColumn('id', $produto->id);
            $stmt->bindColumn('tag1', $produto->tag1);
            $stmt->bindColumn('tag2', $produto->tag2);
            $stmt->bindColumn('tag3', $produto->tag3);
            $stmt->bindColumn('tag4', $produto->tag4);
            $stmt->bindColumn('tag5', $produto->tag5);
            $stmt->bindColumn('descricao', $produto->descricao);
            $stmt->bindColumn('subtitulo', $produto->subtitulo);
            $stmt->bindColumn('titulo', $produto->titulo);
            $stmt->bindColumn('localFoto', $produto->localFoto);
            $stmt->bindColumn('preco_venda', $produto->preco_venda);
            $stmt->bindColumn('nome_autor', $nome_autor);
            $stmt->bindColumn('fileFoto', $fileFoto);
            $stmt->execute(array($id_produto));
            $foto_content = $fileFoto;


            while ($stmt->fetch(PDO::FETCH_BOUND)) {
                $encontrado = true;
                // Convert image blob to base64 after binding
                $foto_content = $fileFoto;
                if (is_resource($foto_content)) {
                    $foto_content = stream_get_contents($foto_content);
                }
                $base64 = $foto_content ? base64_encode($foto_content) : '';


                echo '<div class="container my-4">';
                echo '  <div class="card shadow-lg">';
                echo '    <div class="row g-0">';
                echo '      <div class="col-md-4 text-center p-3">';
                echo '        <img src="data:image/jpeg;base64,' . $base64 . '" class="img-fluid rounded" alt="' . htmlspecialchars($produto->titulo) . '">';
                echo '      </div>';
                echo '      <div class="col-md-8">';
                echo '        <div class="card-body">';
                echo '          <h3 class="card-title text-primary">' . htmlspecialchars($produto->titulo) . '</h3>';
                echo '          <h5 class="card-subtitle mb-2 text-muted">' . htmlspecialchars($produto->subtitulo) . '</h5>';
                echo '          <p class="card-text">' . htmlspecialchars($produto->descricao) . '</p>';

                echo '          <ul class="list-inline">';
                foreach ([$produto->tag1, $produto->tag2, $produto->tag3, $produto->tag4, $produto->tag5] as $tag) {
                    if (!empty($tag)) {
                        echo '<li class="list-inline-item badge bg-secondary me-1">' . htmlspecialchars($tag) . '</li>';
                    }
                }
                echo '          </ul>';

                echo '          <p class="mt-3"><strong>Preço:</strong> R$ ' . number_format($produto->preco_venda, 2, ',', '.') . '</p>';
                echo '          <p class="text-muted small">Publicado por ' . htmlspecialchars($nome_autor) . ' em ' . date('d/m/Y', strtotime($produto->data_publicacao)) . '</p>';

                echo '          <form method="post" action="../controllers/adicionar_venda_item.php?id_produto=' . $produto->id
                    . '&preco_venda=' . $produto->preco_venda
                    . '&nome_produto=' . urlencode($produto->titulo) . '" enctype="multipart/form-data" class="mt-3">';

                echo '            <div class="d-flex flex-wrap align-items-center">';
                echo '              <label for="quantidade" class="visually-hidden">Quantidade</label>';
                echo '              <input type="number" id="quantidade" name="quantidade" value="1" class="form-control me-2" style="width: 90px;" required>';

                $atributosLogin = !$usuarioLogado
                    ? ' data-requer-login="1" aria-disabled="true" title="Olá, para essa ação é necessário o login" data-bs-toggle="tooltip" data-bs-placement="top"'
                    : '';

                echo '              <button type="submit" class="btn btn-warning me-2"' . $atributosLogin . '>Adicionar</button>';
                echo '              <button type="button" id="btn_ver_compra" class="btn btn-info' . ($usuarioLogado ? ' btn_ver_compra' : '') . '"' . $atributosLogin . '>Ver Total</button>';
                echo '            </div>';
                echo '          </form>';
                echo '        </div>'; // card-body
                echo '      </div>'; // col-md-8
                echo '    </div>'; // row
                echo '  </div>'; // card
                echo '</div>'; // container
            }

            if (!$encontrado) {
                echo '<div class="container my-5"><div class="alert alert-warning" role="alert">Produto indisponível.</div></div>';
            }
        } catch (PDOException $e) {
            print $e->getMessage();
        }
        Banco::desconectar();
    }
}
