<?php
// UPDATE - "Editar estadia" / reagendar: muda datas, quarto ou camas.
// Regra: só com 3 dias ou mais de antecedência da entrada ORIGINAL.
// Se o novo valor for maior, o cliente paga a diferença.
require "conexao.php";
require "funcoes.php";
exigirPost();

$id             = (int) ($_POST["id"] ?? 0);
$quartoId       = (int) ($_POST["quarto_id"] ?? 0);
$entrada        = $_POST["data_entrada"] ?? "";
$saida          = $_POST["data_saida"] ?? "";
$quartoInteiro  = ($_POST["quarto_inteiro"] ?? "") == "1";
$camas          = (int) ($_POST["quantidade_camas"] ?? 0);

// 1. A reserva existe e ainda pode ser alterada?
$stmt = preparar($conn, "SELECT data_entrada, valor_total, status FROM reservas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$atual = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$atual) {
    responder(["sucesso" => false, "mensagem" => "Reserva não encontrada."]);
}
if ($atual["status"] != "confirmada") {
    responder(["sucesso" => false, "mensagem" => "Reserva cancelada não pode ser alterada."]);
}
if (!podeAlterarOuCancelar($atual["data_entrada"])) {
    responder(["sucesso" => false, "mensagem" => "Faltam menos de 3 dias para a entrada: a reserva não pode mais ser alterada."]);
}

// 2. Recalcula (a própria reserva não conta como vaga ocupada)
$calculo = calcularReserva($conn, $quartoId, $entrada, $saida, $quartoInteiro, $camas, $id);

$diferenca = round($calculo["total"] - $atual["valor_total"], 2);

// 3. Se ficou mais caro, o cliente paga a diferença (pagamento SIMULADO como aprovado)
$pagamentoAprovado = true;
if ($diferenca > 0 && !$pagamentoAprovado) {
    responder(["sucesso" => false, "mensagem" => "Pagamento da diferença recusado. A reserva não foi alterada."]);
}

$inteiro = $quartoInteiro ? 1 : 0;
$camasReservadas = $calculo["camas"];
$valor = $calculo["total"];

$stmt = preparar($conn, "UPDATE reservas
                         SET quarto_id = ?, data_entrada = ?, data_saida = ?, quantidade_camas = ?, quarto_inteiro = ?, valor_total = ?
                         WHERE id = ?");
$stmt->bind_param("issiidi", $quartoId, $entrada, $saida, $camasReservadas, $inteiro, $valor, $id);

if (!$stmt->execute()) {
    responder(["sucesso" => false, "mensagem" => "Erro ao alterar: " . $stmt->error]);
}

if ($diferenca > 0) {
    $texto = "Estadia alterada! Diferença paga: R$ " . number_format($diferenca, 2, ",", ".");
} elseif ($diferenca < 0) {
    $texto = "Estadia alterada! Ficou R$ " . number_format(-$diferenca, 2, ",", ".") . " mais barata.";
} else {
    $texto = "Estadia alterada! O valor não mudou.";
}

responder(["sucesso" => true, "mensagem" => $texto, "calculo" => $calculo, "diferenca" => $diferenca]);
?>
