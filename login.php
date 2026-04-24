<?php
session_start();
require 'conexao.php';

$erro = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $email = trim($_POST['email']);
  $senha = trim($_POST['senha']);


  $stmt = $conexao->prepare("SELECT id_usuario, nome_usuario, senha, is_admin FROM usuarios WHERE email = ?");

  $stmt->bind_param("s", $email);
  $stmt->execute();
  $res = $stmt->get_result();

  if ($res->num_rows === 1) {
    $user = $res->fetch_assoc();

    if (password_verify($senha, $user['senha'])) {
      $_SESSION['id_usuario'] = $user['id_usuario'];
      $_SESSION['nome_usuario'] = $user['nome_usuario'];
      $_SESSION['is_admin'] = (bool) $user['is_admin'];

      header("Location: index.php");
      exit;
    } else {
      $erro = "Senha incorreta!";
    }
  } else {
    $erro = "Usuário não encontrado ou inativo.";
  }
}


?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="UTF-8">
  <title>Login - Fakebook</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">


  <canvas id="bgCanvas"></canvas>

  <style>
    body {
      background-color: #18191a;
      color: #e4e6eb;
      min-height: 100vh;
      margin: 0;
    }

    #bgCanvas {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: -1;
    }

    .card {
      background-color: rgba(36, 37, 38, 0.9);
      color: #e4e6eb;
      border: none;
    }

    .form-control {
      background-color: #3a3b3c;
      border: none;
      color: #e4e6eb;
    }

    .form-control:focus {
      background-color: #3a3b3c;
      color: #fff;
      box-shadow: 0 0 0 0.25rem rgba(35, 116, 225, .25);
    }

    .btn-success {
      background-color: #2374e1;
      border: none;
      color: #fff;
    }

    .btn-success:hover {
      background-color: #166fe5;
    }

    a {
      color: #e4e6eb;
      text-decoration: none;
    }

    a:hover {
      color: #b0b3b8;
    }
  </style>
</head>

<body>


  <?php include 'header.php'; ?>

  <div class="container mt-5" data-aos="flip-left" data-aos-duration="1700">
    <div class="row justify-content-center">
      <div class="col-md-4" style="width: 40vw;">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white">
            <h4>Entrar</h4>
          </div>
          <div class="card-body">
            <?php if ($erro): ?>
              <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>
            <form method="POST">
              <div class="mb-3">
                <label for="email" class="form-label" data-aos="zoom-in" data-aos-delay="400"
                  data-aos-duration="600">E-mail</label>
                <input type="email" name="email" id="email" class="form-control" data-aos="zoom-in" data-aos-delay="550"
                  data-aos-duration="600" required>
              </div>
              <div class="mb-3">
                <label for="senha" class="form-label" data-aos="zoom-in" data-aos-delay="700"
                  data-aos-duration="600">Senha</label>
                <input type="password" name="senha" id="senha" class="form-control" data-aos="zoom-in"
                  data-aos-delay="850" data-aos-duration="600" required>
              </div>
              <button type="submit" class="btn btn-success w-100" data-aos="zoom-in" data-aos-delay="950"
                data-aos-duration="600">Entrar</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>


  <script>
    const canvas = document.getElementById('bgCanvas');
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    const particles = [];
    for (let i = 0; i < 100; i++) {
      particles.push({
        x: Math.random() * canvas.width,
        y: Math.random() * canvas.height,
        r: Math.random() * 3 + 1,
        dx: (Math.random() - 0.5) * 1,
        dy: (Math.random() - 0.5) * 1
      });
    }

    function animate() {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      particles.forEach(p => {
        p.x += p.dx;
        p.y += p.dy;
        if (p.x > canvas.width) p.x = 0;
        if (p.x < 0) p.x = canvas.width;
        if (p.y > canvas.height) p.y = 0;
        if (p.y < 0) p.y = canvas.height;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(255,255,255,0.3)';
        ctx.fill();
      });
      requestAnimationFrame(animate);
    }
    animate();

    window.addEventListener('resize', () => {
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>