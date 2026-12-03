<?php
// CREATE - cadastra uma cama em um quarto, com as suas características
require "conexao.php";
require "funcoes.php";
exigirPost();

// 1. Recebe os dados do formulário
$quartoId = (int) ($_POST["quarto_id"] ?? 0);
$numero   = (int) ($_POST["numero"] ?? 0);
$posicao  = $_POST["posicao"] ?? "";
$situacao = $_POST["situacao"] ?? "Disponível";

// As caixinhas marcadas chegam como ARRAY: name="caracteristicas[]" -> [1, 3, 4]
$caracteristicas = lerCaracteristicas($conn, $_POST["caracteristicas"] ?? []);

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

// 3. O quarto existe? (já pega a capacidade)
$stmt = preparar($conn, "SELECT nome, capacidade FROM quartos WHERE id = ?");
$stmt->bind_param("i", $quartoId);
$stmt->execute();
$quarto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quarto) {
    responder(["sucesso" => false, "mensagem" => "Escolha um quarto válido."]);
}

// 4. O quarto já está com todas as camas cadastradas?
$stmt = preparar($conn, "SELECT COUNT(*) AS qtd FROM camas WHERE quarto_id = ?");
$stmt->bind_param("i", $quartoId);
$stmt->execute();
$qtd = (int) $stmt->get_result()->fetch_assoc()["qtd"];
$stmt->close();

if ($qtd >= $quarto["capacidade"]) {
    responder(["sucesso" => false, "mensagem" => "O " . $quarto["nome"] . " já tem as " . $quarto["capacidade"] . " camas da sua capacidade."]);
}

// 5. Já existe uma cama com esse número nesse quarto?
$stmt = preparar($conn, "SELECT id FROM camas WHERE quarto_id = ? AND numero = ?");
$stmt->bind_param("ii", $quartoId, $numero);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "O " . $quarto["nome"] . " já tem uma cama número $numero."]);
}
$stmt->close();

// 6. Grava a cama E as características numa TRANSAÇÃO:
//    ou grava tudo, ou não grava nada (não fica cama "pela metade")
$conn->begin_transaction();

try {
    $stmt = preparar($conn, "INSERT INTO camas (quarto_id, numero, posicao, situacao) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $quartoId, $numero, $posicao, $situacao);
    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }
    $camaId = $conn->insert_id;   // id da cama que acabou de ser criada
    $stmt->close();

    gravarCaracteristicas($conn, $camaId, $caracteristicas);   // funcoes.php

    $conn->commit();   // confirma tudo

} catch (Exception $e) {
    $conn->rollback();   // desfaz tudo
    responder(["sucesso" => false, "mensagem" => "Erro ao cadastrar: " . $e->getMessage()]);
}

responder([
    "sucesso"  => true,
    "mensagem" => "Cama $numero cadastrada no " . $quarto["nome"] . " com " . count($caracteristicas) . " característica(s)!",
    "id"       => $camaId
]);
?>
