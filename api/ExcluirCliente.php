<?php
// DELETE - exclui um cliente (só se ele não tiver reservas; as avaliações dele saem junto pelo CASCADE)
require "conexao.php";
exigirPost();

$id = (int) ($_POST["id"] ?? 0);

$stmt = preparar($conn, "SELECT COUNT(*) AS qtd FROM reservas WHERE cliente_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$qtd = (int) $stmt->get_result()->fetch_assoc()["qtd"];
$stmt->close();

if ($qtd > 0) {
    responder(["sucesso" => false, "mensagem" => "Este cliente tem $qtd reserva(s) no histórico e não pode ser excluído."]);
}

$stmt = preparar($conn, "DELETE FROM clientes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    responder(["sucesso" => true, "mensagem" => "Cliente excluído com sucesso!"]);
} else {
    responder(["sucesso" => false, "mensagem" => "Cliente não encontrado."]);
}
?>
