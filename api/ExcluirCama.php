<?php
// DELETE - remove uma cama.
// As ligações dela em cama_caracteristica somem junto (ON DELETE CASCADE).
// As CARACTERÍSTICAS em si continuam cadastradas (outras camas podem usar).
require "conexao.php";
exigirPost();

$id = (int) ($_POST["id"] ?? 0);

$stmt = preparar($conn, "DELETE FROM camas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

// affected_rows: quantas linhas o DELETE apagou
if ($stmt->affected_rows > 0) {
    responder(["sucesso" => true, "mensagem" => "Cama removida com sucesso!"]);
} else {
    responder(["sucesso" => false, "mensagem" => "Cama não encontrada."]);
}
?>
