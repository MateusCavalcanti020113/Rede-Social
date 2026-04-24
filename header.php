<?php

if (session_status() === PHP_SESSION_NONE) {
  ob_start();
  session_start();
}


$pagina_atual = basename($_SERVER['PHP_SELF']);
?>

<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Fakebook</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">

  <canvas id="bgCanvas"></canvas>

  <style>
    body {
      background-color: #18191a;
      color: #e4e6eb;
    }

    .card {
      background-color: #242526;
      color: #e4e6eb;
      border: none;
    }

    .form-control {
      background-color: #3a3b3c;
      border: none;
      color: #e4e6eb;
    }

    .form-control::placeholder {
      color: rgba(255, 255, 255, 0.7) !important;
      opacity: 1 !important;
    }

    .btn-primary {
      background-color: #2374e1;
      border: none;
    }

    .btn-primary:hover {
      background-color: #166fe5;
    }

    a {
      color: #e4e6eb;
      text-decoration: none;
    }

    a:hover {
      color: #b0b3b8;
    }

    #fakebook-title {
      color: #fff;
      text-shadow: 0 0 15px rgba(0, 123, 255, 0.8);
    }

    .sidebar {
      min-width: 240px;
    }

    .profile-avatar {
      width: 48px;
      height: 48px;
      object-fit: cover;
      border-radius: 50%;
    }

    .card-post {
      margin-bottom: 1rem;
    }

    .chat-panel {
      max-height: 60vh;
      overflow: auto;
    }

    .like-active {
      color: #0d6efd;
      font-weight: 600;
    }

    .pointer {
      cursor: pointer;
    }

    @media (max-width:991px) {
      .sidebar {
        display: none
      }
    }

    #bgCanvas {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: -1;
    }

    <?php if (!isset($_SESSION['id_usuario'])): ?>
      html,
      body {
        height: 100%;
        overflow: hidden;
      }

      #fakebook-container {
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 50px;
      }

      #fakebook-title {
        font-size: 8rem;
        font-weight: bold;
        text-shadow: 0 0 20px rgba(35, 116, 225, 0.8);
      }

      #login-card {
        width: 350px;
      }

      @media (max-width: 992px) {
        #fakebook-title {
          display: none;
        }

        #formulario {
          display: flex;
          position: absolute !important;
          width: 100%;
          max-width: 350px;
          height: 100vh;
          justify-content: center !important;
          align-items: center !important;
          text-align: center;
          padding: 15px !important;
        }
      }

    <?php endif; ?>
  </style>
</head>

<body>
  <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
  <script>
    AOS.init({ duration: 300, once: true });
  </script>

  <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
      <a class="navbar-brand" href="index.php">Fakebook</a>
      <div class="d-flex gap-2 align-items-center">
        <?php if (isset($_SESSION['id_usuario'])): ?>
          <div class="d-flex gap-2 align-items-center">
            <?php if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
              <a href="admin.php" class="btn btn-outline-warning">
                Painel Admin
              </a>
            <?php endif; ?>
            <a href="perfil.php" class="btn btn-outline-light"><i class="bi bi-person-circle"></i> Meu Perfil</a>
            <a href="logout.php" class="btn btn-outline-danger">Sair</a>
          </div>
        <?php else: ?>
          <div class="d-flex gap-2">
            <a href="login.php" class="btn btn-outline-primary">Entrar</a>
            <a href="cadastro.php" class="btn btn-primary">Criar perfil</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <script>
    const canvas = document.getElementById('bgCanvas');
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    const particles = [];
    for (let i = 0; i < 250; i++) {
      particles.push({ x: Math.random() * canvas.width, y: Math.random() * canvas.height, r: Math.random() * 4 + 1, dx: (Math.random() - 0.5) * 0.3, dy: (Math.random() - 0.5) * 0.3 });
    }
    <?php if (!isset($_SESSION['id_usuario'])): ?>
      const mouse = { x: null, y: null, radius: 100 };
      window.addEventListener('mousemove', e => { mouse.x = e.x; mouse.y = e.y; });
      window.addEventListener('mouseout', () => { mouse.x = null; mouse.y = null; });
    <?php else: ?>
      const mouse = null;
    <?php endif; ?>

    function animate() {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      particles.forEach(p => {
        p.x += p.dx; p.y += p.dy;
        if (mouse) {
          const dx = p.x - mouse.x, dy = p.y - mouse.y;
          const dist = Math.sqrt(dx * dx + dy * dy);
          if (dist < mouse.radius) {
            const angle = Math.atan2(dy, dx);
            const force = (mouse.radius - dist) / mouse.radius;
            p.dx += Math.cos(angle) * force * 0.5;
            p.dy += Math.sin(angle) * force * 0.5;
          }
        }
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
    window.addEventListener('resize', () => { canvas.width = window.innerWidth; canvas.height = window.innerHeight; });
  </script>

  <?php if ($pagina_atual === 'index.php'): ?>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        const titulo = document.getElementById('fakebook-title');
        if (!titulo) return;
        const palavra = "Fakebook";
        const tempoDigitar = 300, tempoPausar = 1000;
        let index = 0, adicionando = true;
        function animarTexto() {
          if (adicionando) {
            titulo.textContent = palavra.slice(0, index + 1);
            index++;
            if (index === palavra.length) { adicionando = false; setTimeout(animarTexto, tempoPausar); }
            else setTimeout(animarTexto, tempoDigitar);
          } else {
            titulo.textContent = palavra.slice(0, index - 1);
            index--;
            if (index === 0) { adicionando = true; setTimeout(animarTexto, tempoDigitar); }
            else setTimeout(animarTexto, tempoDigitar / 2);
          }
        }
        animarTexto();
      });
    </script>
  <?php endif; ?>