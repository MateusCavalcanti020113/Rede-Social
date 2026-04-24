<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['id_usuario']) || !isset($_POST['mensagem']) || !isset($_POST['destinatario'])) {
    http_response_code(400);
    exit;
}

$id_usuario = $_SESSION['id_usuario'];
$id_destinatario = (int)$_POST['destinatario'];
$mensagem = trim($_POST['mensagem']);

if ($mensagem === "") {
    http_response_code(400);
    exit;
}

$stmt = $conexao->prepare("INSERT INTO mensagens (id_remetente, id_destinatario, conteudo) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $id_usuario, $id_destinatario, $mensagem);
$stmt->execute();
$stmt->close();

echo json_encode(['status' => 'ok']);
