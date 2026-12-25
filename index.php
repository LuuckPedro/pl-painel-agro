<?php
require_once '/etc/pl-painel/sessao.php';

if (!empty($_SESSION['usuario_id'])) {
  header('Location: /painel.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#064b25">
  <title>Acessar | PL Painel Agro</title>
  <link rel="icon" href="public/assets/imagens/favicon.jpg" type="image/jpeg">
  <link rel="stylesheet" href="public/assets/css/auth.css">
</head>

<body>
  <main class="auth-shell">
    <section class="brand-panel" aria-label="PL Painel Agro">
      <img class="brand-logo" src="public/assets/imagens/logo.png" alt="Logo PL Painel Agro">
      <p class="brand-eyebrow">GESTÃO RURAL MAIS SIMPLES</p>
      <h1>Sua propriedade,<br>na palma da mão.</h1>
      <p class="brand-description">Organize seus plantios, acompanhe seu estoque e entenda os resultados da sua produção em um só lugar.</p>
    </section>

    <section class="form-panel">
      <div class="form-wrap">
        <div class="form-heading">
          <h2 id="formTitle">Bem-vindo de volta!</h2>
          <p id="formSubtitle">Entre na sua conta para continuar gerenciando sua propriedade.</p>
        </div>

        <div class="auth-tabs" role="tablist" aria-label="Acesso">
          <button type="button" class="auth-tab active" data-view="login" role="tab" aria-selected="true">Entrar</button>
          <button type="button" class="auth-tab" data-view="register" role="tab" aria-selected="false">Registrar-se</button>
        </div>

        <form class="auth-form active" id="loginForm" novalidate>
          <label for="login">Login ou e-mail</label>
          <input id="login" name="login" type="text" placeholder="Ex.: joão.silva" autocomplete="username" required maxlength="150">
          <label for="password">Senha</label>
          <div class="password-field">
            <input id="password" name="password" type="password" placeholder="Digite sua senha" autocomplete="current-password" required>
            <button class="show-password" type="button" data-toggle-password="password">Mostrar</button>
          </div>
          <div class="form-options">
            <label class="remember"><input type="checkbox" name="remember"> <span>Manter conectado</span></label>
            <button type="button" class="text-button" data-view="forgot">Esqueci minha senha</button>
          </div>
          <button class="primary-button" type="submit">Entrar na minha conta</button>
        </form>

        <form class="auth-form" id="registerForm" novalidate>
          <label for="fullName">Nome completo</label>
          <input id="fullName" name="name" type="text" placeholder="Seu nome completo" autocomplete="name" required maxlength="150">
          <label for="newLogin">Nome de usuário</label>
          <input id="newLogin" name="login" type="text" placeholder="Ex.: maria.silva" autocomplete="username" required maxlength="50" pattern="[a-zA-Z0-9._-]{3,50}">
          <small class="field-help">Use letras minúsculas, números, ponto ou underline.</small>
          <label for="registerEmail">E-mail</label>
          <input id="registerEmail" name="email" type="email" placeholder="voce@exemplo.com" autocomplete="email" required maxlength="150">
          <label for="registerPassword">Crie uma senha</label>
          <div class="password-field">
            <input id="registerPassword" name="password" type="password" placeholder="Mínimo de 8 caracteres" autocomplete="new-password" required minlength="8">
            <button class="show-password" type="button" data-toggle-password="registerPassword">Mostrar</button>
          </div>
          <button class="primary-button" type="submit">Criar minha conta</button>
        </form>

        <form class="auth-form" id="forgotForm" novalidate>
          <label for="recoveryEmail">Login ou e-mail cadastrado</label>
          <input id="recoveryEmail" name="email" type="text" placeholder="Informe seu login ou e-mail" autocomplete="username" required>
          <button class="primary-button" type="submit">Enviar link de recuperação</button>
          <p class="back-login"><button type="button" class="text-button" data-view="login">Voltar ao login</button></p>
        </form>
        <div id="formNotice" class="notice" role="status" aria-live="polite" hidden></div>
        <p class="security-note"><span aria-hidden="true">🔒</span> Seus dados devem ser protegidos. Nunca compartilhe sua senha.</p>
      </div>
    </section>
  </main>
  <script src="public/assets/js/auth.js"></script>

  <?php include __DIR__ . '/public/includes/footer.php'; ?>
</body>

</html>