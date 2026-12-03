<?php
// DELETE - exclui uma característica.
// Ela sai de todas as camas que a tinham (ON DELETE CASCADE na tabela de ligação);
// as camas em si continuam cadastradas.
require "conexao.php";
exigirPost();

$id = (int) ($_POST["id"] ?? 0);

$stmt = preparar($conn, "DELETE FROM caracteristicas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    responder(["sucesso" => true, "mensagem" => "Característica excluída (e retirada das camas que a tinham)."]);
} else {
    responder(["sucesso" => false, "mensagem" => "Característica não encontrada."]);
}
?>
