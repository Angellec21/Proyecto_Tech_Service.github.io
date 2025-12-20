<?php
    if (session_status() === PHP_SESSION_NONE) session_start();
    $url_base = "http://localhost/proyecto_final/";
    $theme = $_SESSION['theme'] ?? 'dark';
?>
<!doctype html>
<html lang="es">
<head>
    <title>Tech Service</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no"/>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN"
        crossorigin="anonymous"
    />
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
    />
    <link rel="stylesheet" href="<?php echo $url_base; ?>assets/styles.css">
    <?php if ($theme === 'light'): ?>
    <link rel="stylesheet" href="<?php echo $url_base; ?>assets/theme-light.css">
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="d-flex flex-column min-vh-100 <?php echo $theme === 'light' ? 'light-theme' : ''; ?>">
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark" style="background:#0f1625;border-bottom:1px solid rgba(255,255,255,0.08);">
            <div class="container">
                <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?php echo $url_base; ?>">
                    <span class="brand-badge">TS</span>
                    <span>Tech Service</span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                        aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto align-items-lg-center">
                        <li class="nav-item"><a class="nav-link" href="<?php echo $url_base; ?>">Panel</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $url_base; ?>orders.php">Ordenes</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $url_base; ?>customers.php">Clientes</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $url_base; ?>catalog.php">Servicios</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $url_base; ?>products.php">Productos</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $url_base; ?>stock.php">Stock</a></li>
                        <?php $cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo $url_base; ?>cart.php">Carrito (<?php echo $cartCount; ?>)</a></li>
                        <?php if (!empty($_SESSION['usuario'])): ?>
                            <li class="nav-item dropdown ms-2">
                                <a class="btn btn-outline-light btn-sm d-flex align-items-center gap-2" href="#" id="userMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius:999px;">
                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width:36px;height:36px;font-weight:600;">
                                        <?php echo strtoupper(substr(htmlspecialchars($_SESSION['usuario']),0,1)); ?>
                                    </div>
                                    <span class="d-none d-md-inline fw-semibold"><?php echo htmlspecialchars($_SESSION['usuario']); ?></span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                    <li><a class="dropdown-item" href="<?php echo $url_base;?>perfil.php">Perfil</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="<?php echo $url_base;?>cerrar.php"><i class="bi bi-box-arrow-right me-1"></i> Salir</a></li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item ms-lg-3">
                                <a class="btn btn-primary btn-sm" href="<?php echo $url_base;?>login.php">
                                    <i class="bi bi-box-arrow-in-right me-1"></i><span class="d-none d-md-inline">Ingresar</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="container py-4 flex-grow-1">
