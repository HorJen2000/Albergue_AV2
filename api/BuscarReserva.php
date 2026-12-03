<?php
// READ (uma só) - para a tela "Editar estadia"
require "conexao.php";
require "funcoes.php";

$id = (int) ($_GET["id"] ?? 0);

$stmt = preparar($conn, "SELECT id, cliente_id, quarto_id, data_entrada, data_saida, quantidade_camas,
                                quarto_inteiro, valor_total, forma_pagamento, status
                         FROM reservas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$reserva = $stmt->get_result()->fetch_assoc();

if (!$reserva) {
    responder(["sucesso" => false, "mensagem" => "Reserva não encontrada."]);
}

$reserva["pode_alterar"] = $reserva["status"] == "confirmada" && podeAlterarOuCancelar($reserva["data_entrada"]);

responder(["sucesso" => true, "reserva" => $reserva]);
?>
