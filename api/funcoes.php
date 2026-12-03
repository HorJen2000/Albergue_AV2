<?php
// =====================================================================
// funcoes.php - as REGRAS DE NEGÓCIO do enunciado ficam aqui
// (usado por clientes, reservas e Ver vagas)
// =====================================================================

// ---------------------------------------------------------------------
// DATAS
// ---------------------------------------------------------------------

// A data existe de verdade no formato AAAA-MM-DD? (o <input type="date"> envia assim)
function dataValida($data)
{
    $d = DateTime::createFromFormat("Y-m-d", $data);
    return $d && $d->format("Y-m-d") === $data;
}

// Quantos dias faltam de hoje até a data (negativo se já passou)
function diasAte($data)
{
    $hoje = new DateTime(date("Y-m-d"));
    $diferenca = $hoje->diff(new DateTime($data));
    return $diferenca->invert ? -$diferenca->days : $diferenca->days;
}

// Número de diárias entre a entrada e a saída
function contarDiarias($entrada, $saida)
{
    return (new DateTime($entrada))->diff(new DateTime($saida))->days;
}

// ---------------------------------------------------------------------
// DOCUMENTOS ("o sistema deve validar a consistência do documento")
// ---------------------------------------------------------------------

// CPF: confere os dois dígitos verificadores
function validarCPF($cpf)
{
    $cpf = preg_replace('/\D/', '', $cpf);   // tira pontos e traço

    if (strlen($cpf) != 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;   // tamanho errado ou todos os dígitos iguais (111.111.111-11)
    }

    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += $cpf[$i] * (($t + 1) - $i);
        }
        $digito = ((10 * $soma) % 11) % 10;
        if ($cpf[$t] != $digito) {
            return false;
        }
    }
    return true;
}

// Deixa o CPF sempre no formato 000.000.000-00 (para não ter o mesmo CPF salvo de dois jeitos)
function formatarCPF($cpf)
{
    $n = preg_replace('/\D/', '', $cpf);
    return substr($n, 0, 3) . "." . substr($n, 3, 3) . "." . substr($n, 6, 3) . "-" . substr($n, 9, 2);
}

// Passaporte: de 6 a 9 letras/números (o formato varia por país)
function validarPassaporte($numero)
{
    return preg_match('/^[A-Z0-9]{6,9}$/', $numero) === 1;
}

// Valida nome, e-mail e documento do cliente (usado no incluir e no alterar).
// Devolve o documento já padronizado (CPF formatado / passaporte em maiúsculas).
function validarCliente($nome, $email, $tipoDocumento, $documento)
{
    if ($nome == "" || $email == "" || $documento == "") {
        responder(["sucesso" => false, "mensagem" => "Preencha nome, e-mail e documento."]);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        responder(["sucesso" => false, "mensagem" => "E-mail inválido."]);
    }

    if ($tipoDocumento == "CPF") {
        if (!validarCPF($documento)) {
            responder(["sucesso" => false, "mensagem" => "CPF inválido."]);
        }
        return formatarCPF($documento);
    }

    if ($tipoDocumento == "PASSAPORTE") {
        $documento = strtoupper(preg_replace('/\s/', '', $documento));
        if (!validarPassaporte($documento)) {
            responder(["sucesso" => false, "mensagem" => "Passaporte inválido (use de 6 a 9 letras e números)."]);
        }
        return $documento;
    }

    responder(["sucesso" => false, "mensagem" => "Escolha o tipo de documento (CPF ou passaporte)."]);
}

// Preferências aceitas (para não gravar qualquer texto)
function preferenciaValida($valor, $opcoes)
{
    return in_array($valor, $opcoes) ? $valor : "Indiferente";
}

// ---------------------------------------------------------------------
// CARACTERÍSTICAS DA CAMA (tabela de ligação cama_caracteristica)
// ---------------------------------------------------------------------

// Recebe o array das caixinhas marcadas (name="caracteristicas[]") e devolve só ids válidos
function lerCaracteristicas($conn, $recebidas)
{
    if (!is_array($recebidas)) return [];

    $ids = array_unique(array_map("intval", $recebidas));   // converte para inteiro e tira repetidos

    $stmt = preparar($conn, "SELECT id FROM caracteristicas WHERE id = ?");
    foreach ($ids as $id) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows == 0) {
            responder(["sucesso" => false, "mensagem" => "Característica inválida (id $id)."]);
        }
    }
    $stmt->close();

    return $ids;
}

// Grava as ligações "esta cama tem estas características"
function gravarCaracteristicas($conn, $camaId, $ids)
{
    $stmt = preparar($conn, "INSERT INTO cama_caracteristica (cama_id, caracteristica_id) VALUES (?, ?)");
    foreach ($ids as $caracteristicaId) {
        $stmt->bind_param("ii", $camaId, $caracteristicaId);
        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }
    }
    $stmt->close();
}

