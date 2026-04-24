<?php
require 'header.php';
require 'conexao.php';


if (!isset($_SESSION['id_usuario'])) {
  header("Location: login.php");
  exit;
}

$id_usuario = $_SESSION['id_usuario'];
$mensagem = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['biografia']) && !isset($_POST['conteudo_postagem']) && !isset($_POST['conteudo_comentario'])) {
  $biografia = trim($_POST['biografia']);


  if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === 0) {
    $arquivo = $_FILES['foto_perfil'];
    $extensao = pathinfo($arquivo['name'], PATHINFO_EXTENSION);
    $nome_novo = 'perfil_' . $id_usuario . '_' . time() . '.' . $extensao;
    $caminho = 'uploads/' . $nome_novo;

    if (!is_dir('uploads'))
      mkdir('uploads', 0777, true);

    if (move_uploaded_file($arquivo['tmp_name'], $caminho)) {
      $stmt = $conexao->prepare("UPDATE usuarios SET foto_perfil = ?, biografia = ? WHERE id_usuario = ?");
      $stmt->bind_param("ssi", $caminho, $biografia, $id_usuario);
      $stmt->execute();
      $stmt->close();
      $_SESSION['foto_perfil'] = $caminho;
      $mensagem = "<div class='alert alert-success'>Perfil atualizado com sucesso!</div>";
    } else {
      $mensagem = "<div class='alert alert-danger'>Erro ao enviar a imagem.</div>";
    }
  } else {
    $stmt = $conexao->prepare("UPDATE usuarios SET biografia = ? WHERE id_usuario = ?");
    $stmt->bind_param("si", $biografia, $id_usuario);
    $stmt->execute();
    $stmt->close();
    $mensagem = "<div class='alert alert-success'>Perfil atualizado com sucesso!</div>";
  }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conteudo_postagem'])) {
  $conteudo = trim($_POST['conteudo_postagem']);
  if ($conteudo !== "") {
    $stmt = $conexao->prepare("INSERT INTO postagens (id_usuario, conteudo) VALUES (?, ?)");
    $stmt->bind_param("is", $id_usuario, $conteudo);
    $stmt->execute();
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
  }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conteudo_comentario'], $_POST['id_post_comentar'])) {
  $conteudo = trim($_POST['conteudo_comentario']);
  $id_post_comentar = intval($_POST['id_post_comentar']);
  if ($conteudo !== "") {
    $stmt = $conexao->prepare("INSERT INTO comentarios (id_post, id_usuario, conteudo) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $id_post_comentar, $id_usuario, $conteudo);
    $stmt->execute();
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
  }
}


$stmt = $conexao->prepare("SELECT nome_usuario, email, biografia, foto_perfil FROM usuarios WHERE id_usuario = ?");
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();


$postagens = [];
$stmt = $conexao->prepare("SELECT id_post, conteudo, imagem, criado_em FROM postagens WHERE id_usuario = ? ORDER BY criado_em DESC");
$stmt->bind_param("i", $id_usuario);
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

