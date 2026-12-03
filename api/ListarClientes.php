<?php
// READ - lista os clientes (busca opcional por nome, e-mail ou documento)
// A senha NUNCA vai para o navegador.
require "conexao.php";

$busca = "%" . trim($_GET["busca"] ?? "") . "%";

// LEFT JOIN + COUNT: quantas reservas confirmadas cada cliente tem
$stmt = preparar($conn, "SELECT c.id, c.nome, c.email, c.tipo_documento, c.documento, c.pref_cama, c.pref_sol,
                                COUNT(r.id) AS reservas
                         FROM clientes c
                         LEFT JOIN reservas r ON r.cliente_id = c.id AND r.status = 'confirmada'
                         WHERE c.nome LIKE ? OR c.email LIKE ? OR c.documento LIKE ?
                         GROUP BY c.id, c.nome, c.email, c.tipo_documento, c.documento, c.pref_cama, c.pref_sol
                         ORDER BY c.nome");
$stmt->bind_param("sss", $busca, $busca, $busca);
$stmt->execute();

responder(["sucesso" => true, "clientes" => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
?>
