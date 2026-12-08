<?php
class Produto
{
    public $id;
    public $titulo;
    public $subtitulo;
    public $local;
    public $descricao;
    public $tag1;
    public $tag2;
    public $tag3;
    public $tag4;
    public $tag5;
    public $id_usuario_publicacao;
    public $data_publicacao;
    public $qtd_estoque;
    public $preco_venda;
    public $localFoto;
    public $fileFoto;

    // Preenchidos pelas consultas (não são colunas da tabela produtos).
    public $nome_autor;
    public $base64;
}
?>