<?php
// CREATE - cria a conta do cliente (hóspede)
require "conexao.php";
require "funcoes.php";
exigirPost();

$nome          = trim($_POST["nome"] ?? "");
$email         = strtolower(trim($_POST["email"] ?? ""));
$tipoDocumento = $_POST["tipo_documento"] ?? "";
$documento     = trim($_POST["documento"] ?? "");
$senha         = $_POST["senha"] ?? "";
$prefCama      = preferenciaValida($_POST["pref_cama"] ?? "", ["Superior", "Inferior"]);
$prefSol       = preferenciaValida($_POST["pref_sol"] ?? "", ["Manhã", "Tarde", "Sombra"]);

// Valida nome, e-mail, CPF/passaporte (funcoes.php) e devolve o documento padronizado
$documento = validarCliente($nome, $email, $tipoDocumento, $documento);

if (strlen($senha) < 6) {
    responder(["sucesso" => false, "mensagem" => "A senha precisa ter pelo menos 6 caracteres."]);
}

// E-mail ou documento já cadastrado?
$stmt = preparar($conn, "SELECT id FROM clientes WHERE email = ? OR documento = ?");
$stmt->bind_param("ss", $email, $documento);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "Já existe uma conta com este e-mail ou documento."]);
}
$stmt->close();

// Senha nunca é salva pura: password_hash gera um código que não dá para desfazer
$hash = password_hash($senha, PASSWORD_DEFAULT);

$stmt = preparar($conn, "INSERT INTO clientes (nome, email, tipo_documento, documento, senha, pref_cama, pref_sol)
                         VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssss", $nome, $email, $tipoDocumento, $documento, $hash, $prefCama, $prefSol);

if ($stmt->execute()) {
    responder(["sucesso" => true, "mensagem" => "Conta criada com sucesso!", "id" => $conn->insert_id]);
} else {
    responder(["sucesso" => false, "mensagem" => "Erro ao criar a conta: " . $stmt->error]);
}
?>
