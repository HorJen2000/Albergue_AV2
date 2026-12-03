<?php
// Calcula o valor da reserva SEM gravar nada (para mostrar o total antes de pagar)
require "conexao.php";
require "funcoes.php";
exigirPost();

$quartoId      = (int) ($_POST["quarto_id"] ?? 0);
$entrada       = $_POST["data_entrada"] ?? "";
$saida         = $_POST["data_saida"] ?? "";
$quartoInteiro = ($_POST["quarto_inteiro"] ?? "") == "1";
$camas         = (int) ($_POST["quantidade_camas"] ?? 0);
$ignorar       = (int) ($_POST["id"] ?? 0);   // na alteração, a própria reserva não ocupa vaga

$calculo = calcularReserva($conn, $quartoId, $entrada, $saida, $quartoInteiro, $camas, $ignorar);

responder(["sucesso" => true, "calculo" => $calculo]);
?>
