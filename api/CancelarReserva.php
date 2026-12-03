<?php
// "DELETE" da reserva = CANCELAR.
// A reserva não é apagada do banco (o histórico e o relatório precisam dela):
// o status muda para 'cancelada' e o valor do estorno fica registrado.

require "conexao.php";
require "funcoes.php";
exigirPost();

$id = (int) ($_POST["id"] ?? 0);

$stmt = preparar($conn, "SELECT data_entrada, valor_total, status FROM reservas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$reserva = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$reserva) {
    responder(["sucesso" => false, "mensagem" => "Reserva não encontrada."]);
}
if ($reserva["status"] == "cancelada") {
    responder(["sucesso" => false, "mensagem" => "Esta reserva já está cancelada."]);
}
if (!podeAlterarOuCancelar($reserva["data_entrada"])) {
    responder(["sucesso" => false, "mensagem" => "Faltam menos de 3 dias para a entrada: não é possível cancelar e não há reembolso."]);
}

$percentual = percentualEstorno($reserva["data_entrada"]);
$estorno = round($reserva["valor_total"] * $percentual / 100, 2);

$stmt = preparar($conn, "UPDATE reservas SET status = 'cancelada', valor_estorno = ? WHERE id = ?");
$stmt->bind_param("di", $estorno, $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    responder([
        "sucesso"  => true,
        "mensagem" => "Reserva cancelada. Estorno de $percentual%: R$ " . number_format($estorno, 2, ",", "."),
        "estorno"  => $estorno
    ]);
} else {
    responder(["sucesso" => false, "mensagem" => "Não foi possível cancelar."]);
}
?>
