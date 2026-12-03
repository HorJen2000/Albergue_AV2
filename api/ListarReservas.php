<?php
// READ - lista as reservas com o nome do cliente e do quarto (JOIN)
require "conexao.php";
require "funcoes.php";

$busca  = "%" . trim($_GET["busca"] ?? "") . "%";
$status = $_GET["status"] ?? "";

$sql = "SELECT r.id, c.nome AS cliente, q.nome AS quarto, r.data_entrada, r.data_saida,
               r.quantidade_camas, r.quarto_inteiro, r.valor_total, r.forma_pagamento,
               r.status, r.valor_estorno
        FROM reservas r
        JOIN clientes c ON c.id = r.cliente_id
        JOIN quartos  q ON q.id = r.quarto_id
        WHERE c.nome LIKE ?";
$tipos = "s";
$valores = [$busca];

if ($status == "confirmada" || $status == "cancelada") {
    $sql .= " AND r.status = ?";
    $tipos .= "s";
    $valores[] = $status;
}
$sql .= " ORDER BY r.data_entrada DESC";

$stmt = preparar($conn, $sql);
$stmt->bind_param($tipos, ...$valores);
$stmt->execute();
$reservas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Para cada reserva, o PHP já diz se ainda dá para alterar/cancelar e quanto seria o estorno
foreach ($reservas as $i => $r) {
    $ativa = $r["status"] == "confirmada";
    $reservas[$i]["pode_alterar"]      = $ativa && podeAlterarOuCancelar($r["data_entrada"]);
    $reservas[$i]["percentual_estorno"] = $ativa ? percentualEstorno($r["data_entrada"]) : 0;
}

responder(["sucesso" => true, "reservas" => $reservas]);
?>
