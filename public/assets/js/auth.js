
document.addEventListener('DOMContentLoaded', () => {
  const forms = [...document.querySelectorAll('.auth-form')];
  const notice = document.getElementById('formNotice');
  const title = document.getElementById('formTitle');
  const subtitle = document.getElementById('formSubtitle');

  const copy = {
    login: [
      'Bem-vindo de volta!',
      'Entre na sua conta para continuar gerenciando sua propriedade.'
    ],
    register: [
      'Crie sua conta!',
      'Cadastre seus dados para começar a organizar sua propriedade rural.'
    ],
    forgot: [
      'Recupere seu acesso',
      'Informe seu login ou e-mail para solicitar a recuperação da senha.'
    ]
  };

  function showNotice(message, success = false) {
    notice.textContent = message;
    notice.hidden = false;
    notice.classList.toggle('success', success);
  }

  function showView(view) {
    forms.forEach(form => {
      form.classList.toggle('active', form.id === `${view}Form`);
    });

    document.querySelectorAll('.auth-tab').forEach(tab => {
      const active = tab.dataset.view === view;
      tab.classList.toggle('active', active);
      tab.setAttribute('aria-selected', String(active));
    });

    title.textContent = copy[view][0];
    subtitle.textContent = copy[view][1];

    notice.hidden = true;
    notice.classList.remove('success');
    notice.textContent = '';
  }

  document.querySelectorAll('[data-view]').forEach(button => {
    button.addEventListener('click', () => {
      showView(button.dataset.view);
    });
  });

  document.querySelectorAll('[data-toggle-password]').forEach(button => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.togglePassword);
      const reveal = input.type === 'password';

      input.type = reveal ? 'text' : 'password';
      button.textContent = reveal ? 'Ocultar' : 'Mostrar';
    });
  });

  // Cadastro
  const registerForm = document.getElementById('registerForm');

  registerForm.addEventListener('submit', async event => {
    event.preventDefault();

    if (!registerForm.reportValidity()) return;

    const submitButton = registerForm.querySelector('button[type="submit"]');

    const dados = {
      nome: registerForm.elements.name.value.trim(),
      login: registerForm.elements.login.value.trim(),
      email: registerForm.elements.email.value.trim(),
      senha: registerForm.elements.password.value
    };

    submitButton.disabled = true;
    submitButton.textContent = 'Criando conta...';
    notice.hidden = true;

    try {
      const response = await fetch('/public/api/cadastrar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(dados)
      });

      const resultado = await response.json();

      if (!response.ok || !resultado.sucesso) {
        showNotice(resultado.mensagem || 'Não foi possível realizar o cadastro.');
        return;
      }

      registerForm.reset();

      showNotice(
        'Conta criada com sucesso! Seu usuário já foi registrado. A propriedade será configurada na próxima etapa.',
        true
      );
    } catch (error) {
      showNotice('Não foi possível comunicar com o servidor. Tente novamente.');
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = 'Criar minha conta';
    }
  });

  // Login real
  const loginForm = document.getElementById('loginForm');

  loginForm.addEventListener('submit', async event => {
    event.preventDefault();

    if (!loginForm.reportValidity()) return;

    const submitButton = loginForm.querySelector('button[type="submit"]');

    const dados = {
      login: loginForm.elements.login.value.trim(),
      senha: loginForm.elements.password.value
    };

    submitButton.disabled = true;
    submitButton.textContent = 'Entrando...';
    notice.hidden = true;

    try {
      const response = await fetch('/public/api/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(dados)
      });

      const resultado = await response.json();

      if (!response.ok || !resultado.sucesso) {
        showNotice(resultado.mensagem || 'Não foi possível entrar.');
        return;
      }

      showNotice('Login realizado! Redirecionando...', true);

      window.location.href = resultado.redirecionar || '/painel.php';

    } catch (error) {
      showNotice('Não foi possível comunicar com o servidor. Tente novamente.');
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = 'Entrar';
    }
  });

  // Recuperação de senha ainda não configurada
  const forgotForm = document.getElementById('forgotForm');

  forgotForm.addEventListener('submit', event => {
    event.preventDefault();

    if (!forgotForm.reportValidity()) return;

    showNotice('A recuperação por e-mail ainda não está configurada.');
  });
});
