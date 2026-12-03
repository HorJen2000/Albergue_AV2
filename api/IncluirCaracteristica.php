<?php
// CREATE - cadastra uma característica nova (ex.: "Perto da janela")
require "conexao.php";
exigirPost();

$nome = trim($_POST["nome"] ?? "");

if ($nome == "" || strlen($nome) > 50) {
    responder(["sucesso" => false, "mensagem" => "Informe o nome da característica (até 50 caracteres)."]);
}

$stmt = preparar($conn, "SELECT id FROM caracteristicas WHERE nome = ?");
$stmt->bind_param("s", $nome);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "Essa característica já existe."]);
}
$stmt->close();

$stmt = preparar($conn, "INSERT INTO caracteristicas (nome) VALUES (?)");
$stmt->bind_param("s", $nome);

if ($stmt->execute()) {
    responder(["sucesso" => true, "mensagem" => "Característica cadastrada!", "id" => $conn->insert_id]);
} else {
    responder(["sucesso" => false, "mensagem" => "Erro ao cadastrar: " . $stmt->error]);
}
?>
