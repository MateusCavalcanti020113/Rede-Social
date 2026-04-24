<?php
require 'header.php';
require 'conexao.php';


if (!isset($_SESSION['id_usuario'])) {
  header("Location: login.php");
  exit;
}

$id_usuario_logado = $_SESSION['id_usuario'];
$id_perfil = $_GET['id'] ?? $id_usuario_logado;


$stmt = $conexao->prepare("SELECT nome_usuario, email, biografia, foto_perfil FROM usuarios WHERE id_usuario = ?");
$stmt->bind_param("i", $id_perfil);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$usuario) {
  echo "<div class='container mt-5'><p class='text-danger'>Usuário não encontrado.</p></div>";
  exit;
}


$postagens = [];
$stmt = $conexao->prepare("SELECT id_post, conteudo, imagem, criado_em FROM postagens WHERE id_usuario = ? ORDER BY criado_em DESC");
$stmt->bind_param("i", $id_perfil);
$stmt->execute();
$postagens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();


$comentarios_por_post = [];
if ($postagens) {
  $ids = implode(',', array_column($postagens, 'id_post'));
  $res = $conexao->query("
        SELECT c.id_comentario, c.id_post, c.id_usuario, c.conteudo, c.criado_em, u.nome_usuario, u.foto_perfil
        FROM comentarios c
        JOIN usuarios u ON c.id_usuario = u.id_usuario
        WHERE c.id_post IN ($ids)
        ORDER BY c.criado_em ASC
    ");
  while ($row = $res->fetch_assoc()) {
    $comentarios_por_post[$row['id_post']][] = $row;
  }
}
?>

<style>
  .profile-avatar {
    width: 48px;
    height: 48px;
    object-fit: cover;
    border-radius: 50%;
  }

  .img-post {
    max-height: 400px;
    object-fit: cover;
  }

  .card {
    background-color: #242526;
    color: #e4e6eb;
    border: none;
    margin-bottom: 1rem;
  }
</style>

<div class="container mt-5">
  <div class="row">

    <div class="col-md-4" data-aos="fade-right">
      <div class="card shadow-sm text-center">
        <div class="card-body">
          <img
            src="<?= htmlspecialchars($usuario['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png') ?>"
            class="profile-avatar mb-3" alt="Foto de perfil">
          <h4><?= htmlspecialchars($usuario['nome_usuario']) ?></h4>
          <?php if ($id_perfil == $id_usuario_logado): ?>
            <p class="text-muted"><?= htmlspecialchars($usuario['email']) ?></p>
          <?php endif; ?>
          <p><?= nl2br(htmlspecialchars($usuario['biografia'])) ?></p>


          <?php if ($id_perfil != $id_usuario_logado): ?>
            <a href="mensagens.php?id=<?= $id_perfil ?>" class="btn btn-primary w-100 mb-2">
              <i class="bi bi-chat-dots-fill"></i> Bate-papo
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>


    <div class="col-md-8" data-aos="fade-up" data-aos-delay="200" data-aos-duration="900">
      <h5>Postagens</h5>
      <?php if ($postagens): ?>
        <?php foreach ($postagens as $post): ?>
          <div class="card shadow-sm" style="background-color: rgba(255,255,255,0.1);">
            <div class="card-body">
              <p><?= nl2br(htmlspecialchars($post['conteudo'])) ?></p>
              <?php if (!empty($post['imagem'])): ?>
                <img src="<?= htmlspecialchars($post['imagem']) ?>" class="img-fluid rounded mb-2 mt-2 img-post">
              <?php endif; ?>
              <small class="text-muted"><?= htmlspecialchars($post['criado_em']) ?></small>


              <div class="mt-2 ps-4" data-aos="fade-left" data-aos-delay="100" data-aos-duration="100">
                <?php if (!empty($comentarios_por_post[$post['id_post']])): ?>
                  <?php foreach ($comentarios_por_post[$post['id_post']] as $c): ?>
                    <div class="d-flex mb-1">
                      <a href="perfil_publico.php?id=<?= $c['id_usuario'] ?>">
                        <img
                          src="<?= htmlspecialchars($c['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png') ?>"
                          class="me-2" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                      </a>
                      <div>
                        <a href="perfil_publico.php?id=<?= $c['id_usuario'] ?>" class="fw-bold text-decoration-none"
                          style="color:white;">
                          <?= htmlspecialchars($c['nome_usuario']) ?>
                        </a>
                        <p class="mb-0" style="color:white;"><?= nl2br(htmlspecialchars($c['conteudo'])) ?></p>
                        <small class="text-muted"><?= htmlspecialchars($c['criado_em']) ?></small>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>

            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-muted">Nenhuma postagem.</p>
      <?php endif; ?>
    </div>
  </div>
</div>