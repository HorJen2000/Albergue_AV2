<?php
// UPDATE - edita um quarto. Se vier uma foto nova, troca a antiga.
require "conexao.php";
require "funcoes.php";
exigirPost();

$id               = (int) ($_POST["id"] ?? 0);
$nome             = trim($_POST["nome"] ?? "");
$capacidade       = (int) ($_POST["capacidade"] ?? 0);
$banheiro         = (int) ($_POST["banheiro_privativo"] ?? 0) == 1 ? 1 : 0;
$incidenciaSolar  = $_POST["incidencia_solar"] ?? "";
$descricao        = trim($_POST["descricao"] ?? "");
$precoCama        = $_POST["preco_cama"] ?? "";
$descontoInteiro  = $_POST["desconto_inteiro"] ?? "0";

// O quarto existe? (pega a foto atual para trocar se vier outra)
$stmt = preparar($conn, "SELECT foto FROM quartos WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$atual = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$atual) {
    responder(["sucesso" => false, "mensagem" => "Quarto não encontrado."]);
}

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

// Nome repetido em OUTRO quarto?
$stmt = preparar($conn, "SELECT id FROM quartos WHERE nome = ? AND id <> ?");
$stmt->bind_param("si", $nome, $id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    responder(["sucesso" => false, "mensagem" => "Já existe outro quarto com esse nome."]);
}
$stmt->close();

// Não deixa diminuir a capacidade abaixo do que já está reservado no futuro
$stmt = preparar($conn, "SELECT COALESCE(MAX(quantidade_camas), 0) AS maior FROM reservas
                         WHERE quarto_id = ? AND status = 'confirmada' AND data_saida > ?");
$hoje = date("Y-m-d");
$stmt->bind_param("is", $id, $hoje);
$stmt->execute();
$maiorReserva = (int) $stmt->get_result()->fetch_assoc()["maior"];
$stmt->close();

if ($capacidade < $maiorReserva) {
    responder(["sucesso" => false, "mensagem" => "Há uma reserva futura de $maiorReserva camas neste quarto. A capacidade não pode ser menor que isso."]);
}

// Não deixa a capacidade ficar menor que o número de camas já cadastradas no quarto
$stmt = preparar($conn, "SELECT COUNT(*) AS qtd FROM camas WHERE quarto_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$qtdCamas = (int) $stmt->get_result()->fetch_assoc()["qtd"];
$stmt->close();

if ($capacidade < $qtdCamas) {
    responder(["sucesso" => false, "mensagem" => "Este quarto tem $qtdCamas camas cadastradas. Exclua camas antes de diminuir a capacidade."]);
}

// ---------- Foto ----------
$fotoNova = salvarFotoEnviada("foto");
$foto = $fotoNova ? $fotoNova : $atual["foto"];   // sem foto nova, mantém a antiga

// ---------- UPDATE ----------
$stmt = preparar($conn, "UPDATE quartos
                         SET nome = ?, capacidade = ?, banheiro_privativo = ?, incidencia_solar = ?,
                             descricao = ?, preco_cama = ?, desconto_inteiro = ?, foto = ?
                         WHERE id = ?");
$stmt->bind_param("siissddsi", $nome, $capacidade, $banheiro, $incidenciaSolar, $descricao, $precoCama, $descontoInteiro, $foto, $id);

if ($stmt->execute()) {
    if ($fotoNova) apagarFoto($atual["foto"]);   // apaga a foto antiga do disco
    responder(["sucesso" => true, "mensagem" => "Quarto alterado com sucesso!"]);
} else {
    if ($fotoNova) apagarFoto($fotoNova);
    responder(["sucesso" => false, "mensagem" => "Erro ao alterar: " . $stmt->error]);
}
?>
