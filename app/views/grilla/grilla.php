<!DOCTYPE html>
<html lang="es">
<head>
    <?= $head ?>
    <style>
        .grilla-toolbar {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
            align-items: center;
        }
        @media (min-width: 1100px) {
            .grilla-toolbar {
                grid-template-columns: 1.2fr auto 1fr;
                gap: 1.25rem;
            }
        }
        .grilla-toolbar-zone {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }
        @media (min-width: 1100px) {
            .grilla-toolbar-center {
                justify-content: center;
            }
            .grilla-toolbar-right {
                justify-content: flex-end;
            }
        }
        .btn-generar-reparto {
            padding: 0.55rem 1.35rem;
            font-size: 0.95rem;
            letter-spacing: 0.01em;
            border-radius: 8px;
        }
        .kpi-strip {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .kpi-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.42rem 0.8rem;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .grilla-scroll-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
        }
        .grilla-table {
            min-width: 900px;
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }
        .grilla-table th,
        .grilla-table td {
            vertical-align: middle;
            border-color: #e2e8f0;
        }
        .grilla-table thead th {
            padding: 0.75rem 0.85rem;
            font-size: 0.85rem;
            letter-spacing: 0.01em;
            border-bottom: 2px solid #cbd5e1;
        }
        .grilla-table thead th.th-turno-M {
            border-top: 3px solid #0284c7;
        }
        .grilla-table thead th.th-turno-T {
            border-top: 3px solid #0f766e;
        }
        .grilla-table thead th.th-turno-N {
            border-top: 3px solid #4338ca;
        }
        .grilla-table th.col-fecha,
        .grilla-table td.col-fecha {
            position: sticky;
            left: 0;
            z-index: 2;
            min-width: 145px;
            width: 150px;
            padding: 0.75rem 0.85rem;
            border-right: 2px solid #cbd5e1;
            background-color: #ffffff;
        }
        .grilla-table thead th.col-fecha {
            z-index: 3;
            background-color: #212529;
        }
        .grilla-table td.col-fecha.fecha-finde {
            background-color: #f1f5f9;
        }
        .grilla-table td.col-fecha.fecha-feriado {
            background-color: #fef3c7;
        }
        .slot-cell {
            min-width: 240px;
            padding: 0.75rem 0.85rem !important;
            transition: background-color 0.15s ease;
        }
        .slot-cell.slot-turno-M {
            background-color: #f8fcff;
        }
        .slot-cell.slot-turno-T {
            background-color: #f8fdfa;
        }
        .slot-cell.slot-turno-N {
            background-color: #f9faff;
        }
        .slot-cell.slot-hueco {
            background-color: #fef2f2 !important;
            box-shadow: inset 0 0 0 1px #fecaca;
        }
        .slot-cell.slot-hueco.slot-bloqueado {
            box-shadow: inset 4px 0 0 #2563eb, inset 0 0 0 1px #fecaca;
        }
        .slot-cell.slot-extra {
            background-color: #fffbeb !important;
        }
        .slot-cell-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
            margin-bottom: 0.5rem;
            min-height: 22px;
        }
        .slot-cell select {
            font-size: 0.84rem;
            font-weight: 500;
            border-color: #cbd5e1;
        }
        .slot-cell.slot-hueco select {
            border-color: #fca5a5;
            color: #991b1b;
            font-weight: 600;
        }
        .btn-lock {
            min-width: 36px;
        }
        .grilla-menu-wrap {
            position: relative;
        }
        .btn-hamburger-opciones {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.95rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .btn-hamburger-opciones:hover,
        .btn-hamburger-opciones[aria-expanded="true"] {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #0f172a;
        }
        .hamburger-lines {
            display: inline-flex;
            flex-direction: column;
            gap: 3.5px;
            width: 16px;
        }
        .hamburger-lines span {
            display: block;
            height: 2px;
            width: 100%;
            background-color: currentColor;
            border-radius: 2px;
        }
        .grilla-menu-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            min-width: 270px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
            padding: 0.5rem;
            z-index: 1050;
        }
        .grilla-menu-dropdown.is-open {
            display: block;
        }
        @media (max-width: 575.98px) {
            .grilla-menu-wrap {
                width: 100%;
            }
            .grilla-menu-dropdown {
                left: 0;
                right: 0;
                min-width: 0;
            }
        }
        .grilla-menu-heading {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 0.35rem 0.65rem 0.25rem;
        }
        .grilla-menu-item {
            display: flex;
            flex-direction: column;
            width: 100%;
            text-align: left;
            text-decoration: none;
            background: transparent;
            border: 0;
            border-radius: 8px;
            padding: 0.55rem 0.7rem;
            color: #0f172a;
            cursor: pointer;
            transition: background-color 0.12s ease;
        }
        .grilla-menu-item:hover {
            background-color: #f1f5f9;
            color: #0f172a;
        }
        .grilla-menu-item-title {
            font-size: 0.88rem;
            font-weight: 600;
            line-height: 1.25;
        }
        .grilla-menu-item-desc {
            font-size: 0.74rem;
            color: #64748b;
            margin-top: 2px;
        }
        .grilla-menu-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 0.4rem 0.35rem;
        }
        .grilla-leyenda {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.65rem 1rem;
            font-size: 0.78rem;
            color: #475569;
        }
        .leyenda-item {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .resumen-table th,
        .resumen-table td {
            padding: 0.65rem 0.75rem;
            vertical-align: middle;
        }
        .cupo-bar {
            height: 5px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
            margin-top: 4px;
            min-width: 70px;
        }
        .cupo-bar-fill {
            height: 100%;
            border-radius: 999px;
        }
    </style>
</head>
<body>
    <?= $topbar ?>

    <?php
    $qs = '?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
    $porSlotDisp = $dispMapas['por_slot'] ?? [];

    $prev = $periodo['anterior'];
    $next = $periodo['siguiente'];
    $qsPrev = '?anio=' . $prev['anio'] . '&mes=' . $prev['mes'] . '&quincena=' . $prev['quincena'];
    $qsNext = '?anio=' . $next['anio'] . '&mes=' . $next['mes'] . '&quincena=' . $next['quincena'];
    $meses = \app\models\AsignacionModel::MESES_ES;
    $anioBase = (int)date('Y');
    ?>

    <div class="container-fluid px-3 px-lg-4 py-4">
        <?php if ($feedback): ?>
            <div class="alert alert-<?= htmlspecialchars($feedback['tipo']) ?> alert-dismissible fade show mb-3" role="alert">
                <?= htmlspecialchars($feedback['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <!-- 1. BARRA SUPERIOR ORDENADA (Izquierda: Mes/Quincena | Centro: Generar reparto | Derecha: Secundarias) -->
        <div class="sga-card p-3 p-lg-4 mb-3">
            <div class="grilla-toolbar">
                <!-- Izquierda: Filtros de Mes / Quincena -->
                <div>
                    <div class="grilla-toolbar-zone">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= $ruta ?>grilla<?= $qsPrev ?>" title="Quincena anterior">&laquo;</a>
                        <form method="GET" action="<?= $ruta ?>grilla" class="d-flex flex-wrap align-items-center gap-2">
                            <select name="quincena" class="form-select form-select-sm w-auto" aria-label="Quincena">
                                <option value="1" <?= $periodo['quincena'] === 1 ? 'selected' : '' ?>>Q1 (1 al 15)</option>
                                <option value="2" <?= $periodo['quincena'] === 2 ? 'selected' : '' ?>>Q2 (16 al fin)</option>
                            </select>
                            <select name="mes" class="form-select form-select-sm w-auto" aria-label="Mes">
                                <?php foreach ($meses as $numMes => $nombreMes): ?>
                                    <option value="<?= $numMes ?>" <?= $periodo['mes'] === $numMes ? 'selected' : '' ?>><?= $nombreMes ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="anio" class="form-select form-select-sm w-auto" aria-label="Año">
                                <?php for ($y = $anioBase - 1; $y <= $anioBase + 2; $y++): ?>
                                    <option value="<?= $y ?>" <?= $periodo['anio'] === $y ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm px-3">Ir</button>
                        </form>
                        <a class="btn btn-outline-secondary btn-sm" href="<?= $ruta ?>grilla<?= $qsNext ?>" title="Quincena siguiente">&raquo;</a>
                    </div>
                    <div class="small text-muted mt-2 d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($periodo['etiqueta']) ?></span>
                        <span class="badge text-bg-success">Cobro: <?= htmlspecialchars($periodo['cobro_texto']) ?></span>
                    </div>
                </div>

                <!-- Centro: Acción principal -->
                <div class="grilla-toolbar-zone grilla-toolbar-center">
                    <form method="POST" action="<?= $ruta ?>reparto/ejecutar" class="d-inline">
                        <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                        <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                        <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                        <button type="submit" class="btn btn-warning fw-bold btn-generar-reparto shadow-sm">
                            Generar reparto
                        </button>
                    </form>
                </div>

                <!-- Derecha: Menú hamburguesa con todas las opciones -->
                <div class="grilla-toolbar-zone grilla-toolbar-right">
                    <div class="grilla-menu-wrap">
                        <button
                            type="button"
                            id="btnMenuOpciones"
                            class="btn btn-hamburger-opciones"
                            aria-expanded="false"
                            aria-controls="menuOpcionesGrilla"
                        >
                            <span class="hamburger-lines" aria-hidden="true">
                                <span></span>
                                <span></span>
                                <span></span>
                            </span>
                            <span>Opciones</span>
                        </button>

                        <div id="menuOpcionesGrilla" class="grilla-menu-dropdown" role="menu" aria-labelledby="btnMenuOpciones">
                            <div class="grilla-menu-heading">Flujo de la quincena</div>

                            <a href="<?= $ruta ?>carga<?= $qs ?>" class="grilla-menu-item" role="menuitem">
                                <span class="grilla-menu-item-title">Cargar disponibilidad</span>
                                <span class="grilla-menu-item-desc">Pegar WhatsApp o editar matriz manual</span>
                            </a>

                            <a href="<?= $ruta ?>imagen/exportar<?= $qs ?>" class="grilla-menu-item" role="menuitem">
                                <span class="grilla-menu-item-title text-success">Exportar imagen WhatsApp</span>
                                <span class="grilla-menu-item-desc">Descargar PNG / JPG o copiar planilla</span>
                            </a>

                            <a href="#titulo-resumen-efectivos" class="grilla-menu-item js-menu-close" role="menuitem">
                                <span class="grilla-menu-item-title">Ver cuadro de los 12 efectivos</span>
                                <span class="grilla-menu-item-desc">Ir a totales, extras y cupos</span>
                            </a>

                            <a href="<?= $ruta ?>home<?= $qs ?>" class="grilla-menu-item" role="menuitem">
                                <span class="grilla-menu-item-title">Volver al inicio</span>
                                <span class="grilla-menu-item-desc">Panel general de la quincena</span>
                            </a>

                            <div class="grilla-menu-divider"></div>
                            <div class="grilla-menu-heading">Acciones sobre la grilla</div>

                            <form method="POST" action="<?= $ruta ?>grilla/desbloquearTodos" onsubmit="return confirm('¿Desbloquear todos los turnos fijados manualmente en esta quincena?');">
                                <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                                <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                                <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                                <button type="submit" class="grilla-menu-item" role="menuitem">
                                    <span class="grilla-menu-item-title text-primary">Desbloquear todos los turnos</span>
                                    <span class="grilla-menu-item-desc">Quitar todos los candados 🔒 manuales</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPIs de cobertura y alerta de huecos -->
        <div class="sga-card p-3 mb-4">
            <div class="kpi-strip">
                <div class="d-flex flex-wrap gap-2">
                    <span class="kpi-pill">
                        <span class="text-muted">Cubiertos</span>
                        <span class="badge text-bg-dark"><?= $resumenGrilla['cubiertos'] ?> / <?= $resumenGrilla['total_slots'] ?></span>
                    </span>
                    <span class="kpi-pill">
                        <span class="text-muted">Huecos</span>
                        <span class="badge <?= $resumenGrilla['huecos'] > 0 ? 'text-bg-danger' : 'text-bg-success' ?>">
                            <?= $resumenGrilla['huecos'] ?>
                        </span>
                    </span>
                    <span class="kpi-pill">
                        <span class="text-muted">Bloqueados 🔒</span>
                        <span class="badge text-bg-primary"><?= $resumenGrilla['bloqueados'] ?></span>
                    </span>
                    <span class="kpi-pill">
                        <span class="text-muted">Turnos Extra</span>
                        <span class="badge badge-extra"><?= $resumenGrilla['extras'] ?></span>
                    </span>
                </div>
                <div class="grilla-leyenda">
                    <span class="leyenda-item"><span class="turno-pill turno-pill-M">M</span> Mañana</span>
                    <span class="leyenda-item"><span class="turno-pill turno-pill-T">T</span> Tarde</span>
                    <span class="leyenda-item"><span class="turno-pill turno-pill-N">N</span> Noche</span>
                    <span class="leyenda-item"><span class="badge badge-extra">EXTRA</span> Extraordinario</span>
                    <span class="leyenda-item"><span class="badge badge-hueco">SIN CUBRIR</span> Hueco</span>
                    <span class="leyenda-item">★ Disponible</span>
                    <span class="leyenda-item">🔒 Fijo</span>
                </div>
            </div>

            <?php if (!empty($resumenGrilla['huecos_lista'])): ?>
                <div class="alert alert-danger py-2 px-3 mt-3 mb-0 small">
                    <strong>Huecos sin cubrir (pedir por WhatsApp):</strong>
                    <?php
                    $itemsHueco = array_map(static function ($h) {
                        return date('d/m', strtotime($h['fecha'])) . ' ' . $h['turno'] . ($h['es_extra'] ? ' (EXTRA)' : '');
                    }, $resumenGrilla['huecos_lista']);
                    echo htmlspecialchars(implode(' · ', $itemsHueco));
                    ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. GRILLA DIARIA (ANCHO COMPLETO + SCROLL HORIZONTAL LIMPIO) -->
        <div class="sga-card p-3 p-lg-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0">Grilla de Turnos</h5>
                    <div class="small text-muted">Edición manual por celda y bloqueo 🔒 para proteger asignaciones al volver a generar el reparto.</div>
                </div>
                <span class="small text-muted d-lg-none">Deslizá horizontalmente para ver los 3 turnos &rarr;</span>
            </div>

            <div class="grilla-scroll-wrap">
                <table class="table table-bordered grilla-table">
                    <thead class="table-dark">
                        <tr>
                            <th class="col-fecha">Día / Fecha</th>
                            <th class="th-turno-M">
                                <span class="turno-pill turno-pill-M me-1">M</span> Mañana <span class="fw-normal opacity-75">(06:00 - 14:00)</span>
                            </th>
                            <th class="th-turno-T">
                                <span class="turno-pill turno-pill-T me-1">T</span> Tarde <span class="fw-normal opacity-75">(14:00 - 22:00)</span>
                            </th>
                            <th class="th-turno-N">
                                <span class="turno-pill turno-pill-N me-1">N</span> Noche <span class="fw-normal opacity-75">(22:00 - 06:00)</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($periodo['fechas'] as $fecha): ?>
                            <?php
                            $diaSem = (int)date('N', strtotime($fecha));
                            $diaNombre = \app\models\AsignacionModel::DIAS_CORTO_ES[$diaSem];
                            $esFeriado = isset($feriados[$fecha]);
                            $fechaTdClass = 'col-fecha fw-semibold';
                            if ($esFeriado) {
                                $fechaTdClass .= ' fecha-feriado';
                            } elseif ($diaSem >= 6) {
                                $fechaTdClass .= ' fecha-finde';
                            }
                            ?>
                            <tr>
                                <td class="<?= $fechaTdClass ?>">
                                    <div class="fs-6"><?= $diaNombre ?> <?= date('d/m', strtotime($fecha)) ?></div>
                                    <?php if ($esFeriado): ?>
                                        <span class="badge text-bg-warning text-dark mt-1" title="<?= htmlspecialchars($feriados[$fecha]) ?>">FERIADO</span>
                                    <?php elseif ($diaSem >= 6): ?>
                                        <span class="badge text-bg-secondary mt-1">Finde</span>
                                    <?php endif; ?>
                                </td>

                                <?php foreach (\app\models\AsignacionModel::TURNOS as $turno): ?>
                                    <?php
                                    $row = $grilla[$fecha][$turno] ?? null;
                                    $pidAsignado = ($row !== null && $row->personal_id !== null) ? (int)$row->personal_id : null;
                                    $bloqueado = ($row !== null && (int)$row->bloqueado_manual === 1);
                                    $esExtra = \app\models\AsignacionModel::esTurnoExtra($fecha, $turno, $feriados) === 1;
                                    $dispSlot = $porSlotDisp[$fecha][$turno] ?? [];

                                    $cellClass = 'slot-cell slot-turno-' . $turno;
                                    if ($pidAsignado === null) {
                                        $cellClass .= ' slot-hueco';
                                    } elseif ($esExtra) {
                                        $cellClass .= ' slot-extra';
                                    }
                                    if ($bloqueado) {
                                        $cellClass .= ' slot-bloqueado';
                                    }
                                    ?>
                                    <td class="<?= $cellClass ?>">
                                        <div class="slot-cell-meta">
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                <span class="turno-pill turno-pill-<?= $turno ?>"><?= $turno ?></span>
                                                <?php if ($esExtra): ?>
                                                    <span class="badge badge-extra">EXTRA</span>
                                                <?php endif; ?>
                                                <?php if ($pidAsignado === null): ?>
                                                    <span class="badge badge-hueco">SIN CUBRIR</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="small text-muted text-nowrap" title="Efectivos disponibles para <?= date('d/m', strtotime($fecha)) ?> <?= $turno ?>">
                                                Disp: <strong><?= count($dispSlot) ?></strong>
                                            </span>
                                        </div>

                                        <div class="input-group input-group-sm">
                                            <select
                                                class="form-select js-slot-select"
                                                data-fecha="<?= $fecha ?>"
                                                data-turno="<?= $turno ?>"
                                                data-prev="<?= $pidAsignado ?? '' ?>"
                                                aria-label="Asignar <?= $diaNombre ?> <?= date('d/m', strtotime($fecha)) ?> turno <?= $turno ?>"
                                            >
                                                <option value="">-- SIN CUBRIR (HUECO) --</option>
                                                <?php foreach ($activos as $p): ?>
                                                    <?php
                                                    $pid = (int)$p->id;
                                                    $estaDisp = in_array($pid, $dispSlot, true);
                                                    ?>
                                                    <option value="<?= $pid ?>" <?= $pidAsignado === $pid ? 'selected' : '' ?>>
                                                        <?= $estaDisp ? '★ ' : '' ?><?= htmlspecialchars($p->nombre) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button
                                                type="button"
                                                class="btn btn-lock <?= $bloqueado ? 'btn-primary' : 'btn-outline-secondary' ?> js-slot-lock"
                                                data-fecha="<?= $fecha ?>"
                                                data-turno="<?= $turno ?>"
                                                data-bloqueado="<?= $bloqueado ? '1' : '0' ?>"
                                                title="<?= $bloqueado ? 'Desbloquear turno' : 'Bloquear manualmente' ?>"
                                            >
                                                <?= $bloqueado ? '🔒' : '🔓' ?>
                                            </button>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3. RESUMEN SEPARADO: CUADRO DE LOS 12 EFECTIVOS -->
        <section class="sga-card p-3 p-lg-4 mt-4" aria-labelledby="titulo-resumen-efectivos">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h5 id="titulo-resumen-efectivos" class="fw-bold mb-1">Cuadro de los 12 Efectivos</h5>
                    <p class="small text-muted mb-0">
                        Totales asignados en la quincena actual, turnos extraordinarios, seguimiento de cupo (ej. encargado 8) y comparación con la quincena anterior (<code>resumen_quincena</code>).
                    </p>
                </div>
                <span class="badge text-bg-light border text-dark px-3 py-2">
                    Total efectivos listados: <?= count($cuadroEfectivos) ?>
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle small resumen-table mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Efectivo</th>
                            <th class="text-center">Cupo</th>
                            <th class="text-center">Disp.</th>
                            <th class="text-center">Normales</th>
                            <th class="text-center">Extras</th>
                            <th class="text-center">Total quincena</th>
                            <th class="text-center">Quincena ant.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cuadroEfectivos as $item): ?>
                            <?php
                            $p = $item['personal'];
                            $esEnc = (int)$p->es_encargado === 1;
                            $cupo = $p->cupo_quincena !== null ? (int)$p->cupo_quincena : ($esEnc ? 8 : null);
                            $pctCupo = ($cupo !== null && $cupo > 0) ? min(100, (int)round(($item['total'] / $cupo) * 100)) : 0;
                            $cumplioCupo = $cupo !== null && $item['total'] >= $cupo;
                            ?>
                            <tr class="<?= (int)$p->activo === 0 ? 'table-secondary text-muted' : '' ?>">
                                <td>
                                    <div class="fw-semibold d-flex align-items-center gap-2">
                                        <span><?= htmlspecialchars($p->nombre) ?></span>
                                        <?php if ($esEnc): ?>
                                            <span class="badge text-bg-dark">Encargado</span>
                                        <?php endif; ?>
                                        <?php if ((int)$p->activo === 0): ?>
                                            <span class="badge text-bg-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($p->legajo)): ?>
                                        <div class="text-muted" style="font-size: 0.75rem;">Legajo: <?= htmlspecialchars((string)$p->legajo) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($cupo !== null): ?>
                                        <span class="badge text-bg-light border text-dark"><?= $cupo ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Libre</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-muted"><?= $item['disponibles'] ?></td>
                                <td class="text-center fw-semibold"><?= $item['normales'] ?></td>
                                <td class="text-center fw-bold text-warning-emphasis"><?= $item['extras'] ?></td>
                                <td class="text-center">
                                    <?php if ($cupo !== null): ?>
                                        <span class="badge <?= $cumplioCupo ? 'text-bg-success' : 'text-bg-warning text-dark' ?>">
                                            <?= $item['total'] ?> / <?= $cupo ?>
                                        </span>
                                        <div class="cupo-bar mx-auto" title="<?= $pctCupo ?>% del cupo">
                                            <div class="cupo-bar-fill <?= $cumplioCupo ? 'bg-success' : 'bg-warning' ?>" style="width: <?= $pctCupo ?>%;"></div>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge text-bg-primary"><?= $item['total'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-muted" title="Turnos (Extras) quincena anterior">
                                    <?= $item['prev_total'] ?> <span style="font-size:0.75rem;">(<?= $item['prev_extras'] ?> ext.)</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        (function () {
            const btnMenu = document.getElementById('btnMenuOpciones');
            const menuPanel = document.getElementById('menuOpcionesGrilla');

            function setMenuOpen(open) {
                if (!btnMenu || !menuPanel) return;
                menuPanel.classList.toggle('is-open', open);
                btnMenu.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            if (btnMenu && menuPanel) {
                btnMenu.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const abierto = menuPanel.classList.contains('is-open');
                    setMenuOpen(!abierto);
                });

                menuPanel.querySelectorAll('.js-menu-close').forEach(item => {
                    item.addEventListener('click', () => setMenuOpen(false));
                });

                document.addEventListener('click', function (e) {
                    if (!e.target.closest('.grilla-menu-wrap')) {
                        setMenuOpen(false);
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        setMenuOpen(false);
                    }
                });
            }

            const periodoParams = {
                anio: '<?= $periodo['anio'] ?>',
                mes: '<?= $periodo['mes'] ?>',
                quincena: '<?= $periodo['quincena'] ?>'
            };

            async function guardarSlot(fecha, turno, personalId, bloqueado, forzar) {
                const body = new URLSearchParams({
                    ...periodoParams,
                    fecha: fecha,
                    turno: turno,
                    personal_id: personalId,
                    bloqueado_manual: bloqueado,
                    forzar: forzar ? '1' : '0'
                });

                const resp = await fetch('<?= $ruta ?>grilla/guardarSlot', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
                return await resp.json();
            }

            document.querySelectorAll('.js-slot-select').forEach(sel => {
                sel.addEventListener('change', async function () {
                    const el = this;
                    const fecha = el.dataset.fecha;
                    const turno = el.dataset.turno;
                    const pid = el.value;
                    const prevVal = el.dataset.prev || '';

                    try {
                        let data = await guardarSlot(fecha, turno, pid, '1', false);
                        if (!data.ok && data.requiere_confirmacion) {
                            const msg = "Advertencia de descanso/fatiga:\n- " + data.motivos.join("\n- ") + "\n\n¿Querés forzar esta asignación manual de todos modos?";
                            if (confirm(msg)) {
                                data = await guardarSlot(fecha, turno, pid, '1', true);
                            } else {
                                el.value = prevVal;
                                return;
                            }
                        }

                        if (data.ok) {
                            window.location.reload();
                        } else {
                            el.value = prevVal;
                            alert(data.error || 'No se pudo guardar el cambio.');
                        }
                    } catch (e) {
                        el.value = prevVal;
                        alert('Error de conexión al guardar la asignación.');
                    }
                });
            });

            document.querySelectorAll('.js-slot-lock').forEach(btn => {
                btn.addEventListener('click', async function () {
                    const el = this;
                    const nuevoEstado = el.dataset.bloqueado === '1' ? '0' : '1';
                    const body = new URLSearchParams({
                        ...periodoParams,
                        fecha: el.dataset.fecha,
                        turno: el.dataset.turno,
                        bloqueado_manual: nuevoEstado
                    });

                    try {
                        const resp = await fetch('<?= $ruta ?>grilla/toggleBloqueo', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: body.toString()
                        });
                        const data = await resp.json();
                        if (data.ok) {
                            window.location.reload();
                        } else {
                            alert(data.error || 'No se pudo cambiar el bloqueo.');
                        }
                    } catch (e) {
                        alert('Error de conexión al cambiar el bloqueo.');
                    }
                });
            });
        })();
    </script>
</body>
</html>
