<?php
// UPDATE - altera uma cama (pode mudar de quarto) e as suas características
require "conexao.php";
require "funcoes.php";
exigirPost();

$id       = (int) ($_POST["id"] ?? 0);
$quartoId = (int) ($_POST["quarto_id"] ?? 0);
$numero   = (int) ($_POST["numero"] ?? 0);
$posicao  = $_POST["posicao"] ?? "";
$situacao = $_POST["situacao"] ?? "";

$caracteristicas = lerCaracteristicas($conn, $_POST["caracteristicas"] ?? []);

// 1. A cama existe? (pega o quarto atual)
$stmt = preparar($conn, "SELECT quarto_id FROM camas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$atual = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$atual) {
    responder(["sucesso" => false, "mensagem" => "Cama não encontrada."]);
}

// 2. Valida
if ($numero < 1) {
    responder(["sucesso" => false, "mensagem" => "Informe o número da cama (1 ou mais)."]);
}
if (!in_array($posicao, ["Inferior", "Superior", "Solteiro"])) {
    responder(["sucesso" => false, "mensagem" => "Escolha a posição da cama."]);
}
if (!in_array($situacao, ["Disponível", "Manutenção"])) {
    responder(["sucesso" => false, "mensagem" => "Situação inválida."]);
}

$stmt = preparar($conn, "SELECT nome, capacidade FROM quartos WHERE id = ?");
$stmt->bind_param("i", $quartoId);
$stmt->execute();
$quarto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quarto) {
    responder(["sucesso" => false, "mensagem" => "Escolha um quarto válido."]);
}

// 3. Se mudou de quarto, o quarto novo precisa ter espaço
if ($quartoId != $atual["quarto_id"]) {
    $stmt = preparar($conn, "SELECT COUNT(*) AS qtd FROM camas WHERE quarto_id = ?");
    $stmt->bind_param("i", $quartoId);
    $stmt->execute();
    $qtd = (int) $stmt->get_result()->fetch_assoc()["qtd"];
    $stmt->close();

    if ($qtd >= $quarto["capacidade"]) {
        responder(["sucesso" => false, "mensagem" => "O " . $quarto["nome"] . " já está com todas as camas cadastradas."]);
    }
}

// 4. Número repetido em OUTRA cama do mesmo quarto?
$stmt = preparar($conn, "SELECT id FROM camas WHERE quarto_id = ? AND numero = ? AND id <> ?");
$stmt->bind_param("iii", $quartoId, $numero, $id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "O " . $quarto["nome"] . " já tem outra cama número $numero."]);
}
$stmt->close();

// 5. Grava numa TRANSAÇÃO. Jeito mais simples de alterar as características:
//    apaga as ligações antigas e grava as novas (as que estão marcadas agora).
$conn->begin_transaction();

try {
    $stmt = preparar($conn, "UPDATE camas SET quarto_id = ?, numero = ?, posicao = ?, situacao = ? WHERE id = ?");
    $stmt->bind_param("iissi", $quartoId, $numero, $posicao, $situacao, $id);
    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }
    $stmt->close();

    $stmt = preparar($conn, "DELETE FROM cama_caracteristica WHERE cama_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    gravarCaracteristicas($conn, $id, $caracteristicas);   // funcoes.php

    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    responder(["sucesso" => false, "mensagem" => "Erro ao alterar: " . $e->getMessage()]);
}

responder(["sucesso" => true, "mensagem" => "Cama alterada com sucesso!"]);
?>
