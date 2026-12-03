<?php
// CREATE - adiciona um quarto (com foto opcional)
require "conexao.php";
require "funcoes.php";
exigirPost();

$nome             = trim($_POST["nome"] ?? "");
$capacidade       = (int) ($_POST["capacidade"] ?? 0);
$banheiro         = (int) ($_POST["banheiro_privativo"] ?? 0);
$incidenciaSolar  = $_POST["incidencia_solar"] ?? "";
$descricao        = trim($_POST["descricao"] ?? "");
$precoCama        = $_POST["preco_cama"] ?? "";
$descontoInteiro  = $_POST["desconto_inteiro"] ?? "0";

// ---------- Validações ----------
if ($nome == "") {
    responder(["sucesso" => false, "mensagem" => "Informe o nome do quarto."]);
}
if ($capacidade < 1) {
    responder(["sucesso" => false, "mensagem" => "A capacidade precisa ser de pelo menos 1 cama."]);
}
if (!in_array($incidenciaSolar, ["Manhã", "Tarde", "Sombra"])) {
    responder(["sucesso" => false, "mensagem" => "Escolha a incidência solar."]);
}
if (!is_numeric($precoCama) || $precoCama <= 0) {
    responder(["sucesso" => false, "mensagem" => "Informe o preço da cama."]);
}
if (!is_numeric($descontoInteiro) || $descontoInteiro < 0) {
    responder(["sucesso" => false, "mensagem" => "Desconto inválido."]);
}
$banheiro = $banheiro == 1 ? 1 : 0;

// Nome repetido?
$stmt = preparar($conn, "SELECT id FROM quartos WHERE nome = ?");
$stmt->bind_param("s", $nome);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "Já existe um quarto com esse nome."]);
}
$stmt->close();

$foto = salvarFotoEnviada("foto");   // null se não mandou foto

// ---------- INSERT ----------
$stmt = preparar($conn, "INSERT INTO quartos (nome, capacidade, banheiro_privativo, incidencia_solar, descricao, preco_cama, desconto_inteiro, foto)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("siissdds", $nome, $capacidade, $banheiro, $incidenciaSolar, $descricao, $precoCama, $descontoInteiro, $foto);

if ($stmt->execute()) {
    responder(["sucesso" => true, "mensagem" => "Quarto cadastrado com sucesso!", "id" => $conn->insert_id]);
} else {
    apagarFoto($foto);
    responder(["sucesso" => false, "mensagem" => "Erro ao cadastrar: " . $stmt->error]);
}
?>
