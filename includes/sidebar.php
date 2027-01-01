<?php
$baseUrl       = $baseUrl ?? '';
$paginaActiva  = $paginaActiva ?? '';
$nombreUsuario = $_SESSION['nombre'] ?? 'Usuario';
$rolUsuario    = $_SESSION['rol'] ?? 'operador';
?>
<aside class="sidebar">
    <div class="sidebar-top">
        <h2 class="brand-text">Granja 3 Islas</h2>
        <button type="button" id="btnToggleSidebar" class="btn-toggle-sidebar" title="Contraer / expandir menú" aria-label="Contraer o expandir menú">
            <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" fill="none" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
    </div>
    <p class="user-info">
        <?= htmlspecialchars($nombreUsuario) ?><br>
        <small><?= htmlspecialchars($rolUsuario) ?></small>
    </p>
    <nav>
        <a href="<?= $baseUrl ?>dashboard.php" class="<?= $paginaActiva === 'inicio' ? 'activo' : '' ?>" title="Inicio">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/></svg></span>
            <span class="nav-text">Inicio</span>
        </a>
        <a href="<?= $baseUrl ?>modulos/preparacion/" class="<?= $paginaActiva === 'preparacion' ? 'activo' : '' ?>" title="Preparación y Desinfección">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M12 2l7 4v6c0 5-3.5 8.5-7 10-3.5-1.5-7-5-7-10V6l7-4z"/><path d="M9 12l2 2 4-4"/></svg></span>
            <span class="nav-text">Preparación y Desinfección</span>
        </a>
        <a href="<?= $baseUrl ?>modulos/recepcion/" class="<?= $paginaActiva === 'recepcion' ? 'activo' : '' ?>" title="Recepción y Lotes">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v9"/></svg></span>
            <span class="nav-text">Recepción y Lotes</span>
        </a>
        <a href="<?= $baseUrl ?>modulos/ambiente/" class="<?= $paginaActiva === 'ambiente' ? 'activo' : '' ?>" title="Monitoreo Ambiental">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M14 14.76V5a2 2 0 0 0-4 0v9.76a4 4 0 1 0 4 0z"/></svg></span>
            <span class="nav-text">Monitoreo Ambiental</span>
        </a>
        <a href="<?= $baseUrl ?>modulos/nutricion/" class="<?= $paginaActiva === 'nutricion' ? 'activo' : '' ?>" title="Nutrición (ABA)">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M6 2h12l2 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8l2-6z"/><path d="M4 8h16"/><path d="M9 14h6"/></svg></span>
            <span class="nav-text">Nutrición (ABA)</span>
        </a>
        <a href="<?= $baseUrl ?>modulos/salud/" class="<?= $paginaActiva === 'salud' ? 'activo' : '' ?>" title="Salud y Vacunación">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M12 6v12"/><path d="M6 12h12"/><rect x="3" y="3" width="18" height="18" rx="4"/></svg></span>
            <span class="nav-text">Salud y Vacunación</span>
        </a>
        <a href="<?= $baseUrl ?>modulos/reportes/" class="<?= $paginaActiva === 'reportes' ? 'activo' : '' ?>" title="KPIs e Informe">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></span>
            <span class="nav-text">KPIs e Informe</span>
        </a>
        <a href="<?= $baseUrl ?>logout.php" class="salir" title="Cerrar sesión">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></span>
            <span class="nav-text">Cerrar sesión</span>
        </a>
    </nav>
</aside>