<div class="container mt-5">
  <div class="row">

    <div class="col-md-4" data-aos="fade-right">
      <div class="card shadow-sm text-center">
        <div class="card-body">
          <img src="<?= $usuario['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png' ?>"
            class="profile-avatar mb-3" alt="Foto de perfil">
          <h4><?= htmlspecialchars($usuario['nome_usuario']) ?></h4>
          <p class="text-muted"><?= htmlspecialchars($usuario['email']) ?></p>
          <p id="biografia-text"><?= nl2br(htmlspecialchars($usuario['biografia'])) ?></p>


          <button type="button" class="btn btn-primary btn-sm w-100 mb-2" data-bs-toggle="modal"
            data-bs-target="#chatModal">
            <i class="bi bi-chat-dots-fill"></i> Bate-papo
          </button>


          <button class="btn btn-outline-primary btn-sm w-100 mb-2" id="btnEditarPerfil">Editar Perfil</button>


          <a href="logout.php" class="btn btn-outline-danger btn-sm w-100">Sair</a>


          <form method="POST" enctype="multipart/form-data" id="formEditarPerfil" style="display:none;"
            class="mt-3 text-start">
            <?= $mensagem ?>
            <div class="mb-3">
              <label class="form-label">Biografia</label>
              <textarea name="biografia" class="form-control"
                rows="3"><?= htmlspecialchars($usuario['biografia']) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Foto de perfil</label>
              <input type="file" name="foto_perfil" class="form-control" accept="image/*">
            </div>
            <button type="submit" class="btn btn-success w-100">Salvar alterações</button>
            <button type="button" class="btn btn-secondary w-100 mt-2" id="btnCancelarEdicao">Cancelar</button>
          </form>
        </div>
      </div>
    </div>


    <div class="col-md-8" data-aos="fade-left">
      <h5>Criar postagem</h5>
      <div class="card mb-3">
        <div class="card-body">
          <form method="POST">
            <div class="mb-3">
              <textarea name="conteudo_postagem" class="form-control" rows="3" placeholder="O que você está pensando?"
                required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Postar</button>
          </form>
        </div>
      </div>

      <h5>Suas postagens</h5>
      <?php if ($postagens): ?>
        <?php foreach ($postagens as $post): ?>
          <div class="card mb-3" data-aos="fade-left">
            <div class="card-body">
              <p><?= nl2br(htmlspecialchars($post['conteudo'])) ?></p>
              <?php if (!empty($post['imagem'])): ?>
                <img src="<?= htmlspecialchars($post['imagem']) ?>" class="img-fluid rounded mb-2 mt-2">
              <?php endif; ?>
              <small class="text-muted"><?= htmlspecialchars($post['criado_em']) ?></small>


              <div class="mt-2 ps-4">
                <?php if (!empty($comentarios_por_post[$post['id_post']])): ?>
                  <?php foreach ($comentarios_por_post[$post['id_post']] as $c): ?>
                    <div class="d-flex mb-1">
                      <a href="perfil_publico.php?id=<?= $c['id_usuario'] ?>">
                        <img src="<?= $c['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png' ?>"
                          style="width:32px;height:32px;border-radius:50%;object-fit:cover;" class="me-2">
                      </a>
                      <div>
                        <a href="perfil_publico.php?id=<?= $c['id_usuario'] ?>" class="fw-bold text-decoration-none"
                          style="color:white;">
                          <?= htmlspecialchars($c['nome_usuario']) ?>
                        </a>
                        <p class="mb-0" style="color:white;"><?= nl2br(htmlspecialchars($c['conteudo'])) ?></p>
                        <small class="text-muted"><?= $c['criado_em'] ?></small>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>


                <form method="POST" class="mt-2">
                  <input type="hidden" name="id_post_comentar" value="<?= $post['id_post'] ?>">
                  <div class="input-group">
                    <input type="text" name="conteudo_comentario" class="form-control" placeholder="Comentar..." required>
                    <button type="submit" class="btn btn-primary">Enviar</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-muted">Você ainda não fez nenhuma postagem.</p>
      <?php endif; ?>
    </div>
  </div>
</div>


<div class="modal fade" id="chatModal" tabindex="-1" aria-labelledby="chatModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header">
        <h5 class="modal-title" id="chatModalLabel">Escolha um usuário</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <?php
        $stmt = $conexao->prepare("SELECT id_usuario, nome_usuario, foto_perfil FROM usuarios WHERE id_usuario != ?");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $usuarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        ?>
        <?php if ($usuarios): ?>
          <div class="list-group">
            <?php foreach ($usuarios as $u): ?>
              <a href="mensagens.php?id=<?= $u['id_usuario'] ?>"
                class="list-group-item list-group-item-action d-flex align-items-center bg-dark text-white">
                <img src="<?= $u['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png' ?>" class="me-2"
                  style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                <?= htmlspecialchars($u['nome_usuario']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p>Nenhum outro usuário encontrado.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

  const btnEditar = document.getElementById('btnEditarPerfil');
  const formEditar = document.getElementById('formEditarPerfil');
  const biografiaText = document.getElementById('biografia-text');
  const btnCancelar = document.getElementById('btnCancelarEdicao');

  btnEditar.addEventListener('click', () => {
    formEditar.style.display = 'block';
    biografiaText.style.display = 'none';
    btnEditar.style.display = 'none';
  });

  btnCancelar.addEventListener('click', () => {
    formEditar.style.display = 'none';
    biografiaText.style.display = 'block';
    btnEditar.style.display = 'inline-block';
  });


  const chatBoxes = document.querySelectorAll('.card-body');
  chatBoxes.forEach(box => box.scrollTop = box.scrollHeight);
</script>