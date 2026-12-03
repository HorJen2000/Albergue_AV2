<?php
// DELETE - apaga uma avaliação (ex.: spam ou conteúdo ofensivo)
require "conexao.php";
exigirPost();

$id = (int) ($_POST["id"] ?? 0);

$stmt = preparar($conn, "DELETE FROM avaliacoes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    responder(["sucesso" => true, "mensagem" => "Avaliação excluída."]);
} else {
    responder(["sucesso" => false, "mensagem" => "Avaliação não encontrada."]);
}
?>
