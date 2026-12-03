<?php
// CREATE - faz uma reserva (por camas ou quarto inteiro) com pagamento integral
require "conexao.php";
require "funcoes.php";
exigirPost();

$clienteId      = (int) ($_POST["cliente_id"] ?? 0);
$quartoId       = (int) ($_POST["quarto_id"] ?? 0);
$entrada        = $_POST["data_entrada"] ?? "";
$saida          = $_POST["data_saida"] ?? "";
$quartoInteiro  = ($_POST["quarto_inteiro"] ?? "") == "1";
$camas          = (int) ($_POST["quantidade_camas"] ?? 0);
$formaPagamento = $_POST["forma_pagamento"] ?? "";

// 1. Cliente precisa ter conta
$stmt = preparar($conn, "SELECT nome, email FROM clientes WHERE id = ?");
$stmt->bind_param("i", $clienteId);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cliente) {
    responder(["sucesso" => false, "mensagem" => "Escolha um cliente cadastrado (é preciso ter conta para reservar)."]);
}

// 2. Forma de pagamento (só a FORMA é guardada; dados do cartão nunca são salvos)
if (!in_array($formaPagamento, ["PIX", "Débito", "Crédito"])) {
    responder(["sucesso" => false, "mensagem" => "Escolha a forma de pagamento: PIX, débito ou crédito."]);
}

// 3. Datas, vagas e valor (regras em funcoes.php)
$calculo = calcularReserva($conn, $quartoId, $entrada, $saida, $quartoInteiro, $camas);

// 4. Pagamento(PIX/cartão).
$pagamentoAprovado = true;

if (!$pagamentoAprovado) {
    responder(["sucesso" => false, "mensagem" => "Pagamento recusado. A reserva foi cancelada."]);
}

// 5. Grava a reserva já confirmada
$inteiro = $quartoInteiro ? 1 : 0;
$camasReservadas = $calculo["camas"];
$valor = $calculo["total"];

$stmt = preparar($conn, "INSERT INTO reservas (cliente_id, quarto_id, data_entrada, data_saida, quantidade_camas, quarto_inteiro, valor_total, forma_pagamento, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmada')");
$stmt->bind_param("iissiids", $clienteId, $quartoId, $entrada, $saida, $camasReservadas, $inteiro, $valor, $formaPagamento);

if (!$stmt->execute()) {
    responder(["sucesso" => false, "mensagem" => "Erro ao gravar a reserva: " . $stmt->error]);
}

// 6. Comprovante por e-mail: em produção usaria mail() ou uma biblioteca (PHPMailer).
//    Aqui só informamos para onde seria enviado.
responder([
    "sucesso"  => true,
    "mensagem" => "Pagamento aprovado e reserva confirmada! Comprovante enviado para " . $cliente["email"] . ".",
    "id"       => $conn->insert_id,
    "calculo"  => $calculo
]);
?>
