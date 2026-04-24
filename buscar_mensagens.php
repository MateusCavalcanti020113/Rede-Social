<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['id_usuario']) || !isset($_GET['destinatario'])) {
    echo json_encode([]);
    exit;
}

$id_usuario = $_SESSION['id_usuario'];
$id_destinatario = (int) $_GET['destinatario'];

$stmt = $conexao->prepare("
    SELECT m.*, u.nome_usuario, u.foto_perfil
    FROM mensagens m
    JOIN usuarios u ON m.id_remetente = u.id_usuario
    WHERE (m.id_remetente = ? AND m.id_destinatario = ?)
       OR (m.id_remetente = ? AND m.id_destinatario = ?)
    ORDER BY m.enviado_em ASC
");
$stmt->bind_param("iiii", $id_usuario, $id_destinatario, $id_destinatario, $id_usuario);
$stmt->execute();
$mensagens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode($mensagens);