// ---------------------------------------------------------------------
// FOTO DO QUARTO (upload)
// Devolve o nome do arquivo salvo em uploads/, ou null se nenhuma foto foi enviada.
// ---------------------------------------------------------------------
function salvarFotoEnviada($campo)
{
    if (!isset($_FILES[$campo]) || $_FILES[$campo]["error"] == UPLOAD_ERR_NO_FILE) {
        return null;   // foto é opcional
    }

    $arquivo = $_FILES[$campo];

    if ($arquivo["error"] != UPLOAD_ERR_OK || $arquivo["size"] > 2 * 1024 * 1024) {
        responder(["sucesso" => false, "mensagem" => "Foto inválida (máximo 2 MB)."]);
    }

    // Confere pelo CONTEÚDO se é imagem mesmo (a extensão do nome pode ser falsa)
    $info = getimagesize($arquivo["tmp_name"]);
    $tipos = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

    if ($info === false || !isset($tipos[$info["mime"]])) {
        responder(["sucesso" => false, "mensagem" => "A foto precisa ser JPG, PNG ou WEBP."]);
    }

    $nome = uniqid("quarto_") . "." . $tipos[$info["mime"]];

    // A pasta uploads/ fica na raiz do projeto (um nível acima de api/)
    if (!move_uploaded_file($arquivo["tmp_name"], __DIR__ . "/../uploads/" . $nome)) {
        responder(["sucesso" => false, "mensagem" => "Não foi possível salvar a foto."]);
    }

    return $nome;
}

function apagarFoto($nome)
{
    if ($nome) {
        $caminho = __DIR__ . "/../uploads/" . basename($nome);
        if (file_exists($caminho)) unlink($caminho);
    }
}

// ---------------------------------------------------------------------
// VAGAS E PREÇO
// ---------------------------------------------------------------------

// Quantas camas do quarto já estão ocupadas no período (só reservas confirmadas).
// Duas reservas se cruzam quando: entrada_existente < saida_nova E saida_existente > entrada_nova
function camasOcupadas($conn, $quartoId, $entrada, $saida, $ignorarReservaId = 0)
{
    $stmt = preparar($conn, "SELECT COALESCE(SUM(quantidade_camas), 0) AS ocupadas
                             FROM reservas
                             WHERE quarto_id = ? AND id <> ? AND status = 'confirmada'
                               AND data_entrada < ? AND data_saida > ?");
    $stmt->bind_param("iiss", $quartoId, $ignorarReservaId, $saida, $entrada);
    $stmt->execute();
    $ocupadas = (int) $stmt->get_result()->fetch_assoc()["ocupadas"];
    $stmt->close();
    return $ocupadas;
}

// Valida a reserva e calcula o valor. Se algo estiver errado, já responde o erro em JSON.
// Regras do enunciado:
//   - cama: diárias x camas x preço da cama
//   - quarto inteiro: todas as camas, menos o desconto fixo do quarto
//   - não pode passar da capacidade nas datas escolhidas
function calcularReserva($conn, $quartoId, $entrada, $saida, $quartoInteiro, $camas, $ignorarReservaId = 0)
{
    if (!dataValida($entrada) || !dataValida($saida)) {
        responder(["sucesso" => false, "mensagem" => "Datas inválidas."]);
    }
    if ($saida <= $entrada) {   // datas AAAA-MM-DD podem ser comparadas como texto
        responder(["sucesso" => false, "mensagem" => "A data de saída precisa ser depois da entrada."]);
    }
    if (diasAte($entrada) < 0) {
        responder(["sucesso" => false, "mensagem" => "A data de entrada não pode estar no passado."]);
    }

    $stmt = preparar($conn, "SELECT id, nome, capacidade, preco_cama, desconto_inteiro FROM quartos WHERE id = ?");
    $stmt->bind_param("i", $quartoId);
    $stmt->execute();
    $quarto = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$quarto) {
        responder(["sucesso" => false, "mensagem" => "Quarto não encontrado."]);
    }

    if ($quartoInteiro) {
        $camas = (int) $quarto["capacidade"];
    }
    if ($camas < 1 || $camas > $quarto["capacidade"]) {
        responder(["sucesso" => false, "mensagem" => "Quantidade de camas inválida para o " . $quarto["nome"] . "."]);
    }

    $ocupadas = camasOcupadas($conn, $quartoId, $entrada, $saida, $ignorarReservaId);
    $livres   = $quarto["capacidade"] - $ocupadas;

    if ($quartoInteiro && $ocupadas > 0) {
        responder(["sucesso" => false, "mensagem" => "Não é possível fechar o " . $quarto["nome"] . " inteiro: já há $ocupadas cama(s) reservada(s) nessas datas."]);
    }
    if ($camas > $livres) {
        responder(["sucesso" => false, "mensagem" => "Não há vagas suficientes no " . $quarto["nome"] . " nessas datas (livres: $livres)."]);
    }

    $diarias  = contarDiarias($entrada, $saida);
    $subtotal = $diarias * $camas * $quarto["preco_cama"];
    $desconto = $quartoInteiro ? (float) $quarto["desconto_inteiro"] : 0;

    return [
        "camas"    => $camas,
        "diarias"  => $diarias,
        "subtotal" => round($subtotal, 2),
        "desconto" => round($desconto, 2),
        "total"    => round($subtotal - $desconto, 2)
    ];
}

// ---------------------------------------------------------------------
// CANCELAMENTO E ALTERAÇÃO (antecedência em relação à data de entrada)
//   mais de 7 dias   -> pode, estorno de 100%
//   de 3 a 7 dias    -> pode, estorno de 50%
//   menos de 3 dias  -> não pode alterar nem cancelar (sem reembolso)
// ---------------------------------------------------------------------
function percentualEstorno($dataEntrada)
{
    $dias = diasAte($dataEntrada);
    if ($dias > 7)  return 100;
    if ($dias >= 3) return 50;
    return 0;
}

function podeAlterarOuCancelar($dataEntrada)
{
    return diasAte($dataEntrada) >= 3;
}
?>
