<?php
class VendaItem
{
   public $id;
   public $id_venda;
   public $quantidade;
   public $id_produto;
   public $vl_total;

   // Preenchidos na montagem da cesta (não vêm da tabela vendas_itens).
   public $titulo;
   public $preco_venda;
}
