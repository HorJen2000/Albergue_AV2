<?php
// Relatório gerencial: por mês, quartos mais procurados e resumo das avaliações
require "conexao.php";


// 1. Por mês (mês da entrada): estadias, clientes e faturamento
//    SUBSTRING(data_entrada, 1, 7) pega "2026-12" de "2026-12-20"
//    Faturamento = valor pago - estorno devolvido (cancelada com 50% ainda fatura metade)

$result = $conn->query(
    "SELECT SUBSTRING(data_entrada, 1, 7) AS mes,
            SUM(CASE WHEN status = 'confirmada' THEN 1 ELSE 0 END) AS estadias,
            COUNT(DISTINCT CASE WHEN status = 'confirmada' THEN cliente_id END) AS clientes,
            SUM(valor_total - valor_estorno) AS faturamento
     FROM reservas
     GROUP BY SUBSTRING(data_entrada, 1, 7)
     ORDER BY mes"
);
if (!$result) {
    responder(["sucesso" => false, "mensagem" => "Erro no SQL: " . $conn->error]);
}
$meses = $result->fetch_all(MYSQLI_ASSOC);

// Comparativo com o mês anterior (em %), calculado no PHP
$anterior = null;
foreach ($meses as $i => $m) {
    $m["faturamento"] = round((float) $m["faturamento"], 2);
    $m["variacao"] = ($anterior !== null && $anterior > 0)
        ? round(($m["faturamento"] - $anterior) / $anterior * 100, 1)
        : null;
    $anterior = $m["faturamento"];
    $meses[$i] = $m;
}

// Projeção simples para o próximo mês: média dos últimos 3 meses
$ultimos = array_slice(array_column($meses, "faturamento"), -3);
$projecao = count($ultimos) > 0 ? round(array_sum($ultimos) / count($ultimos), 2) : 0;

// 2. Quartos mais reservados (preferências mais buscadas)

$result = $conn->query(
    "SELECT q.nome, q.capacidade, q.incidencia_solar, COUNT(r.id) AS reservas
     FROM quartos q
     LEFT JOIN reservas r ON r.quarto_id = q.id AND r.status = 'confirmada'
     GROUP BY q.id, q.nome, q.capacidade, q.incidencia_solar
     ORDER BY reservas DESC, q.nome
     LIMIT 5"
);
$quartos = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];


// 3. Avaliações: média, quantidade e quantas estão ocultas

$result = $conn->query(
    "SELECT COUNT(*) AS total, ROUND(AVG(nota), 1) AS media,
            SUM(CASE WHEN visivel = 0 THEN 1 ELSE 0 END) AS ocultas
     FROM avaliacoes"
);
$avaliacoes = $result ? $result->fetch_assoc() : null;

responder([
    "sucesso"    => true,
    "meses"      => $meses,
    "projecao"   => $projecao,
    "quartos"    => $quartos,
    "avaliacoes" => $avaliacoes
]);
?>
