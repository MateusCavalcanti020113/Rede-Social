<?php
session_start();
require 'conexao.php';

$id_usuario = $_SESSION['id_usuario'] ?? null;
$nome_usuario = $_SESSION['nome_usuario'] ?? '';


if ($id_usuario && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_post'], $_POST['conteudo_comentario'])) {
    $conteudo = trim($_POST['conteudo_comentario']);
    $id_post = intval($_POST['id_post']);
    if ($conteudo !== "") {
        $stmt = $conexao->prepare("INSERT INTO comentarios (id_post, id_usuario, conteudo) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $id_post, $id_usuario, $conteudo);
        $stmt->execute();
        $stmt->close();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}


if ($id_usuario && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conteudo_postagem'])) {
    $conteudo = trim($_POST['conteudo_postagem']);
    $imagem_nome = null;

    if (isset($_FILES['imagem_post']) && $_FILES['imagem_post']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['imagem_post']['name'], PATHINFO_EXTENSION));
        $permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $permitidos)) {
            $pasta = 'uploads/';
            if (!is_dir($pasta))
                mkdir($pasta, 0777, true);
            $novo_nome = uniqid('post_', true) . '.' . $ext;
            $caminho = $pasta . $novo_nome;
            if (move_uploaded_file($_FILES['imagem_post']['tmp_name'], $caminho)) {
                $imagem_nome = $caminho;
            }
        }
    }

    if ($conteudo !== "" || $imagem_nome) {
        $stmt = $conexao->prepare("INSERT INTO postagens (id_usuario, conteudo, imagem) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $id_usuario, $conteudo, $imagem_nome);
        $stmt->execute();
        $stmt->close();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}



$postagens = [];
if ($id_usuario) {
    $stmt = $conexao->prepare("
        SELECT p.id_post, p.id_usuario, p.conteudo, p.imagem, p.criado_em, u.nome_usuario, u.foto_perfil 
        FROM postagens p
        JOIN usuarios u ON p.id_usuario = u.id_usuario
        ORDER BY p.criado_em DESC
    ");
    $stmt->execute();
    $resultado_posts = $stmt->get_result();
    $postagens = $resultado_posts->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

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


require 'header.php';
?>

<div class="container-fluid p-0">
    <?php if ($id_usuario): ?>

        <div class="container mt-4">
            <div class="card mb-3 shadow-sm" style="background-color: rgba(255,255,255,0.1); color: #fff;">
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" class="position-relative">
                        <div class="mb-3 position-relative">
                            <textarea name="conteudo_postagem" class="form-control text-white bg-dark" rows="3"
                                placeholder="O que você está pensando?" required></textarea>
                            <label for="imagem_post" class="position-absolute"
                                style="bottom:10px; right:10px; cursor:pointer; color:#2374e1; font-size:1.5rem;">
                                <i class="bi bi-camera-fill"></i>
                            </label>

                        </div>
                        <div class="mb-3 position-relative">
                            <input type="file" name="imagem_post" id="imagem_post" accept="image/*" style="display:none;">
                            <small id="nome_imagem" class="d-block mt-1 text-white" style="font-size:0.85rem;"></small>
                        </div>
                        <button type="submit" class="btn btn-primary">Postar</button>
                    </form>
                </div>
            </div>

            <?php if ($postagens): ?>
                <?php foreach ($postagens as $post): ?>
                    <div class="card mb-3 shadow-sm" data-aos="zoom-in"
                        style="background-color: rgba(255,255,255,0.1); color: #fff;">
                        <div class="card-body d-flex align-items-start">
                            <a href="perfil_publico.php?id=<?= $post['id_usuario'] ?>">
                                <img src="<?= $post['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png' ?>"
                                    alt="Avatar" class="me-3" style="width:48px;height:48px;border-radius:50%;object-fit:cover;">
                            </a>
                            <div class="w-100">
                                <a href="perfil_publico.php?id=<?= $post['id_usuario'] ?>"
                                    class="text-decoration-none fw-bold text-white"><?= $post['nome_usuario'] ?></a>
                                <p class="mb-1"><?= nl2br(htmlspecialchars($post['conteudo'])) ?></p>
                                <?php if (!empty($post['imagem'])): ?>
                                    <img src="<?= $post['imagem'] ?>" class="img-fluid rounded mb-2 mt-2"
                                        style="max-height:400px; object-fit:cover;">
                                <?php endif; ?>
                                <small class="text-muted"><?= $post['criado_em'] ?></small>


                                <div class="mt-2 ps-4">
                                    <?php if (!empty($comentarios_por_post[$post['id_post']])): ?>
                                        <?php foreach ($comentarios_por_post[$post['id_post']] as $c): ?>
                                            <div class="d-flex mb-1">
                                                <a href="perfil_publico.php?id=<?= $c['id_usuario'] ?>">
                                                    <img src="<?= $c['foto_perfil'] ?? 'https://cdn-icons-png.flaticon.com/512/149/149071.png' ?>"
                                                        style="width:32px;height:32px;border-radius:50%;object-fit:cover;" class="me-2">
                                                </a>
                                                <div>
                                                    <a href="perfil_publico.php?id=<?= $c['id_usuario'] ?>"
                                                        class="text-light text-decoration-none fw-bold"><?= $c['nome_usuario'] ?></a>
                                                    <p class="mb-0 text-light"><?= nl2br(htmlspecialchars($c['conteudo'])) ?></p>
                                                    <small class="text-muted"><?= $c['criado_em'] ?></small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>


                                    <form method="POST" class="mt-2">
                                        <input type="hidden" name="id_post" value="<?= $post['id_post'] ?>">
                                        <div class="input-group">
                                            <input type="text" name="conteudo_comentario" class="form-control form-control-sm"
                                                placeholder="Escreva um comentário..." required>
                                            <button class="btn btn-sm btn-secondary" type="submit">Comentar</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">Nenhuma postagem ainda.</p>
            <?php endif; ?>
        </div>

    <?php else: ?>

        <div class="position-relative" style="height: 100vh; overflow: hidden;">

            <div class="position-relative" style="height: 100vh; overflow: hidden;">

                <div class="position-absolute start-0 " style="top: 250px; padding-left: 100px;" data-aos="fade-right">
                    <h1 id="fakebook-title"
                        style="font-size: 10rem; font-weight: bold; color: #fff; text-shadow: 0 0 20px rgba(35,116,225,0.8);">
                        Fakebook
                    </h1>
                </div>


                <div class="position-absolute end-0 pe-5" style="top: 170px; width: 550px;" data-aos="flip-left"
                    data-aos-duration="1700" id="formulario">
                    <div class="card shadow-lg p-4"
                        style="background-color: rgba(36,37,38,0.9); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.1);">
                        <h4 class="text-center mb-3 text-light">Entrar</h4>
                        <form method="POST" action="login.php">
                            <div class="mb-3">
                                <label class="form-label text-light" data-aos="zoom-in" data-aos-delay="400"
                                    data-aos-duration="600">E-mail</label>
                                <input type="email" name="email" class="form-control bg-dark text-light border-0"
                                    placeholder="Digite seu e-mail" data-aos="zoom-in" data-aos-delay="550"
                                    data-aos-duration="600" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-light" data-aos="zoom-in" data-aos-delay="700"
                                    data-aos-duration="600">Senha</label>
                                <input type="password" name="senha" class="form-control bg-dark text-light border-0"
                                    placeholder="Digite sua senha" data-aos="zoom-in" data-aos-delay="850"
                                    data-aos-duration="600" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100" data-aos="zoom-in" data-aos-delay="1000"
                                data-aos-duration="600">Entrar</button>
                            <div class="text-center mt-3" data-aos="zoom-in" data-aos-delay="1150" data-aos-duration="600">
                                <a href="cadastro.php" class="text-decoration-none text-light">Criar nova conta</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>

    <?php endif; ?>
</div>
<script>
    const inputImagem = document.getElementById('imagem_post');
    const nomeImagem = document.getElementById('nome_imagem');

    inputImagem.addEventListener('change', () => {
        if (inputImagem.files.length > 0) {
            nomeImagem.textContent = inputImagem.files[0].name;
        } else {
            nomeImagem.textContent = '';
        }
    });
</script>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>