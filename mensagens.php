<?php
session_start();
ob_start();
require 'header.php';
require 'conexao.php';


if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$id_usuario = $_SESSION['id_usuario'];
$id_destinatario = $_GET['id'] ?? null;


if (!$id_destinatario) {
    $res = $conexao->query("SELECT id_usuario, nome_usuario, foto_perfil FROM usuarios WHERE id_usuario != $id_usuario ORDER BY nome_usuario ASC");
    $usuarios = $res->fetch_all(MYSQLI_ASSOC);
    ?>
    <div class="container mt-5" style="max-width: 600px;">
        <h4>Escolha um usuário para conversar</h4>
        <?php if ($usuarios): ?>
            <div class="list-group mt-3">
                <?php foreach ($usuarios as $u): ?>
                    <a href="mensagens.php?id=<?= $u['id_usuario'] ?>"
                        class="list-group-item list-group-item-action d-flex align-items-center">
                        <img src="<?= htmlspecialchars($u['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png') ?>"
                            alt="Foto" style="width:40px;height:40px;border-radius:50%;object-fit:cover;margin-right:10px;">
                        <?= htmlspecialchars($u['nome_usuario']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted mt-3">Nenhum outro usuário cadastrado.</p>
        <?php endif; ?>
    </div>
    <?php
    exit;
}


$stmt = $conexao->prepare("SELECT nome_usuario, foto_perfil FROM usuarios WHERE id_usuario = ?");
$stmt->bind_param("i", $id_destinatario);
$stmt->execute();
$dados_destino = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$dados_destino) {
    echo "<div class='container mt-5'><p class='text-danger'>Usuário não encontrado.</p></div>";
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mensagem'])) {
    $mensagem = trim($_POST['mensagem']);
    if ($mensagem !== "") {
        $stmt = $conexao->prepare("INSERT INTO mensagens (id_remetente, id_destinatario, conteudo) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $id_usuario, $id_destinatario, $mensagem);
        $stmt->execute();
        $stmt->close();
        header("Location: mensagens.php?id=$id_destinatario");
        exit;
    }
}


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
?>

<div class="container mt-4" style="max-width: 600px;">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex align-items-center">
            <img src="<?= htmlspecialchars($dados_destino['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png') ?>"
                alt="Foto" style="width:40px;height:40px;border-radius:50%;object-fit:cover;margin-right:10px;">
            <strong><?= htmlspecialchars($dados_destino['nome_usuario']) ?></strong>
        </div>

        <div class="card-body" style="height: 400px; overflow-y: auto;" id="chat-box">
            <?php foreach ($mensagens as $msg): ?>
                <div
                    class="mb-2 d-flex <?= $msg['id_remetente'] == $id_usuario ? 'justify-content-end' : 'justify-content-start' ?>">
                    <div class="p-2 rounded <?= $msg['id_remetente'] == $id_usuario ? 'bg-primary text-white' : 'bg-light text-dark border' ?>"
                        style="max-width: 70%;">
                        <?= nl2br(htmlspecialchars($msg['conteudo'])) ?>
                        <div class="text-end text-muted" style="font-size: 0.75rem;">
                            <?= date('H:i', strtotime($msg['enviado_em'])) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card-footer">
            <form method="POST" class="d-flex">
                <input type="text" name="mensagem" class="form-control me-2" placeholder="Digite sua mensagem..."
                    required>
                <button type="submit" class="btn btn-primary">Enviar</button>
            </form>
        </div>
    </div>
</div>

<script>

    const chatBox = document.getElementById('chat-box');
    chatBox.scrollTop = chatBox.scrollHeight;
</script>

<script>
    function carregarMensagens() {
        fetch('buscar_mensagens.php')
            .then(res => res.json())
            .then(data => {
                const container = document.getElementById('mensagens');
                container.innerHTML = '';
                data.reverse().forEach(msg => {
                    const div = document.createElement('div');
                    div.classList.add('card', 'mb-2', 'p-2');
                    div.innerHTML = `
                <div class="d-flex align-items-center">
                    <img src="${msg.profile_avatar}" class="profile-avatar me-2">
                    <strong>${msg.nome}</strong>
                </div>
                <div>${msg.mensagem}</div>
            `;
                    container.appendChild(div);
                });
                container.scrollTop = container.scrollHeight;
            })
            .catch(err => console.error(err));
    }

    carregarMensagens();

    setInterval(carregarMensagens, 2000);
</script>


<?php
ob_end_flush();
?>