<?php
// UPDATE - renomeia uma característica (todas as camas que a usam passam a mostrar o nome novo)
require "conexao.php";
exigirPost();

$id   = (int) ($_POST["id"] ?? 0);
$nome = trim($_POST["nome"] ?? "");

if ($nome == "" || strlen($nome) > 50) {
    responder(["sucesso" => false, "mensagem" => "Informe o nome da característica (até 50 caracteres)."]);
}

$stmt = preparar($conn, "SELECT id FROM caracteristicas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows == 0) {
    responder(["sucesso" => false, "mensagem" => "Característica não encontrada."]);
}
$stmt->close();

$stmt = preparar($conn, "SELECT id FROM caracteristicas WHERE nome = ? AND id <> ?");
$stmt->bind_param("si", $nome, $id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "Já existe outra característica com esse nome."]);
}
$stmt->close();

$stmt = preparar($conn, "UPDATE caracteristicas SET nome = ? WHERE id = ?");
$stmt->bind_param("si", $nome, $id);

if ($stmt->execute()) {
    responder(["sucesso" => true, "mensagem" => "Característica alterada!"]);
} else {
    responder(["sucesso" => false, "mensagem" => "Erro ao alterar: " . $stmt->error]);
}
?>
