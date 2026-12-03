<?php
// READ - lista as características e em quantas camas cada uma aparece
require "conexao.php";

// LEFT JOIN + COUNT: mostra também as características que ainda não estão em nenhuma cama (0)
$result = $conn->query("SELECT ca.id, ca.nome, COUNT(cc.cama_id) AS qtd_camas
                        FROM caracteristicas ca
                        LEFT JOIN cama_caracteristica cc ON cc.caracteristica_id = ca.id
                        GROUP BY ca.id, ca.nome
                        ORDER BY ca.nome");

if (!$result) {
    responder(["sucesso" => false, "mensagem" => "Erro no SQL: " . $conn->error]);
}

responder(["sucesso" => true, "caracteristicas" => $result->fetch_all(MYSQLI_ASSOC)]);
?>
