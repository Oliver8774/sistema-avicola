<?php
date_default_timezone_set('America/Caracas');
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../index.php');
    exit;
}

require_once '../../config/conexion.php';

$nombreUsuario = $_SESSION['nombre'] ?? 'Usuario';
$fechaMin      = date('Y-m-d', strtotime('-7 days'));
$fechaMax      = date('Y-m-d');

function extraerCampo(?string $texto, string $clave): string {
    if (!$texto) {
        return '';
    }
    $patron = '/' . preg_quote($clave, '/') . ':\s*([^|]+)/u';
    if (preg_match($patron, $texto, $m)) {
        return trim($m[1]);
    }
    return '';
}

function extraerNumero(string $valor): string {
    if (preg_match('/\d+(?:\.\d+)?/', $valor, $m)) {
        return $m[0];
    }
    return '';
}

function extraerUnidadDosis(string $dosisTxt, string $producto): string {
    if (preg_match('/\b(ml|L|kg|g)\b/', $dosisTxt, $m)) {
        return $m[1];
    }
    return ($producto === 'Rodenticida anticoagulante') ? 'g' : 'L';
}

// Catálogos técnicos estandarizados para avicultura
$catalogoDetergentes = [
    'Alcalino espumante',
    'Neutro biodegradable',
    'Desengrasante avícola',
    'Soda cáustica diluida',
    'Detergente ácido',
    'Otro (ver observación)',
];

$catalogoVectores = [
    'Amonio cuaternario',
    'Glutaraldehído',
    'Cipermetrina (insecticida)',
    'Hipoclorito de sodio',
    'Yodóforo',
    'Formalina / Formol',
    'Rodenticida anticoagulante',
    'Otro (ver observación)',
];

$galpones = $pdo->query('SELECT * FROM id_shed ORDER BY codigo_galpon ASC')->fetchAll();

// Calcular siguiente número correlativo sugerido
$siguienteCodigo = 1;
foreach ($galpones as $g) {
    if ((int)$g['codigo_galpon'] >= $siguienteCodigo) {
        $siguienteCodigo = (int)$g['codigo_galpon'] + 1;
    }
}

$totalGalpones = count($galpones);
$listosCount   = 0;
foreach ($galpones as $g) {
    if ((int)$g['estado_salud'] === 1) {
        $listosCount++;
    }
}
$bloqueadosCount = $totalGalpones - $listosCount;

$stmtTareas = $pdo->query(
    "SELECT * FROM id_program
     WHERE id_galpon IS NOT NULL
       AND tipo_actividad IN ('flameado', 'limpieza', 'desinfeccion')
     ORDER BY FIELD(tipo_actividad, 'flameado', 'limpieza', 'desinfeccion')"
);

$tareasPorGalpon = [];
foreach ($stmtTareas->fetchAll() as $t) {
    $tareasPorGalpon[$t['id_galpon']][$t['tipo_actividad']] = $t;
}

$flashOk    = $_SESSION['flash_ok']    ?? null;
$flashWarn  = $_SESSION['flash_warn']  ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_warn'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preparación y Desinfección - Granja 3 Islas</title>
    <link rel="stylesheet" href="../../assets/css/estilos.css?v=3">
    <link rel="stylesheet" href="preparacion.css?v=6">
