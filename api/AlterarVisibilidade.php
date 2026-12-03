<?php
// UPDATE - moderação: ocultar (visivel = 0) ou mostrar (visivel = 1) uma avaliação
require "conexao.php";
exigirPost();

$id      = (int) ($_POST["id"] ?? 0);
$visivel = ($_POST["visivel"] ?? "") == "1" ? 1 : 0;

$stmt = preparar($conn, "SELECT id FROM avaliacoes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows == 0) {
    responder(["sucesso" => false, "mensagem" => "Avaliação não encontrada."]);
}
$stmt->close();

$stmt = preparar($conn, "UPDATE avaliacoes SET visivel = ? WHERE id = ?");
$stmt->bind_param("ii", $visivel, $id);
$stmt->execute();

responder(["sucesso" => true, "mensagem" => $visivel ? "Avaliação visível no site." : "Avaliação ocultada do site."]);
?>
