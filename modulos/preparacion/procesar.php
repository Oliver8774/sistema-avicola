<?php
date_default_timezone_set('America/Caracas');
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../index.php');
    exit;
}

require_once '../../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$accion = $_POST['accion'] ?? '';
$responsableSesion = $_SESSION['nombre'] ?? 'Operador';

// Función para evaluar densidad (rango operativo: 10–60 aves/m²; óptimo: 45–60 aves/m²)
function evaluarDensidadGalpon(int $capacidad, float $dimensiones): array {
    $densidad = $capacidad / $dimensiones;

    if ($densidad > 60) {
        $maxAves = (int) floor($dimensiones * 60);
        return [
            'ok' => false,
            'error' => "Riesgo de hacinamiento (" . number_format($densidad, 1) . " aves/m²). El máximo permitido es 60 aves/m². Para {$dimensiones} m², el límite es {$maxAves} aves."
        ];
    }

    if ($densidad < 10) {
        $minOp = (int) ceil($dimensiones * 10);
        return [
            'ok' => false,
            'error' => "Densidad demasiado baja (" . number_format($densidad, 1) . " aves/m²). El mínimo operativo es 10 aves/m² (al menos {$minOp} aves para {$dimensiones} m²)."
        ];
    }

    if ($densidad < 45) {
        $areaIdeal = max(0.2, round($capacidad / 50, 2));
        $sobrantePct = round((1 - ($areaIdeal / $dimensiones)) * 100, 1);
        return [
            'ok' => true,
            'aviso' => "Densidad baja (" . number_format($densidad, 1) . " aves/m²). Queda ~{$sobrantePct}% de espacio libre: se recomienda encortinar o cercar un área útil de {$areaIdeal} m² para conservar el calor."
        ];
    }

    return ['ok' => true, 'aviso' => null];
}

// Calcular unidad y rango técnico de dosis según producto, área tratada y unidad elegida
function evaluarRangoDosis(string $producto, float $area, string $unidadSolicitada): array {
    if ($producto === 'Rodenticida anticoagulante') {
        $unidad = in_array($unidadSolicitada, ['g', 'kg'], true) ? $unidadSolicitada : 'g';
        $puntos = max(1, (int) ceil($area / 15));
        $minG   = $puntos * 20;
        $maxG   = $puntos * 50;

        if ($unidad === 'kg') {
            return [
                'unidad'   => 'kg',
                'min'      => round($minG / 1000, 3),
                'max'      => round($maxG / 1000, 3),
                'estricto' => true,
            ];
        }

        return [
            'unidad'   => 'g',
            'min'      => (float) $minG,
            'max'      => (float) $maxG,
            'estricto' => true,
        ];
    }

    if ($producto === 'Otro (ver observación)') {
        $unidad = in_array($unidadSolicitada, ['ml', 'L', 'g', 'kg'], true) ? $unidadSolicitada : 'L';
        return [
            'unidad'   => $unidad,
            'min'      => 0.01,
            'max'      => null,
            'estricto' => false,
        ];
    }

    // Desinfectantes / insecticidas líquidos: 0.2 a 0.5 L/m² (200 a 500 ml/m²)
    $unidad = in_array($unidadSolicitada, ['ml', 'L'], true) ? $unidadSolicitada : 'L';
    if ($unidad === 'ml') {
        return [
            'unidad'   => 'ml',
            'min'      => round($area * 200, 1),
            'max'      => round($area * 500, 1),
            'estricto' => true,
        ];
    }

    return [
        'unidad'   => 'L',
        'min'      => round($area * 0.2, 2),
        'max'      => round($area * 0.5, 2),
        'estricto' => true,
    ];
}

