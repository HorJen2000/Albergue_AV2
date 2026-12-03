<?php
// READ (um só) - para preencher o formulário de alteração (sem a senha)
require "conexao.php";

$id = (int) ($_GET["id"] ?? 0);

$stmt = preparar($conn, "SELECT id, nome, email, tipo_documento, documento, pref_cama, pref_sol FROM clientes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$cliente = $stmt->get_result()->fetch_assoc();

if (!$cliente) {
    responder(["sucesso" => false, "mensagem" => "Cliente não encontrado."]);
}

responder(["sucesso" => true, "cliente" => $cliente]);
?>
