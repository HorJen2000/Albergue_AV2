<?php
// "Ver vagas" - primeira opção do site.
// Filtros: datas (obrigatórias), camas desejadas, banheiro privativo e incidência solar.
require "conexao.php";
require "funcoes.php";

$entrada  = $_GET["entrada"] ?? "";
$saida    = $_GET["saida"] ?? "";
$camas    = max(1, (int) ($_GET["camas"] ?? 1));
$banheiro = $_GET["banheiro"] ?? "";   // "" = tanto faz, "1" = com, "0" = sem
$sol      = $_GET["sol"] ?? "";        // "" = tanto faz

if (!dataValida($entrada) || !dataValida($saida) || $saida <= $entrada) {
    responder(["sucesso" => false, "mensagem" => "Escolha datas válidas (a saída depois da entrada)."]);
}
if (diasAte($entrada) < 0) {
    responder(["sucesso" => false, "mensagem" => "A data de entrada não pode estar no passado."]);
}

// Monta o WHERE com os filtros que vieram preenchidos
$sql    = "SELECT id, nome, capacidade, banheiro_privativo, incidencia_solar, descricao, preco_cama, desconto_inteiro, foto
           FROM quartos WHERE capacidade >= ?";
$tipos  = "i";
$valores = [$camas];

if ($banheiro === "0" || $banheiro === "1") {
    $sql .= " AND banheiro_privativo = ?";
    $tipos .= "i";
    $valores[] = (int) $banheiro;
}
if (in_array($sol, ["Manhã", "Tarde", "Sombra"])) {
    $sql .= " AND incidencia_solar = ?";
    $tipos .= "s";
    $valores[] = $sol;
}
$sql .= " ORDER BY preco_cama, capacidade";

$stmt = preparar($conn, $sql);
$stmt->bind_param($tipos, ...$valores);   // espalha o array nos parâmetros
$stmt->execute();
$quartos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$diarias = contarDiarias($entrada, $saida);
$disponiveis = [];

foreach ($quartos as $q) {
    $livres = $q["capacidade"] - camasOcupadas($conn, $q["id"], $entrada, $saida);

    if ($livres >= $camas) {
        $q["camas_livres"]       = $livres;
        $q["diarias"]            = $diarias;
        $q["valor_camas"]        = round($diarias * $camas * $q["preco_cama"], 2);
        // Quarto inteiro só se estiver totalmente livre
        $q["pode_quarto_inteiro"] = $livres == $q["capacidade"];
        $q["valor_quarto_inteiro"] = round($diarias * $q["capacidade"] * $q["preco_cama"] - $q["desconto_inteiro"], 2);
        $disponiveis[] = $q;
    }
}

if (count($disponiveis) == 0) {
    responder(["sucesso" => false, "mensagem" => "Não há vagas suficientes nas datas escolhidas. Tente outras datas ou filtros."]);
}

responder(["sucesso" => true, "camas" => $camas, "diarias" => $diarias, "quartos" => $disponiveis]);
?>
