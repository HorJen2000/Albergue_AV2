<?php
// READ - lista todos os quartos
require "conexao.php";

$result = $conn->query("SELECT id, nome, capacidade, banheiro_privativo, incidencia_solar, descricao,
                               preco_cama, desconto_inteiro, foto
                        FROM quartos
                        ORDER BY capacidade, nome");

if (!$result) {
    responder(["sucesso" => false, "mensagem" => "Erro no SQL: " . $conn->error]);
}

responder(["sucesso" => true, "quartos" => $result->fetch_all(MYSQLI_ASSOC)]);
?>
