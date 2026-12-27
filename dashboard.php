<?php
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
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>
    <div class="layout">
        <aside class="sidebar">
            <h2>Granja 3 Islas</h2>
            <p class="user-info">
                <?= htmlspecialchars($_SESSION['nombre']) ?><br>
                <small><?= htmlspecialchars($_SESSION['rol']) ?></small>
            </p>
            <nav>
                <a href="dashboard.php" class="activo">Inicio</a>
                <a href="modulos/preparacion/">Preparación y Desinfección</a>
                <a href="modulos/recepcion/">Recepción y Lotes</a>
                <a href="modulos/ambiente/">Monitoreo Ambiental</a>
                <a href="modulos/nutricion/">Nutrición (ABA)</a>
                <a href="modulos/salud/">Salud y Vacunación</a>
                <a href="modulos/reportes/">KPIs e Informe</a>
                <a href="logout.php" class="salir">Cerrar sesión</a>
            </nav>
        </aside>

        <main class="contenido">
            <h1>Panel de Control</h1>
            <p>Selecciona un módulo en el menú lateral para comenzar.</p>
        </main>
    </div>
</body>
</html>