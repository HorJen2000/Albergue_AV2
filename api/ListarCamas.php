<?php
// READ - lista as camas com o nome do quarto (JOIN) e as características de cada uma
// Filtro opcional por quarto: ListarCamas.php?quarto_id=1
require "conexao.php";

$quartoId = (int) ($_GET["quarto_id"] ?? 0);

// 1. As camas (com o nome do quarto)
$sql = "SELECT c.id, c.quarto_id, q.nome AS quarto, c.numero, c.posicao, c.situacao
        FROM camas c
        JOIN quartos q ON q.id = c.quarto_id";

if ($quartoId > 0) {
    $sql .= " WHERE c.quarto_id = ?";
}
$sql .= " ORDER BY q.nome, c.numero";

$stmt = preparar($conn, $sql);
if ($quartoId > 0) {
    $stmt->bind_param("i", $quartoId);
}
$stmt->execute();
$camas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 2. Para cada cama, busca os NOMES das características passando pela tabela de ligação:
//    cama_caracteristica (cama_id, caracteristica_id) -> caracteristicas (id, nome)
$stmt = preparar($conn, "SELECT ca.nome
                         FROM cama_caracteristica cc
                         JOIN caracteristicas ca ON ca.id = cc.caracteristica_id
                         WHERE cc.cama_id = ?
                         ORDER BY ca.nome");

foreach ($camas as $i => $cama) {
    $stmt->bind_param("i", $cama["id"]);
    $stmt->execute();
    $linhas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // [["nome" => "Tomada"], ["nome" => "Janela"]]  ->  ["Tomada", "Janela"]
    $camas[$i]["caracteristicas"] = array_column($linhas, "nome");
}

responder(["sucesso" => true, "camas" => $camas]);
?>
