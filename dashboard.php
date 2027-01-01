<?php
date_default_timezone_set('America/Caracas');
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal - Granja 3 Islas</title>
    <link rel="stylesheet" href="assets/css/estilos.css?v=3">
</head>
<body>
    <div class="layout">
        <?php
        $baseUrl      = '';
        $paginaActiva = 'inicio';
        require_once 'includes/sidebar.php';
        ?>

        <main class="contenido">
            <h1>Panel de Control</h1>
            <p>Selecciona un módulo en el menú lateral para comenzar.</p>
        </main>
    </div>

    <script src="assets/js/sidebar.js?v=2"></script>
</body>
</html>