</head>
<body>
    <div class="layout">
        <?php
        $baseUrl      = '../../';
        $paginaActiva = 'preparacion';
        require_once '../../includes/sidebar.php';
        ?>

        <main class="contenido">
            <h1>Preparación y Desinfección de Galpones</h1>
            <p>Administra la bioseguridad de tus galpones (densidad óptima: 45–60 aves/m²) y completa las 3 tareas obligatorias en orden secuencial.</p>

            <?php if ($flashOk): ?>
                <div class="alerta alerta-ok"><?= htmlspecialchars($flashOk) ?></div>
            <?php endif; ?>
            <?php if ($flashWarn): ?>
                <div class="alerta alerta-warn"><?= htmlspecialchars($flashWarn) ?></div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="alerta alerta-error"><?= htmlspecialchars($flashError) ?></div>
            <?php endif; ?>

            <section class="resumen-grid">
                <div class="resumen-box">
                    <span>Total de Galpones</span>
                    <strong><?= $totalGalpones ?></strong>
                </div>
                <div class="resumen-box ok">
                    <span>Listos para Recepción</span>
                    <strong><?= $listosCount ?></strong>
                </div>
                <div class="resumen-box alerta-box">
                    <span>Bloqueados (Pendientes)</span>
                    <strong><?= $bloqueadosCount ?></strong>
                </div>
            </section>

            <!-- Registro de nuevo galpón -->
            <section class="card">
                <h2>Registrar Nuevo Galpón</h2>
                <form action="procesar.php" method="POST" id="formNuevoGalpon" class="form-grid">
                    <input type="hidden" name="accion" value="crear_galpon">
                    <div class="campo">
                        <label for="codigo_galpon">Código del Galpón (opcional)</label>
                        <input type="number" id="codigo_galpon" name="codigo_galpon" min="1" placeholder="Auto (#<?= $siguienteCodigo ?>)">
                    </div>
                    <div class="campo">
                        <label for="capacidad_espacio_aves">Capacidad Máxima (aves)</label>
                        <input type="number" id="capacidad_espacio_aves" name="capacidad_espacio_aves" min="1" placeholder="Ej. 5000" required>
                    </div>
                    <div class="campo">
                        <label for="dimensiones_m2">Dimensiones (m²)</label>
                        <input type="number" id="dimensiones_m2" name="dimensiones_m2" step="0.01" min="1" placeholder="Ej. 100.00" required>
                    </div>
                    <div class="campo">
                        <button type="submit" class="btn">Registrar Galpón</button>
                    </div>
                </form>
                <small id="infoDensidad" class="ayuda-densidad">
                    Rango óptimo: 45–60 aves/m² (mínimo operativo: 10 aves/m²; máximo: 60 aves/m²).
                </small>
            </section>

            <!-- Barra de pestañas tipo Kanban -->
            <section>
                <div class="barra-seccion">
                    <h2 class="titulo-seccion">Tablero de Control Sanitario</h2>
                    <div class="tabs-filtro" role="tablist">
                        <button type="button" class="tab-btn activo" data-filtro="pendiente">Pendientes (<?= $bloqueadosCount ?>)</button>
                        <button type="button" class="tab-btn" data-filtro="listo">Listos (<?= $listosCount ?>)</button>
                        <button type="button" class="tab-btn" data-filtro="todos">Todos / Historial (<?= $totalGalpones ?>)</button>
                    </div>
                </div>

                <?php if (empty($galpones)): ?>
                    <div class="card">No hay galpones registrados aún. Registra el primero arriba para iniciar el protocolo.</div>
                <?php else: ?>
                    <div id="mensajeVacioFiltro" class="card oculto">No hay galpones en esta categoría.</div>

                    <div class="galpon-grid">
                        <?php foreach ($galpones as $g):
                            $idG         = (int)$g['id_galpon'];
                            $listo       = ((int)$g['estado_salud'] === 1);
                            $bloqueoAttr = $listo ? 'disabled' : '';
                            $estadoData  = $listo ? 'listo' : 'pendiente';
                            $tareas      = $tareasPorGalpon[$idG] ?? [];

                            $tFlameado = $tareas['flameado'] ?? null;
                            $tLimpieza = $tareas['limpieza'] ?? null;
                            $tVectores = $tareas['desinfeccion'] ?? null;

                            // Respetar orden secuencial: Paso 2 solo cuenta si Paso 1 está ok; Paso 3 solo si 1 y 2 están ok
                            $fOk = !empty($tFlameado['estado']);
                            $lOk = $fOk && !empty($tLimpieza['estado']);
                            $dOk = $lOk && !empty($tVectores['estado']);
                            $completas = (int)$fOk + (int)$lOk + (int)$dOk;

                            $bloqueoP1 = $listo ? 'disabled' : '';
                            $bloqueoP2 = ($listo || !$fOk) ? 'disabled' : '';
                            $bloqueoP3 = ($listo || !$lOk) ? 'disabled' : '';

                            $claseP2 = (!$listo && !$fOk) ? 'tarea-bloqueada' : '';
                            $claseP3 = (!$listo && !$lOk) ? 'tarea-bloqueada' : '';

                            $respActual  = $tFlameado['responsable'] ?? $nombreUsuario;
                            $fechaActual = $tFlameado['fecha_programada'] ?? $fechaMax;
                            if ($fechaActual > $fechaMax) {
                                $fechaActual = $fechaMax;
                            }

                            $valHora     = extraerCampo($tFlameado['descripcion'] ?? '', 'Hora');
                            $valDeterg   = extraerCampo($tLimpieza['descripcion'] ?? '', 'Detergente');
                            $valTiempo   = extraerNumero(extraerCampo($tLimpieza['descripcion'] ?? '', 'Tiempo'));
                            $valAreaLimp = extraerNumero(extraerCampo($tLimpieza['descripcion'] ?? '', 'Área'));
                            if ($valAreaLimp === '') {
                                $valAreaLimp = (string) $g['dimensiones_m2'];
                            }
                            $valObsLimp  = extraerCampo($tLimpieza['descripcion'] ?? '', 'Obs');

                            $valProducto = extraerCampo($tVectores['descripcion'] ?? '', 'Producto');
                            $dosisRawTxt = extraerCampo($tVectores['descripcion'] ?? '', 'Dosis');
                            $valDosis    = extraerNumero($dosisRawTxt);
                            $unidadDosis = extraerUnidadDosis($dosisRawTxt, $valProducto);
                            $valAreaVect = extraerNumero(extraerCampo($tVectores['descripcion'] ?? '', 'Área'));
                            if ($valAreaVect === '') {
                                $valAreaVect = (string) $g['dimensiones_m2'];
                            }
                            $valObsVect  = extraerCampo($tVectores['descripcion'] ?? '', 'Obs');

                            $densidadRef = ($g['dimensiones_m2'] > 0) ? round($g['capacidad_espacio_aves'] / $g['dimensiones_m2'], 1) : 0;
                        ?>
                        <article class="galpon-card <?= $listo ? 'listo' : '' ?>" data-estado="<?= $estadoData ?>">
                            <div class="galpon-header">
                                <h3>Galpón #<?= htmlspecialchars($g['codigo_galpon']) ?></h3>
                                <span class="badge <?= $listo ? 'badge-listo' : 'badge-bloqueado' ?>">
                                    <?= $listo ? 'Listo para recepción' : 'Bloqueado (Pendiente)' ?>
                                </span>
                            </div>

                            <div class="meta-bar">
                                <div class="meta">
                                    Capacidad: <strong><?= number_format($g['capacidad_espacio_aves']) ?> aves</strong> |
                                    Área: <strong><?= htmlspecialchars($g['dimensiones_m2']) ?> m²</strong>
                                    (<?= $densidadRef ?> aves/m²)
                                </div>
                                <div class="acciones-galpon">
                                    <?php if (!$listo): ?>
                                        <button type="button" class="btn-mini btn-editar"
                                            data-id="<?= $idG ?>"
                                            data-codigo="<?= htmlspecialchars($g['codigo_galpon']) ?>"
                                            data-capacidad="<?= htmlspecialchars($g['capacidad_espacio_aves']) ?>"
                                            data-dimensiones="<?= htmlspecialchars($g['dimensiones_m2']) ?>">
                                            Editar
                                        </button>
                                    <?php endif; ?>
                                    <form action="procesar.php" method="POST" class="form-inline" onsubmit="return confirm('¿Eliminar el Galpón #<?= htmlspecialchars($g['codigo_galpon']) ?> y todo su protocolo de preparación?');">
                                        <input type="hidden" name="accion" value="eliminar_galpon">
                                        <input type="hidden" name="id_galpon" value="<?= $idG ?>">
                                        <button type="submit" class="btn-mini btn-eliminar">Eliminar</button>
                                    </form>
                                </div>
                            </div>

                            <?php if ($densidadRef < 45 && $densidadRef > 0):
                                $areaSug = max(0.2, round($g['capacidad_espacio_aves'] / 50, 1));
                            ?>
                                <div class="nota-encortinado">
                                    Densidad baja (<?= $densidadRef ?> aves/m²): se recomienda encortinar ~<?= $areaSug ?> m² en recepción.
                                </div>
                            <?php endif; ?>

                            <div class="progreso">
                                Progreso sanitario: <span class="contador-tareas"><?= $completas ?></span>/3 tareas completadas
                            </div>

                            <form action="procesar.php" method="POST" class="form-checklist">
                                <input type="hidden" name="accion" value="actualizar_checklist">
                                <input type="hidden" name="id_galpon" value="<?= $idG ?>">

                                <!-- Tarea 1: Flameado -->
                                <div class="tarea-bloque" data-paso="1">
                                    <label class="tarea-check">
                                        <input type="checkbox" name="tareas[]" value="flameado" <?= $fOk ? 'checked' : '' ?> <?= $bloqueoP1 ?>>
                                        1. Flameado de cama
                                    </label>
                                    <div class="subcampos">
                                        <div class="subcampo">
                                            <label>Fecha</label>
                                            <input type="date" name="fecha_flameado" value="<?= htmlspecialchars($fechaActual) ?>" min="<?= $fechaMin ?>" max="<?= $fechaMax ?>" title="Fecha de flameado (últimos 7 días)" <?= $bloqueoP1 ?>>
                                        </div>
                                        <div class="subcampo">
                                            <label>Hora</label>
                                            <input type="time" name="hora_flameado" value="<?= htmlspecialchars($valHora) ?>" title="Hora de flameado" <?= $bloqueoP1 ?>>
                                        </div>
                                    </div>
                                    <?php if ($fOk && !empty($tFlameado['descripcion'])): ?>
                                        <small class="detalle-guardado">Guardado: <?= htmlspecialchars($tFlameado['descripcion']) ?></small>
                                    <?php endif; ?>
                                </div>

                                <!-- Tarea 2: Limpieza -->
                                <div class="tarea-bloque <?= $claseP2 ?>" data-paso="2">
                                    <div class="tarea-header-row">
                                        <label class="tarea-check">
                                            <input type="checkbox" name="tareas[]" value="limpieza" <?= $lOk ? 'checked' : '' ?> <?= $bloqueoP2 ?>>
                                            2. Limpieza exhaustiva
                                        </label>
                                        <span class="aviso-paso-bloqueado <?= ($listo || $fOk) ? 'oculto' : '' ?>">Requiere Paso 1</span>
                                    </div>
                                    <div class="subcampos">
                                        <div class="subcampo">
                                            <label>Detergente</label>
                                            <select name="limpieza_detergente" title="Tipo de detergente" <?= $bloqueoP2 ?>>
                                                <option value="">-- Seleccionar --</option>
                                                <?php foreach ($catalogoDetergentes as $op): ?>
                                                    <option value="<?= htmlspecialchars($op) ?>" <?= $valDeterg === $op ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($op) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="subcampo">
                                            <label>Tiempo de contacto</label>
                                            <div class="input-unidad">
                                                <input type="number" name="limpieza_tiempo" value="<?= htmlspecialchars($valTiempo) ?>" min="10" max="60" step="1" placeholder="15–30" title="Tiempo de acción del detergente (10 a 60 min)" <?= $bloqueoP2 ?>>
                                                <span class="unidad-tag">min</span>
                                            </div>
                                        </div>
                                        <div class="subcampo">
                                            <label>Área tratada</label>
                                            <div class="input-unidad">
                                                <input type="number" name="limpieza_area" value="<?= htmlspecialchars($valAreaLimp) ?>" step="0.01" min="0.1" max="<?= htmlspecialchars($g['dimensiones_m2']) ?>" placeholder="Área" <?= $bloqueoP2 ?>>
                                                <span class="unidad-tag">m²</span>
                                            </div>
                                        </div>
                                    </div>
                                    <small class="ayuda-campo">Rango técnico de contacto: 10 a 60 min (estándar: 15–30 min antes de enjuagar).</small>
                                    <input type="text" class="input-obs" name="limpieza_obs" value="<?= htmlspecialchars($valObsLimp) ?>" placeholder="Marca / observación detallada (opcional)" maxlength="55" <?= $bloqueoP2 ?>>
                                    <?php if ($lOk && !empty($tLimpieza['descripcion'])): ?>
                                        <small class="detalle-guardado">Guardado: <?= htmlspecialchars($tLimpieza['descripcion']) ?></small>
                                    <?php endif; ?>
                                </div>

                                <!-- Tarea 3: Control de vectores -->
                                <div class="tarea-bloque bloque-vectores <?= $claseP3 ?>" data-paso="3">
                                    <div class="tarea-header-row">
                                        <label class="tarea-check">
                                            <input type="checkbox" name="tareas[]" value="desinfeccion" <?= $dOk ? 'checked' : '' ?> <?= $bloqueoP3 ?>>
                                            3. Control de vectores y desinfección
                                        </label>
                                        <span class="aviso-paso-bloqueado <?= ($listo || $lOk) ? 'oculto' : '' ?>">Requiere Paso 2</span>
                                    </div>
                                    <div class="subcampos">
                                        <div class="subcampo">
                                            <label>Producto químico</label>
                                            <select name="vectores_producto" class="select-vectores-producto" title="Desinfectante / control de vectores" <?= $bloqueoP3 ?>>
                                                <option value="">-- Seleccionar --</option>
                                                <?php foreach ($catalogoVectores as $op): ?>
                                                    <option value="<?= htmlspecialchars($op) ?>" <?= $valProducto === $op ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($op) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="subcampo">
                                            <label>Dosis aplicada</label>
                                            <div class="input-unidad">
                                                <input type="number" name="vectores_dosis" class="input-vectores-dosis" value="<?= htmlspecialchars($valDosis) ?>" step="0.01" min="0.01" placeholder="Dosis" <?= $bloqueoP3 ?>>
                                                <select name="vectores_unidad" class="select-unidad-dosis" data-unidad-inicial="<?= htmlspecialchars($unidadDosis) ?>" title="Cambiar unidad de medida" <?= $bloqueoP3 ?>>
                                                    <?php if ($valProducto === 'Rodenticida anticoagulante'): ?>
                                                        <option value="g" <?= $unidadDosis === 'g' ? 'selected' : '' ?>>g</option>
                                                        <option value="kg" <?= $unidadDosis === 'kg' ? 'selected' : '' ?>>kg</option>
                                                    <?php elseif ($valProducto === 'Otro (ver observación)'): ?>
                                                        <option value="ml" <?= $unidadDosis === 'ml' ? 'selected' : '' ?>>ml</option>
                                                        <option value="L" <?= $unidadDosis === 'L' ? 'selected' : '' ?>>L</option>
                                                        <option value="g" <?= $unidadDosis === 'g' ? 'selected' : '' ?>>g</option>
                                                        <option value="kg" <?= $unidadDosis === 'kg' ? 'selected' : '' ?>>kg</option>
                                                    <?php else: ?>
                                                        <option value="ml" <?= $unidadDosis === 'ml' ? 'selected' : '' ?>>ml</option>
                                                        <option value="L" <?= $unidadDosis === 'L' ? 'selected' : '' ?>>L</option>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="subcampo">
                                            <label>Área tratada</label>
                                            <div class="input-unidad">
                                                <input type="number" name="vectores_area" class="input-vectores-area" value="<?= htmlspecialchars($valAreaVect) ?>" step="0.01" min="0.1" max="<?= htmlspecialchars($g['dimensiones_m2']) ?>" placeholder="Área" <?= $bloqueoP3 ?>>
                                                <span class="unidad-tag">m²</span>
                                            </div>
                                        </div>
                                    </div>
                                    <small class="ayuda-campo ayuda-dosis">Selecciona un producto para ver la dosis recomendada según el área.</small>
                                    <input type="text" class="input-obs" name="vectores_obs" value="<?= htmlspecialchars($valObsVect) ?>" placeholder="Marca / observación detallada (opcional)" maxlength="55" <?= $bloqueoP3 ?>>
                                    <?php if ($dOk && !empty($tVectores['descripcion'])): ?>
                                        <small class="detalle-guardado">Guardado: <?= htmlspecialchars($tVectores['descripcion']) ?></small>
                                    <?php endif; ?>
                                </div>

                                <div class="campo campo-espaciado">
                                    <label for="resp_<?= $idG ?>">Responsable del protocolo</label>
                                    <input type="text" id="resp_<?= $idG ?>" name="responsable" value="<?= htmlspecialchars($respActual) ?>" maxlength="60" required <?= $bloqueoAttr ?>>
                                </div>

                                <div class="acciones-card">
                                    <?php if (!$listo): ?>
                                        <button type="submit" class="btn">Guardar Checklist</button>
                                    <?php else: ?>
                                        <span class="estado-cerrado">Protocolo certificado y bloqueado contra edición.</span>
                                    <?php endif; ?>
                                </div>
                            </form>

                            <?php if ($listo): ?>
                                <form action="procesar.php" method="POST" class="form-reiniciar" onsubmit="return confirm('¿Reiniciar protocolo y volver a bloquear este galpón?');">
                                    <input type="hidden" name="accion" value="reiniciar_galpon">
                                    <input type="hidden" name="id_galpon" value="<?= $idG ?>">
                                    <button type="submit" class="btn btn-sec">Reiniciar Ciclo (Bloquear)</button>
                                </form>
                            <?php endif; ?>
                        </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <!-- Modal para editar galpón -->
    <div id="modalEditar" class="modal-overlay oculto">
        <div class="modal-box">
            <h2>Editar Galpón</h2>
            <form action="procesar.php" method="POST" id="formEditarGalpon">
                <input type="hidden" name="accion" value="editar_galpon">
                <input type="hidden" name="id_galpon" id="edit_id_galpon">
                <div class="campo campo-espaciado">
                    <label for="edit_codigo">Código del Galpón (N°)</label>
                    <input type="number" id="edit_codigo" name="codigo_galpon" min="1" required>
                </div>
                <div class="campo campo-espaciado">
                    <label for="edit_capacidad">Capacidad Máxima (aves)</label>
                    <input type="number" id="edit_capacidad" name="capacidad_espacio_aves" min="1" required>
                </div>
                <div class="campo campo-espaciado">
                    <label for="edit_dimensiones">Dimensiones (m²)</label>
                    <input type="number" id="edit_dimensiones" name="dimensiones_m2" step="0.01" min="1" required>
                </div>
                <small id="infoDensidadEdit" class="ayuda-densidad"></small>
                <div class="modal-acciones">
                    <button type="button" id="btnCerrarModal" class="btn btn-sec">Cancelar</button>
                    <button type="submit" class="btn">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../assets/js/sidebar.js?v=2"></script>
    <script src="preparacion.js?v=4"></script>
</body>
</html>