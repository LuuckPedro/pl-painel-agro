<?php
require_once '/etc/pl-painel/auth_guard.php';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PL Painel</title>

    <link rel="stylesheet" href="public/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="public/assets/css/all.css">
    <link rel="stylesheet" href="public/assets/css/style.css">
</head>

<body>

    <div class="container-fluid">

        <!-- BARRA LATERAL -->
        <header class="sidebar">

            <div class="logo">
                <img src="public/assets/imagens/logo.png" alt="Logo PL Painel">

                <div class="logo-text">
                    <h2>PL<span>-Painel</span></h2>
                    <small>GESTÃO RURAL</small>
                </div>
            </div>

            <div class="sidebar-control">
                <button type="button" id="toggleSidebar" title="Minimizar menu">
                    <i class="fa-solid fa-angles-left"></i>
                </button>
            </div>

            <nav class="menu">
                <ul>
                    <li class="active">
                        <a href="#" data-pagina="Inicio">
                            <i class="fa-solid fa-house"></i>
                            <span>Início</span>
                        </a>
                    </li>

                    <li>
                        <a href="#" data-pagina="plantio">
                            <i class="fa-solid fa-seedling"></i>
                            <span>Meu plantio</span>
                        </a>
                    </li>

                    <li>
                        <a href="#" data-pagina="estoque"> 
                            <i class="fa-solid fa-boxes-stacked"></i>
                            <span>Meu estoque</span>
                        </a>
                    </li>

                    <li>
                        <a href="#" data-pagina="resultados">
                            <i class="fa-solid fa-chart-line"></i>
                            <span>Meus resultados</span>
                        </a>
                    </li>

                    <li>
                        <a href="#" data-pagina="precos">
                            <i class="fa-solid fa-cart-shopping"></i>
                            <span>Preços de mercado</span>
                        </a>
                    </li>

                    <li>
                        <a href="#" data-pagina="configurações">
                            <i class="fa-solid fa-gear"></i>
                            <span>Configurações</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar-footer">
                <a href="index.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Sair</span>
                </a>
            </div>

        </header>

        <!-- ÁREA PRINCIPAL -->
        <div class="main-content">

            <main>
                <section id="inicio" class="pagina">
                    <h1> Bem-vindo ao PL Painel Agro!</h1>
                    <p> Está e a pagina inicial.</p>
                </section>

                <div class="nav-top">
                    <div class="bars"></div>

                    <div class="user-notification">

                        <button class="theme-toggle" id="themeToggle" type="button" title="Ativar o modo escuro">
                            <i class="fa-solid fa-moon"></i>
                        </button>

                        <button class="users" type="button">
                            <p>#</p>
                            <i class="fa-solid fa-user"></i>
                        </button>

                        <button class="notification" type="button">
                            <i class="fa-solid fa-bell"></i>
                            <span>1</span>
                        </button>

                    </div>
                </div>

                <section class="mercado-preco">
                    <div class="mercado">
                        <h3>
                            <i class="fa-solid fa-chart-line"></i>
                            Cotação atual do mercado
                        </h3>
                    </div>
                </section>

                <section class="dashboard">

                    <div class="card">
                        <i class="fa-solid fa-wallet"></i>
                        <h3>R$ 0,00</h3>
                        <p>Receitas do mês</p>
                    </div>

                    <div class="card">
                        <i class="fa-solid fa-receipt"></i>
                        <h3>R$ 0,00</h3>
                        <p>Despesas do mês</p>
                    </div>

                    <div class="card">
                        <i class="fa-solid fa-chart-line"></i>
                        <h3>R$ 0,00</h3>
                        <p>Resultado do mês</p>
                    </div>

                    <div class="card">
                        <i class="fa-solid fa-seedling"></i>
                        <h3>00</h3>
                        <p>Plantios ativos</p>
                    </div>

                </section>

                <section class="dashboard-details">

                    <div class="panel">
                        <h3>
                            <i class="fa-solid fa-calendar-check"></i>
                            Próximas colheitas
                        </h3>

                        <div class="panel-content">
                            <p>Nenhuma colheita cadastrada.</p>
                        </div>
                    </div>

                    <div class="panel">
                        <h3>
                            <i class="fa-solid fa-bell"></i>
                            Alertas e lembretes
                        </h3>

                        <div class="panel-content">
                            <p>Nenhum alerta no momento.</p>
                        </div>
                    </div>

                </section>

                <section class="meteorologica">
                    <div class="previsao">
                        <h3>
                            <i class="fa-solid fa-cloud-sun"></i>
                            Previsão Meteorológica
                        </h3>
                    </div>
                </section>

                <section id="plantio" class="pagina" hidden>
                    <h1>Meu plantio</h1>
                    <p>Aqui vamos acompanhar sduas plantações</p>
                </section>

            </main>

            <!-- RODAPÉ SOMENTE DA ÁREA PRINCIPAL -->
            <?php include __DIR__ . '/public/includes/footer.php'; ?>

        </div>

    </div>

    <script src="public/assets/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const toggleButton = document.getElementById('toggleSidebar');
            const sidebar = document.querySelector('.sidebar');

            if (toggleButton && sidebar) {
                const icon = toggleButton.querySelector('i');

                toggleButton.addEventListener('click', function() {
                    sidebar.classList.toggle('collapsed');

                    const minimized = sidebar.classList.contains('collapsed');

                    toggleButton.title = minimized ?
                        'Abrir menu' :
                        'Minimizar menu';

                    icon.className = minimized ?
                        'fa-solid fa-angles-right' :
                        'fa-solid fa-angles-left';
                });
            }

            const themeToggle = document.getElementById('themeToggle');

            if (themeToggle) {
                themeToggle.addEventListener('click', function() {
                    document.body.classList.toggle('dark-mode');
                });
            }

        });

        const linkPlantio = document.querySelector('[data-pagina="plantio"]');
        linkPlantio.addEventListener('click', function(event){
            event.preventDefault();
            console.log('Abrir Meu Plantio!');
        });
        console.log(linkPlantio.dataset.pagina);
    </script>

</body>

</html>