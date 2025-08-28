<?php
header('Content-Type: application/json');

ini_set('display_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "universidade_corporativa";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erro de conexão com o banco: " . $conn->connect_error
    ]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    http_response_code(400);
    echo json_encode([ "success" => false, "message" => "Payload inválido ou vazio" ]);
    exit();
}

$nome  = $conn->real_escape_string(trim($data['nome'] ?? ''));
$cargo = $conn->real_escape_string(trim($data['cargo'] ?? ''));
$sexo  = $conn->real_escape_string(trim($data['sexo'] ?? ''));
$cpf   = $conn->real_escape_string(trim($data['cpf'] ?? ''));
$email = $conn->real_escape_string(trim($data['email'] ?? ''));
$senha = $conn->real_escape_string(trim($data['senha'] ?? ''));

if (!$nome || !$cargo || !$sexo || !$cpf || !$email || !$senha) {
    http_response_code(400);
    echo json_encode([ "success" => false, "message" => "Todos os campos são obrigatórios." ]);
    exit();
}

$stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode([ "success" => false, "message" => "Este e-mail já está cadastrado." ]);
    $stmt->close();
    exit();
}
$stmt->close();

$stmt = $conn->prepare("
    INSERT INTO usuarios (nome, cargo, sexo, cpf, email, senha)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param("ssssss", $nome, $cargo, $sexo, $cpf, $email, $senha);

if ($stmt->execute()) {
    echo json_encode([ "success" => true, "message" => "Usuário cadastrado com sucesso!" ]);
} else {
    http_response_code(500);
    echo json_encode([ "success" => false, "message" => "Erro ao inserir: " . $stmt->error ]);
}

$stmt->close();
$conn->close();
?>
