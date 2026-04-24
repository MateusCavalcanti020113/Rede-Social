<?php
session_start();
ob_start();
require 'conexao.php';
require 'header.php';


if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: index.php");
    exit;
}


if (isset($_GET['delete_user'])) {
    $id = (int) $_GET['delete_user'];
    $conexao->query("DELETE FROM usuarios WHERE id_usuario = $id");
    header("Location: admin.php");
    exit;
}

if (isset($_GET['delete_post'])) {
    $id = (int) $_GET['delete_post'];
    $conexao->query("DELETE FROM postagens WHERE id_post = $id");
    header("Location: admin.php");
    exit;
}

if (isset($_GET['delete_comment'])) {
    $id = (int) $_GET['delete_comment'];
    $conexao->query("DELETE FROM comentarios WHERE id_comentario = $id");
    header("Location: admin.php");
    exit;
}

if (isset($_GET['promote_user'])) {
    $id = (int) $_GET['promote_user'];
    $conexao->query("UPDATE usuarios SET is_admin = TRUE WHERE id_usuario = $id");
    header("Location: admin.php");
    exit;
}


$usuarios = $conexao->query("SELECT id_usuario, nome_usuario, email, is_admin FROM usuarios")->fetch_all(MYSQLI_ASSOC);
$postagens = $conexao->query("
    SELECT p.id_post, p.conteudo, u.nome_usuario
    FROM postagens p
    JOIN usuarios u ON p.id_usuario = u.id_usuario
    ORDER BY p.id_post DESC
")->fetch_all(MYSQLI_ASSOC);


$comentarios = $conexao->query("SELECT id_comentario, conteudo FROM comentarios ORDER BY id_comentario DESC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="container mt-5">
    <h2 class="mb-4 text-center text-primary">Painel de Administração</h2>


    <div class="card mb-4">
        <div class="card-header bg-dark text-white">Usuários</div>
        <div class="card-body">
            <table class="table table-dark table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Admin</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?= $u['id_usuario'] ?></td>
                            <td><?= htmlspecialchars($u['nome_usuario']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= $u['is_admin'] ? '✅' : '❌' ?></td>
                            <td>
                                <?php if (!$u['is_admin']): ?>
                                    <a href="?promote_user=<?= $u['id_usuario'] ?>" class="btn btn-sm btn-success">Tornar
                                        Admin</a>
                                <?php endif; ?>
                                <a href="?delete_user=<?= $u['id_usuario'] ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Excluir este usuário?')">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>


    <div class="card mb-4">
        <div class="card-header bg-primary text-white">Postagens</div>
        <div class="card-body">
            <?php if (empty($postagens)): ?>
                <p class="text-muted">Nenhuma postagem encontrada.</p>
            <?php else: ?>
                <ul class="list-group">
                    <?php foreach ($postagens as $p): ?>

                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div style="max-width: 75%;">
                                <strong><?= htmlspecialchars($p['nome_usuario']) ?>:</strong>
                                <?= htmlspecialchars($p['conteudo']) ?>
                            </div>

                            <a href="?delete_post=<?= $p['id_post'] ?>" class="btn btn-sm btn-danger"
                                onclick="return confirm('Excluir esta postagem?')">

                                <i class="bi bi-trash"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>


    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">Comentários</div>
        <div class="card-body">
            <?php if (empty($comentarios)): ?>
                <p class="text-muted">Nenhum comentário encontrado.</p>
            <?php else: ?>
                <ul class="list-group">
                    <?php foreach ($comentarios as $c): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div style="max-width: 75%;"><?= htmlspecialchars($c['conteudo']) ?></div>
                            <a href="?delete_comment=<?= $c['id_comentario'] ?>" class="btn btn-sm btn-danger"
                                onclick="return confirm('Excluir este comentário?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>
<?php ob_end_flush(); ?>