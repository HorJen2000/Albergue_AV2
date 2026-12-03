<?php
// READ - lista as avaliações
require "conexao.php";

$publico = ($_GET["publico"] ?? "") == "1";

$sql = "SELECT a.id, c.nome AS cliente, a.nota, a.comentario, a.visivel, a.criado_em
        FROM avaliacoes a
        JOIN clientes c ON c.id = a.cliente_id";
if ($publico) {
    $sql .= " WHERE a.visivel = 1";
}
$sql .= " ORDER BY a.criado_em DESC, a.id DESC";

$result = $conn->query($sql);
if (!$result) {
    responder(["sucesso" => false, "mensagem" => "Erro no SQL: " . $conn->error]);
}

responder(["sucesso" => true, "avaliacoes" => $result->fetch_all(MYSQLI_ASSOC)]);
?>
