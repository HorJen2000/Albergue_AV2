<?php
// UPDATE - altera os dados e as preferências do cliente.
// Senha em branco = mantém a senha atual.
require "conexao.php";
require "funcoes.php";
exigirPost();

$id            = (int) ($_POST["id"] ?? 0);
$nome          = trim($_POST["nome"] ?? "");
$email         = strtolower(trim($_POST["email"] ?? ""));
$tipoDocumento = $_POST["tipo_documento"] ?? "";
$documento     = trim($_POST["documento"] ?? "");
$senha         = $_POST["senha"] ?? "";
$prefCama      = preferenciaValida($_POST["pref_cama"] ?? "", ["Superior", "Inferior"]);
$prefSol       = preferenciaValida($_POST["pref_sol"] ?? "", ["Manhã", "Tarde", "Sombra"]);

$stmt = preparar($conn, "SELECT id FROM clientes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows == 0) {
    responder(["sucesso" => false, "mensagem" => "Cliente não encontrado."]);
}
$stmt->close();

$documento = validarCliente($nome, $email, $tipoDocumento, $documento);

if ($senha != "" && strlen($senha) < 6) {
    responder(["sucesso" => false, "mensagem" => "A nova senha precisa ter pelo menos 6 caracteres."]);
}

// E-mail ou documento já usado por OUTRO cliente?
$stmt = preparar($conn, "SELECT id FROM clientes WHERE (email = ? OR documento = ?) AND id <> ?");
$stmt->bind_param("ssi", $email, $documento, $id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "Outro cliente já usa este e-mail ou documento."]);
}
$stmt->close();

if ($senha == "") {
    $stmt = preparar($conn, "UPDATE clientes SET nome = ?, email = ?, tipo_documento = ?, documento = ?, pref_cama = ?, pref_sol = ?
                             WHERE id = ?");
    $stmt->bind_param("ssssssi", $nome, $email, $tipoDocumento, $documento, $prefCama, $prefSol, $id);
} else {
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $stmt = preparar($conn, "UPDATE clientes SET nome = ?, email = ?, tipo_documento = ?, documento = ?, pref_cama = ?, pref_sol = ?, senha = ?
                             WHERE id = ?");
    $stmt->bind_param("sssssssi", $nome, $email, $tipoDocumento, $documento, $prefCama, $prefSol, $hash, $id);
}

if ($stmt->execute()) {
    responder(["sucesso" => true, "mensagem" => "Cliente alterado com sucesso!"]);
} else {
    responder(["sucesso" => false, "mensagem" => "Erro ao alterar: " . $stmt->error]);
}
?>
