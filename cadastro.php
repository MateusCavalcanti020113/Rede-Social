<?php
session_start();
require 'conexao.php';

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $nome = trim($_POST['nome']);
  $email = trim($_POST['email']);
  $senha = trim($_POST['senha']);
  $confirmar = trim($_POST['confirmar']);

  if ($nome === "" || $email === "" || $senha === "" || $confirmar === "") {
    $mensagem = "<div class='alert alert-danger'>Preencha todos os campos.</div>";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $mensagem = "<div class='alert alert-danger'>E-mail inválido.</div>";
  } elseif ($senha !== $confirmar) {
    $mensagem = "<div class='alert alert-danger'>As senhas não conferem.</div>";
  } else {

    $stmt = $conexao->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
      $mensagem = "<div class='alert alert-warning'>E-mail já cadastrado.</div>";
    } else {
      $hash = password_hash($senha, PASSWORD_DEFAULT);

      $stmt = $conexao->prepare("INSERT INTO usuarios (nome_usuario, email, senha) VALUES (?, ?, ?)");
      $stmt->bind_param("sss", $nome, $email, $hash);

      if ($stmt->execute()) {
        $mensagem = "<div class='alert alert-success'>Usuário cadastrado com sucesso! <a href='login.php'>Fazer login</a></div>";
      } else {
        $mensagem = "<div class='alert alert-danger'>Erro ao cadastrar: {$stmt->error}</div>";
      }
    }

    $stmt->close();
  }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="UTF-8">
  <title>Criar Conta - Fakebook</title>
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

  <div class="container mt-5" data-aos="flip-right" data-aos-duration="1700">
    <div class="row justify-content-center">
      <div class="col-md-5">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white">
            <h4>Criar sua Conta</h4>
          </div>
          <div class="card-body">
            <?= $mensagem ?>
            <form method="POST" action="">
              <div class="mb-3">
                <label class="form-label" data-aos="zoom-in" data-aos-delay="400"
                  data-aos-duration="600">Usuário</label>
                <input type="text" name="nome" class="form-control" data-aos="zoom-in" data-aos-delay="550"
                  data-aos-duration="600" required>
              </div>
              <div class="mb-3">
                <label class="form-label" data-aos="zoom-in" data-aos-delay="700" data-aos-duration="600">E-mail</label>
                <input type="email" name="email" class="form-control" data-aos="zoom-in" data-aos-delay="850"
                  data-aos-duration="600" required>
              </div>
              <div class="mb-3">
                <label class="form-label" data-aos="zoom-in" data-aos-delay="1000" data-aos-duration="600">Senha</label>
                <input type="password" name="senha" class="form-control" data-aos="zoom-in" data-aos-delay="1150"
                  data-aos-duration="600" required>
              </div>
              <div class="mb-3">
                <label class="form-label" data-aos="zoom-in" data-aos-delay="1300" data-aos-duration="600">Confirmar
                  Senha</label>
                <input type="password" name="confirmar" class="form-control" data-aos="zoom-in" data-aos-delay="1450"
                  data-aos-duration="600" required>
              </div>
              <button type="submit" class="btn btn-success w-100" data-aos="zoom-in" data-aos-delay="1600"
                data-aos-duration="600">Cadastrar</button>
            </form>
            <div class="mt-3 text-center" data-aos="zoom-in" data-aos-delay="1750" data-aos-duration="600">
              <a href="login.php">Já tem uma conta? Faça login</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>



  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>