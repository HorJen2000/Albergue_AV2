<?php
// CREATE - o cliente deixa uma avaliação
require "conexao.php";
exigirPost();

$clienteId  = (int) ($_POST["cliente_id"] ?? 0);
$nota       = (int) ($_POST["nota"] ?? 0);
$comentario = trim($_POST["comentario"] ?? "");

if ($nota < 1 || $nota > 5) {
    responder(["sucesso" => false, "mensagem" => "Escolha uma nota de 1 a 5."]);
}
if ($comentario == "" || strlen($comentario) > 500) {
    responder(["sucesso" => false, "mensagem" => "Escreva um comentário (até 500 caracteres)."]);
}

$stmt = preparar($conn, "SELECT id FROM clientes WHERE id = ?");
$stmt->bind_param("i", $clienteId);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows == 0) {
    responder(["sucesso" => false, "mensagem" => "Escolha um cliente cadastrado."]);
}
$stmt->close();

$stmt = preparar($conn, "INSERT INTO avaliacoes (cliente_id, nota, comentario) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $clienteId, $nota, $comentario);

if ($stmt->execute()) {
    responder(["sucesso" => true, "mensagem" => "Obrigado pela avaliação!"]);
} else {
    responder(["sucesso" => false, "mensagem" => "Erro ao salvar: " . $stmt->error]);
}
?>
