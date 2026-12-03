<?php
// READ (uma só) - para preencher o formulário de alteração
// Devolve também os IDs das características, para o JS marcar as caixinhas
require "conexao.php";

$id = (int) ($_GET["id"] ?? 0);

$stmt = preparar($conn, "SELECT id, quarto_id, numero, posicao, situacao FROM camas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$cama = $stmt->get_result()->fetch_assoc();   // uma linha ou null
$stmt->close();

if (!$cama) {
    responder(["sucesso" => false, "mensagem" => "Cama não encontrada."]);
}

$stmt = preparar($conn, "SELECT caracteristica_id FROM cama_caracteristica WHERE cama_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$linhas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// [["caracteristica_id" => 1], ["caracteristica_id" => 4]]  ->  [1, 4]
$cama["caracteristicas"] = array_map("intval", array_column($linhas, "caracteristica_id"));

responder(["sucesso" => true, "cama" => $cama]);
?>
