<?php
require "conexao.php";
require "funcoes.php";
exigirPost();


$quartoId = (int) ($_POST["quarto_id"] ?? 0);
$numero   = (int) ($_POST["numero"] ?? 0);
$posicao  = $_POST["posicao"] ?? "";
$situacao = $_POST["situacao"] ?? "Disponível";

$caracteristicas = lerCaracteristicas($conn, $_POST["caracteristicas"] ?? []);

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

$stmt = preparar($conn, "SELECT COUNT(*) AS qtd FROM camas WHERE quarto_id = ?");
$stmt->bind_param("i", $quartoId);
$stmt->execute();
$qtd = (int) $stmt->get_result()->fetch_assoc()["qtd"];
$stmt->close();

if ($qtd >= $quarto["capacidade"]) {
    responder(["sucesso" => false, "mensagem" => "O " . $quarto["nome"] . " já tem as " . $quarto["capacidade"] . " camas da sua capacidade."]);
}

$stmt = preparar($conn, "SELECT id FROM camas WHERE quarto_id = ? AND numero = ?");
$stmt->bind_param("ii", $quartoId, $numero);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "O " . $quarto["nome"] . " já tem uma cama número $numero."]);
}
$stmt->close();
$conn->begin_transaction();

try {
    $stmt = preparar($conn, "INSERT INTO camas (quarto_id, numero, posicao, situacao) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $quartoId, $numero, $posicao, $situacao);
    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }
    $camaId = $conn->insert_id;
    $stmt->close();

    gravarCaracteristicas($conn, $camaId, $caracteristicas);

    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    responder(["sucesso" => false, "mensagem" => "Erro ao cadastrar: " . $e->getMessage()]);
}

responder([
    "sucesso"  => true,
    "mensagem" => "Cama $numero cadastrada no " . $quarto["nome"] . " com " . count($caracteristicas) . " característica(s)!",
    "id"       => $camaId
]);
?>