try {
    // 1. REGISTRAR NUEVO GALPÓN (con código correlativo automático si se deja vacío)
    if ($accion === 'crear_galpon') {
        $codigoRaw   = trim($_POST['codigo_galpon'] ?? '');
        $capacidad   = filter_input(INPUT_POST, 'capacidad_espacio_aves', FILTER_VALIDATE_INT);
        $dimensiones = filter_input(INPUT_POST, 'dimensiones_m2', FILTER_VALIDATE_FLOAT);

        if ($codigoRaw === '') {
            $codigo = (int) $pdo->query('SELECT COALESCE(MAX(codigo_galpon), 0) + 1 FROM id_shed')->fetchColumn();
        } else {
            $codigo = filter_var($codigoRaw, FILTER_VALIDATE_INT);
        }

        if (!$codigo || $codigo <= 0 || !$capacidad || $capacidad <= 0 || !$dimensiones || $dimensiones <= 0) {
            $_SESSION['flash_error'] = 'Código, capacidad y dimensiones deben ser números mayores a cero.';
            header('Location: index.php');
            exit;
        }

        $eval = evaluarDensidadGalpon($capacidad, $dimensiones);
        if (!$eval['ok']) {
            $_SESSION['flash_error'] = $eval['error'];
            header('Location: index.php');
            exit;
        }

        $check = $pdo->prepare('SELECT id_galpon FROM id_shed WHERE codigo_galpon = ?');
        $check->execute([$codigo]);
        if ($check->fetch()) {
            $_SESSION['flash_error'] = "El Galpón #{$codigo} ya existe en el sistema.";
            header('Location: index.php');
            exit;
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO id_shed (codigo_galpon, capacidad_espacio_aves, dimensiones_m2, estado_salud)
             VALUES (?, ?, ?, 0)'
        );
        $stmt->execute([$codigo, $capacidad, $dimensiones]);
        $idGalpon = (int) $pdo->lastInsertId();

        $tareasBase = [
            ['Flameado de cama', 'flameado', 'Pendiente de registro'],
            ['Limpieza exhaustiva', 'limpieza', 'Pendiente de registro'],
            ['Control de vectores y desinfección', 'desinfeccion', 'Pendiente de registro'],
        ];

        $hoy = date('Y-m-d');
        $stmtTarea = $pdo->prepare(
            'INSERT INTO id_program (id_lote, id_galpon, tarea, tipo_actividad, descripcion, fecha_programada, responsable, estado)
             VALUES (NULL, ?, ?, ?, ?, ?, ?, 0)'
        );

        foreach ($tareasBase as $t) {
            $stmtTarea->execute([$idGalpon, $t[0], $t[1], $t[2], $hoy, $responsableSesion]);
        }

        $pdo->commit();

        if ($eval['aviso']) {
            $_SESSION['flash_warn'] = "Galpón #{$codigo} registrado (BLOQUEADO). " . $eval['aviso'];
        } else {
            $_SESSION['flash_ok'] = "Galpón #{$codigo} registrado en rango óptimo. Permanece BLOQUEADO hasta completar las 3 tareas.";
        }
    }

    // 2. EDITAR GALPÓN EXISTENTE
    elseif ($accion === 'editar_galpon') {
        $idGalpon    = filter_input(INPUT_POST, 'id_galpon', FILTER_VALIDATE_INT);
        $codigo      = filter_input(INPUT_POST, 'codigo_galpon', FILTER_VALIDATE_INT);
        $capacidad   = filter_input(INPUT_POST, 'capacidad_espacio_aves', FILTER_VALIDATE_INT);
        $dimensiones = filter_input(INPUT_POST, 'dimensiones_m2', FILTER_VALIDATE_FLOAT);

        if (!$idGalpon || !$codigo || $codigo <= 0 || !$capacidad || $capacidad <= 0 || !$dimensiones || $dimensiones <= 0) {
            $_SESSION['flash_error'] = 'Datos inválidos para editar el galpón.';
            header('Location: index.php');
            exit;
        }

        $stmtEstado = $pdo->prepare('SELECT estado_salud FROM id_shed WHERE id_galpon = ?');
        $stmtEstado->execute([$idGalpon]);
        if ((int)$stmtEstado->fetchColumn() === 1) {
            $_SESSION['flash_error'] = 'No se puede editar un galpón con protocolo certificado. Reinicia el ciclo primero si necesitas modificarlo.';
            header('Location: index.php');
            exit;
        }

        $eval = evaluarDensidadGalpon($capacidad, $dimensiones);
        if (!$eval['ok']) {
            $_SESSION['flash_error'] = $eval['error'];
            header('Location: index.php');
            exit;
        }

        $check = $pdo->prepare('SELECT id_galpon FROM id_shed WHERE codigo_galpon = ? AND id_galpon != ?');
        $check->execute([$codigo, $idGalpon]);
        if ($check->fetch()) {
            $_SESSION['flash_error'] = "Ya existe otro galpón con el código #{$codigo}.";
            header('Location: index.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE id_shed
             SET codigo_galpon = ?, capacidad_espacio_aves = ?, dimensiones_m2 = ?
             WHERE id_galpon = ?'
        );
        $stmt->execute([$codigo, $capacidad, $dimensiones, $idGalpon]);

        if ($eval['aviso']) {
            $_SESSION['flash_warn'] = "Galpón #{$codigo} actualizado. " . $eval['aviso'];
        } else {
            $_SESSION['flash_ok'] = "Galpón #{$codigo} actualizado correctamente.";
        }
    }

    // 3. ELIMINAR GALPÓN
    elseif ($accion === 'eliminar_galpon') {
        $idGalpon = filter_input(INPUT_POST, 'id_galpon', FILTER_VALIDATE_INT);
        if (!$idGalpon) {
            throw new Exception('Galpón no válido.');
        }

        $stmtCod = $pdo->prepare('SELECT codigo_galpon FROM id_shed WHERE id_galpon = ?');
        $stmtCod->execute([$idGalpon]);
        $codEliminado = $stmtCod->fetchColumn();

        try {
            $stmt = $pdo->prepare('DELETE FROM id_shed WHERE id_galpon = ?');
            $stmt->execute([$idGalpon]);
            $_SESSION['flash_ok'] = "Galpón #{$codEliminado} eliminado correctamente junto con su protocolo de preparación.";
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $_SESSION['flash_error'] = "No se puede eliminar el Galpón #{$codEliminado} porque ya tiene lotes asociados en el historial.";
            } else {
                throw $ex;
            }
        }
    }

    // 4. ACTUALIZAR CHECKLIST Y EVALUAR BLOQUEO / DESBLOQUEO (orden secuencial estricto)
    elseif ($accion === 'actualizar_checklist') {
        $idGalpon    = filter_input(INPUT_POST, 'id_galpon', FILTER_VALIDATE_INT);
        $responsable = trim($_POST['responsable'] ?? $responsableSesion);
        $marcadas    = $_POST['tareas'] ?? [];

        if (!$idGalpon) {
            throw new Exception('Galpón no válido.');
        }
        if ($responsable === '') {
            $responsable = $responsableSesion;
        }

        // Verificar si el galpón existe y si ya está bloqueado contra edición
        $stmtGalpon = $pdo->prepare('SELECT codigo_galpon, dimensiones_m2, estado_salud FROM id_shed WHERE id_galpon = ?');
        $stmtGalpon->execute([$idGalpon]);
        $datosGalpon = $stmtGalpon->fetch();

        if (!$datosGalpon) {
            throw new Exception('Galpón no encontrado.');
        }

        $codigoGalpon = $datosGalpon['codigo_galpon'];

        if ((int)$datosGalpon['estado_salud'] === 1) {
            $_SESSION['flash_error'] = "El Galpón #{$codigoGalpon} ya tiene su protocolo certificado y bloqueado contra edición. Usa \"Reiniciar Ciclo\" si necesitas modificarlo.";
            header('Location: index.php');
            exit;
        }

        $areaMax  = (float) $datosGalpon['dimensiones_m2'];
        $areaLimp = filter_input(INPUT_POST, 'limpieza_area', FILTER_VALIDATE_FLOAT);
        $areaVect = filter_input(INPUT_POST, 'vectores_area', FILTER_VALIDATE_FLOAT);

        if (($areaLimp !== false && $areaLimp !== null && $areaLimp > $areaMax) ||
            ($areaVect !== false && $areaVect !== null && $areaVect > $areaMax)) {
            $_SESSION['flash_error'] = "Galpón #{$codigoGalpon}: el área tratada no puede superar las dimensiones del galpón ({$areaMax} m²).";
            header('Location: index.php');
            exit;
        }

        // --- PASO 1: FLAMEADO ---
        $fechaFlameado = !empty($_POST['fecha_flameado']) ? $_POST['fecha_flameado'] : date('Y-m-d');
        $horaFlameado  = trim($_POST['hora_flameado'] ?? '');
        $fechaMin = date('Y-m-d', strtotime('-7 days'));
        $fechaMax = date('Y-m-d');

        if ($fechaFlameado < $fechaMin || $fechaFlameado > $fechaMax) {
            $_SESSION['flash_error'] = "Galpón #{$codigoGalpon}: fecha de flameado fuera de rango ({$fechaFlameado}). Solo se permiten registros entre {$fechaMin} y {$fechaMax}.";
            header('Location: index.php');
            exit;
        }

        if ($horaFlameado !== '') {
            $tsFlameado = strtotime("{$fechaFlameado} {$horaFlameado}");
            if ($tsFlameado !== false && $tsFlameado > time()) {
                $horaActualFmt = date('h:i A');
                $_SESSION['flash_error'] = "Galpón #{$codigoGalpon}: no puedes registrar un flameado en una hora futura ({$fechaFlameado} {$horaFlameado}). Hora actual: {$horaActualFmt}.";
                header('Location: index.php');
                exit;
            }
        }

        $descFlameado  = $horaFlameado !== '' ? "Fecha: {$fechaFlameado} | Hora: {$horaFlameado}" : "Fecha: {$fechaFlameado}";
        $flameadoLleno = ($horaFlameado !== '');

        // --- PASO 2: LIMPIEZA EXHAUSTIVA (solo válida si Paso 1 está completo) ---
        $limpDeterg    = trim($_POST['limpieza_detergente'] ?? '');
        $limpTiempoRaw = trim($_POST['limpieza_tiempo'] ?? '');
        $limpObs       = trim($_POST['limpieza_obs'] ?? '');
        $limpTiempo    = null;

        if ($flameadoLleno && $limpTiempoRaw !== '') {
            $limpTiempo = filter_var($limpTiempoRaw, FILTER_VALIDATE_INT);
            if ($limpTiempo === false || $limpTiempo < 10 || $limpTiempo > 60) {
                $_SESSION['flash_error'] = "Galpón #{$codigoGalpon}: el tiempo de contacto del detergente debe estar entre 10 y 60 minutos.";
                header('Location: index.php');
                exit;
            }
        }

        $detLimpieza = array_filter([
            $limpDeterg !== '' ? 'Detergente: ' . $limpDeterg : '',
            $limpTiempo !== null ? "Tiempo: {$limpTiempo} min" : '',
            ($areaLimp !== false && $areaLimp !== null && $areaLimp > 0) ? "Área: {$areaLimp} m²" : '',
            $limpObs !== '' ? 'Obs: ' . $limpObs : '',
        ]);
        $descLimpieza  = $flameadoLleno ? implode(' | ', $detLimpieza) : '';
        $limpiezaLlena = ($flameadoLleno && $limpDeterg !== '' && $limpTiempo !== null && $areaLimp !== false && $areaLimp !== null && $areaLimp > 0);

        // --- PASO 3: CONTROL DE VECTORES Y DESINFECCIÓN (solo válido si Pasos 1 y 2 están completos) ---
        $vectProd     = trim($_POST['vectores_producto'] ?? '');
        $vectDosisRaw = trim($_POST['vectores_dosis'] ?? '');
        $vectUnidadIn = trim($_POST['vectores_unidad'] ?? '');
        $vectObs      = trim($_POST['vectores_obs'] ?? '');
        $vectDosis    = null;
        $unidadDosis  = ($vectProd === 'Rodenticida anticoagulante') ? 'g' : 'L';

        if ($limpiezaLlena && $vectDosisRaw !== '') {
            $vectDosis = filter_var($vectDosisRaw, FILTER_VALIDATE_FLOAT);
            if ($vectDosis === false || $vectDosis <= 0) {
                $_SESSION['flash_error'] = "Galpón #{$codigoGalpon}: la dosis aplicada debe ser un número mayor a cero.";
                header('Location: index.php');
                exit;
            }

            if ($vectProd !== '' && $areaVect !== false && $areaVect !== null && $areaVect > 0) {
                $rango = evaluarRangoDosis($vectProd, (float)$areaVect, $vectUnidadIn);
                $unidadDosis = $rango['unidad'];

                $tol = 0.001;
                if ($rango['estricto'] && ($vectDosis < ($rango['min'] - $tol) || $vectDosis > ($rango['max'] + $tol))) {
                    $_SESSION['flash_error'] = "Galpón #{$codigoGalpon}: dosis fuera de norma ({$vectDosis} {$unidadDosis}) para {$vectProd} en {$areaVect} m². Rango permitido: {$rango['min']}–{$rango['max']} {$unidadDosis}.";
                    header('Location: index.php');
                    exit;
                }
            }
        }

        $detVectores = array_filter([
            $vectProd !== ''  ? 'Producto: ' . $vectProd : '',
            $vectDosis !== null ? "Dosis: {$vectDosis} {$unidadDosis}" : '',
            ($areaVect !== false && $areaVect !== null && $areaVect > 0) ? "Área: {$areaVect} m²" : '',
            $vectObs !== '' ? 'Obs: ' . $vectObs : '',
        ]);
        $descVectores  = $limpiezaLlena ? implode(' | ', $detVectores) : '';
        $vectoresLleno = ($limpiezaLlena && $vectProd !== '' && $vectDosis !== null && $areaVect !== false && $areaVect !== null && $areaVect > 0);

        $hoy = date('Y-m-d');
        $detalles = [
            'flameado'     => ['titulo' => 'Flameado de cama',                   'desc' => mb_substr($descFlameado, 0, 150), 'fecha' => $fechaFlameado, 'lleno' => $flameadoLleno],
            'limpieza'     => ['titulo' => 'Limpieza exhaustiva',                'desc' => mb_substr($descLimpieza, 0, 150), 'fecha' => $hoy,           'lleno' => $limpiezaLlena],
            'desinfeccion' => ['titulo' => 'Control de vectores y desinfección', 'desc' => mb_substr($descVectores, 0, 150), 'fecha' => $hoy,           'lleno' => $vectoresLleno],
        ];

        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare('SELECT id_programa FROM id_program WHERE id_galpon = ? AND tipo_actividad = ? LIMIT 1');
        $stmtUpd   = $pdo->prepare(
            'UPDATE id_program
             SET estado = ?, responsable = ?, fecha_programada = ?,
                 descripcion = COALESCE(NULLIF(?, ""), descripcion)
             WHERE id_programa = ?'
        );
        $stmtIns   = $pdo->prepare(
            'INSERT INTO id_program (id_lote, id_galpon, tarea, tipo_actividad, descripcion, fecha_programada, responsable, estado)
             VALUES (NULL, ?, ?, ?, ?, ?, ?, ?)'
        );

        $conteoCompletas = 0;
        $tareasIncompletasMarcadas = [];

        foreach ($detalles as $tipo => $info) {
            if (in_array($tipo, $marcadas, true) && !$info['lleno']) {
                $tareasIncompletasMarcadas[] = $info['titulo'];
            }

            // Solo se considera completada si cumple el orden secuencial y tiene todos sus datos obligatorios
            $estadoTarea = $info['lleno'] ? 1 : 0;
            if ($estadoTarea === 1) {
                $conteoCompletas++;
            }

            $stmtCheck->execute([$idGalpon, $tipo]);
            $existe = $stmtCheck->fetch();

            if ($existe) {
                $stmtUpd->execute([$estadoTarea, $responsable, $info['fecha'], $info['desc'], $existe['id_programa']]);
            } else {
                $descFinal = $info['desc'] !== '' ? $info['desc'] : 'Registrado';
                $stmtIns->execute([$idGalpon, $info['titulo'], $tipo, $descFinal, $info['fecha'], $responsable, $estadoTarea]);
            }
        }

        $nuevoEstadoSalud = ($conteoCompletas === 3) ? 1 : 0;
        $pdo->prepare('UPDATE id_shed SET estado_salud = ? WHERE id_galpon = ?')
            ->execute([$nuevoEstadoSalud, $idGalpon]);

        $pdo->commit();

        if ($nuevoEstadoSalud === 1) {
            $_SESSION['flash_ok'] = "Protocolo completo (3/3). Galpón #{$codigoGalpon} CERTIFICADO, bloqueado contra edición y listo para recepción de lotes.";
        } elseif (!empty($tareasIncompletasMarcadas)) {
            $lista = implode(', ', $tareasIncompletasMarcadas);
            $_SESSION['flash_warn'] = "Galpón #{$codigoGalpon}: avance guardado ({$conteoCompletas}/3). Respeta el orden secuencial y completa los datos en: {$lista}. Sigue BLOQUEADO.";
        } else {
            $_SESSION['flash_warn'] = "Galpón #{$codigoGalpon}: avance guardado ({$conteoCompletas}/3). Sigue BLOQUEADO hasta completar las 3 tareas en orden.";
        }
    }

    // 5. REINICIAR PROTOCOLO
    elseif ($accion === 'reiniciar_galpon') {
        $idGalpon = filter_input(INPUT_POST, 'id_galpon', FILTER_VALIDATE_INT);
        if (!$idGalpon) {
            throw new Exception('Galpón no válido.');
        }

        $stmtCod = $pdo->prepare('SELECT codigo_galpon FROM id_shed WHERE id_galpon = ?');
        $stmtCod->execute([$idGalpon]);
        $codGalpon = $stmtCod->fetchColumn();

        $hoy = date('Y-m-d');
        $pdo->beginTransaction();
        $pdo->prepare(
            "UPDATE id_program
             SET estado = 0, descripcion = 'Pendiente de registro', fecha_programada = ?
             WHERE id_galpon = ? AND tipo_actividad IN ('flameado', 'limpieza', 'desinfeccion')"
        )->execute([$hoy, $idGalpon]);

        $pdo->prepare('UPDATE id_shed SET estado_salud = 0 WHERE id_galpon = ?')
            ->execute([$idGalpon]);
        $pdo->commit();

        $_SESSION['flash_warn'] = "Protocolo del Galpón #{$codGalpon} reiniciado. Volvió a estado BLOQUEADO (Pendiente).";
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = 'Error al procesar: ' . $e->getMessage();
}

header('Location: index.php');
exit;