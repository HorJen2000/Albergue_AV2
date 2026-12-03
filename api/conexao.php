<?php
// conexao.php - todos os .php da pasta api/ fazem: require "conexao.php";

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "albergue";

header("Content-Type: application/json; charset=utf-8");
date_default_timezone_set("America/Sao_Paulo");

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(["sucesso" => false, "mensagem" => "Falha na conexão: " . $conn->connect_error], JSON_UNESCAPED_UNICODE);
    exit;
}

$conn->set_charset("utf8mb4");

function responder($dados)
{
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// prepare() que avisa em JSON se o SQL estiver errado
function preparar($conn, $sql)
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        responder(["sucesso" => false, "mensagem" => "Erro no SQL: " . $conn->error]);
    }
    return $stmt;
}

// Para arquivos que alteram dados
function exigirPost()
{
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        responder(["sucesso" => false, "mensagem" => "Use POST."]);
    }
}
?>
