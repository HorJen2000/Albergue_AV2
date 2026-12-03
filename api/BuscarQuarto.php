<?php
// READ (um só) - para preencher o formulário de alteração
require "conexao.php";

$id = (int) ($_GET["id"] ?? 0);

$stmt = preparar($conn, "SELECT id, nome, capacidade, banheiro_privativo, incidencia_solar, descricao,
                                preco_cama, desconto_inteiro, foto
                         FROM quartos WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$quarto = $stmt->get_result()->fetch_assoc();

if (!$quarto) {
    responder(["sucesso" => false, "mensagem" => "Quarto não encontrado."]);
}

responder(["sucesso" => true, "quarto" => $quarto]);
?>
