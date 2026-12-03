<?php
// DELETE - remove um quarto (só se ele nunca teve reserva)
require "conexao.php";
require "funcoes.php";
exigirPost();

$id = (int) ($_POST["id"] ?? 0);

// Quarto com reservas não pode sumir: o histórico e o faturamento dependem dele.
// (A chave estrangeira já impediria; conferimos antes para dar uma mensagem clara.)
$stmt = preparar($conn, "SELECT COUNT(*) AS qtd FROM reservas WHERE quarto_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$qtd = (int) $stmt->get_result()->fetch_assoc()["qtd"];
$stmt->close();

if ($qtd > 0) {
    responder(["sucesso" => false, "mensagem" => "Este quarto tem $qtd reserva(s) no histórico e não pode ser removido."]);
}

$stmt = preparar($conn, "SELECT foto FROM quartos WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$quarto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quarto) {
    responder(["sucesso" => false, "mensagem" => "Quarto não encontrado."]);
}

// As camas pertencem ao quarto: saem junto com ele (senão a chave estrangeira impediria)
$stmt = preparar($conn, "DELETE FROM camas WHERE quarto_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

$stmt = preparar($conn, "DELETE FROM quartos WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    apagarFoto($quarto["foto"]);
    responder(["sucesso" => true, "mensagem" => "Quarto removido com sucesso!"]);
} else {
    responder(["sucesso" => false, "mensagem" => "Erro ao remover o quarto."]);
}
?>
