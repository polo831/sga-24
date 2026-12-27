<!DOCTYPE html>
<html lang="es">
<head>
    <?= $head ?>
    <style>
        .matrix-table th, .matrix-table td {
            font-size: 0.78rem;
            padding: 0.25rem 0.3rem;
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
        }
        .matrix-table td.col-nombre, .matrix-table th.col-nombre {
            position: sticky;
            left: 0;
            background: #ffffff;
            z-index: 2;
            text-align: left;
            min-width: 155px;
            border-right: 2px solid #cbd5e1;
        }
        .disp-chip {
            display: inline-block;
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 0.78rem;
            margin: 2px;
        }
    </style>
</head>
<body>
    <?= $topbar ?>

    <?php
    $qs = '?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
    $destinoAction = 'carga';
    $porPersonal = $dispMapas['por_personal'] ?? [];
    $slotsPorPersonal = $dispMapas['slots_por_personal'] ?? [];
    $conteoPersonal = $dispMapas['conteo_por_personal'] ?? [];
    $guardadosPidsMap = array_flip(array_map('intval', $guardadosPids ?? []));
    ?>

    <div class="container-fluid px-3 px-lg-4 py-4">
        <?php require APP_PATH . 'views/inc/selector_periodo.php'; ?>

        <?php if ($feedback): ?>
            <div class="alert alert-<?= htmlspecialchars($feedback['tipo']) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($feedback['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <ul class="nav nav-pills" id="cargaTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="btn-tab-whatsapp" data-bs-toggle="pill" data-bs-target="#tab-whatsapp" type="button" role="tab">
                        Parser WhatsApp
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="btn-tab-matriz" data-bs-toggle="pill" data-bs-target="#tab-matriz" type="button" role="tab">
                        Matriz Manual (<?= (int)($dispMapas['total_registros'] ?? 0) ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="btn-tab-personal" data-bs-toggle="pill" data-bs-target="#tab-personal" type="button" role="tab">
                        Personal (<?= count($personal) ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="btn-tab-feriados" data-bs-toggle="pill" data-bs-target="#tab-feriados" type="button" role="tab">
                        Feriados (<?= count($todosFeriados) ?>)
                    </button>
                </li>
            </ul>

            <div class="d-flex gap-2">
                <form method="POST" action="<?= $ruta ?>reparto/ejecutar" class="d-inline">
                    <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                    <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                    <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                    <button type="submit" class="btn btn-warning fw-semibold btn-sm">Ejecutar Reparto &raquo;</button>
                </form>
                <a href="<?= $ruta ?>grilla<?= $qs ?>" class="btn btn-outline-primary btn-sm">Ver Grilla</a>
            </div>
        </div>

        <div class="tab-content">
            <!-- TAB 1: PARSER WHATSAPP -->
            <div class="tab-pane fade show active" id="tab-whatsapp" role="tabpanel">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="sga-card p-3">
                            <h5 class="fw-bold mb-2">Carga rápida desde WhatsApp</h5>
                            <p class="small text-muted mb-3">
                                Pegá una línea por efectivo con su apellido, nombre o legajo seguido de <code>:</code> y los días/turnos (<code>M</code> 06-14, <code>T</code> 14-22, <code>N</code> 22-06).
                                Soporta formatos exactos como <code>1M 1T, 4N, 12MT</code>, <code>16/12 M</code> o <code>1-3N</code>; nunca se expande a otros días ni a otros turnos.
                            </p>

                            <form method="POST" action="<?= $ruta ?>carga/parsear">
                                <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                                <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                                <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">

                                <div class="mb-3">
                                    <label for="texto_whatsapp" class="form-label fw-semibold small">Texto de WhatsApp</label>
                                    <textarea
                                        id="texto_whatsapp"
                                        name="texto_whatsapp"
                                        rows="11"
                                        class="form-control font-monospace"
                                        placeholder="Ejemplo:&#10;Encargado: <?= $periodo['dia_inicio'] ?>M, <?= $periodo['dia_inicio'] + 1 ?>N, <?= $periodo['dia_inicio'] + 3 ?>T, <?= $periodo['dia_inicio'] + 4 ?>N&#10;Efectivo 02: <?= $periodo['dia_inicio'] ?>T, <?= $periodo['dia_inicio'] + 2 ?>MT, <?= $periodo['dia_inicio'] + 5 ?>N&#10;003: <?= $periodo['dia_inicio'] + 1 ?>M, <?= $periodo['dia_inicio'] + 6 ?>N"
                                    ><?= htmlspecialchars($textoPrevio) ?></textarea>
                                </div>

                                <div class="mb-3 d-flex flex-wrap gap-3 small">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="modo_carga" id="modoReemplazar" value="reemplazar" checked>
                                        <label class="form-check-label" for="modoReemplazar">
                                            Reemplazar disponibilidad previa de los efectivos detectados
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="modo_carga" id="modoSumar" value="sumar">
                                        <label class="form-check-label" for="modoSumar">
                                            Sumar a lo ya cargado
                                        </label>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2">
                                    <button type="submit" name="accion" value="preview" class="btn btn-outline-primary">
                                        Previsualizar Parseo
                                    </button>
                                    <button type="submit" name="accion" value="guardar" class="btn btn-primary fw-semibold">
                                        Parsear y Guardar Disponibilidad
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="sga-card p-3 h-100">
                            <h5 class="fw-bold mb-2">Resultado del Parser / Estado actual</h5>

                            <?php if ($preview !== null): ?>
                                <?php if (!empty($preview['errores'])): ?>
                                    <div class="alert alert-danger small">
                                        <strong>Líneas con error:</strong>
                                        <ul class="mb-0 mt-1">
                                            <?php foreach ($preview['errores'] as $err): ?>
                                                <li><?= htmlspecialchars($err) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($preview['advertencias'])): ?>
                                    <div class="alert alert-warning small">
                                        <strong>Advertencias:</strong>
                                        <ul class="mb-0 mt-1">
                                            <?php foreach ($preview['advertencias'] as $adv): ?>
                                                <li><?= htmlspecialchars($adv) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($preview['matches'])): ?>
                                    <div class="mb-3">
                                        <div class="small fw-semibold text-success mb-2">
                                            Vista previa del parseo — pares exactos (fecha, turno) a guardar (<?= (int)$preview['total_slots_validos'] ?> válidos):
                                        </div>
                                        <div class="list-group list-group-flush border rounded">
                                            <?php foreach ($preview['matches'] as $m): ?>
                                                <div class="list-group-item py-2">
                                                    <div class="fw-semibold small">
                                                        <?= htmlspecialchars($m['efectivo']->nombre) ?>
                                                        <span class="text-muted fw-normal">(<?= count($m['slots']) ?> turnos)</span>
                                                    </div>
                                                    <div class="mt-1">
                                                        <?php foreach ($m['slots'] as $s): ?>
                                                            <span class="disp-chip" title="<?= htmlspecialchars($s['fecha'] . ' · Turno ' . $s['turno']) ?>">
                                                                <?= date('d/m', strtotime($s['fecha'])) . ' · ' . htmlspecialchars($s['turno']) ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <h6 class="fw-semibold small text-uppercase text-muted mt-2">
                                Disponibilidad guardada en esta quincena (previa al reparto)
                            </h6>
                            <p class="small text-muted mb-2">
                                El reparto automático solo asignará estos pares exactos <code>(fecha, turno)</code>; el resto quedará <code>SIN CUBRIR</code>.
                            </p>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped align-middle small mb-0">
                                    <thead>
                                        <tr>
                                            <th>Leg.</th>
                                            <th>Efectivo</th>
                                            <th>Pares (fecha, turno) guardados</th>
                                            <th class="text-end">Cant.</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($activos as $p): ?>
                                            <?php
                                            $pid = (int)$p->id;
                                            $slotsGuardados = $slotsPorPersonal[$pid] ?? [];
                                            $cant = $conteoPersonal[$pid] ?? count($slotsGuardados);
                                            $recienGuardado = isset($guardadosPidsMap[$pid]);
                                            ?>
                                            <tr class="<?= $recienGuardado ? 'table-success' : '' ?>">
                                                <td><?= htmlspecialchars((string)($p->legajo ?? '-')) ?></td>
                                                <td class="text-nowrap">
                                                    <?= htmlspecialchars($p->nombre) ?>
                                                    <?php if ((int)$p->es_encargado === 1): ?>
                                                        <span class="badge text-bg-dark">Enc.</span>
                                                    <?php endif; ?>
                                                    <?php if ($recienGuardado): ?>
                                                        <span class="badge text-bg-success">Guardado</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td id="disp-guardada-slots-<?= $pid ?>">
                                                    <?php if (empty($slotsGuardados)): ?>
                                                        <span class="text-muted fst-italic">Sin disponibilidad cargada</span>
                                                    <?php else: ?>
                                                        <?php foreach ($slotsGuardados as $sg): ?>
                                                            <span class="disp-chip" title="<?= htmlspecialchars($sg['fecha'] . ' · Turno ' . $sg['turno']) ?>">
                                                                <?= date('d/m', strtotime($sg['fecha'])) . ' · ' . htmlspecialchars($sg['turno']) ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <span id="disp-guardada-count-<?= $pid ?>" class="badge <?= $cant > 0 ? 'text-bg-primary' : 'text-bg-light text-muted' ?>">
                                                        <?= $cant ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: MATRIZ MANUAL -->
            <div class="tab-pane fade" id="tab-matriz" role="tabpanel">
                <div class="sga-card p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-0">Edición manual de disponibilidad</h5>
                            <div class="small text-muted">Cada tilde se guarda automáticamente en la base de datos.</div>
                        </div>
                        <form method="POST" action="<?= $ruta ?>carga/limpiar" onsubmit="return confirm('¿Seguro que querés vaciar toda la disponibilidad de esta quincena?');">
                            <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                            <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                            <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Vaciar disponibilidad de quincena</button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm matrix-table mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th rowspan="2" class="col-nombre bg-dark text-white">Efectivo</th>
                                    <?php foreach ($periodo['fechas'] as $fecha): ?>
                                        <?php
                                        $diaSem = (int)date('N', strtotime($fecha));
                                        $esFer = isset($feriadosRango[$fecha]);
                                        ?>
                                        <th colspan="3" class="<?= $esFer ? 'bg-warning text-dark' : ($diaSem >= 6 ? 'bg-secondary' : '') ?>">
                                            <?= \app\models\AsignacionModel::DIAS_CORTO_ES[$diaSem] ?> <?= date('d', strtotime($fecha)) ?>
                                            <?= $esFer ? '★' : '' ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <?php foreach ($periodo['fechas'] as $fecha): ?>
                                        <?php foreach (\app\models\AsignacionModel::TURNOS as $t): ?>
                                            <?php $extra = \app\models\AsignacionModel::esTurnoExtra($fecha, $t, $feriadosRango); ?>
                                            <th class="<?= $extra ? 'text-warning' : '' ?>"><?= $t ?></th>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activos as $p): ?>
                                    <?php $pid = (int)$p->id; ?>
                                    <tr>
                                        <td class="col-nombre fw-semibold">
                                            <?= htmlspecialchars($p->nombre) ?>
                                        </td>
                                        <?php foreach ($periodo['fechas'] as $fecha): ?>
                                            <?php foreach (\app\models\AsignacionModel::TURNOS as $t): ?>
                                                <?php
                                                $checked = isset($porPersonal[$pid][$fecha . '|' . $t]);
                                                $extra = \app\models\AsignacionModel::esTurnoExtra($fecha, $t, $feriadosRango);
                                                ?>
                                                <td class="<?= $extra ? 'slot-extra' : '' ?>">
                                                    <input
                                                        type="checkbox"
                                                        class="form-check-input js-disp-toggle"
                                                        data-pid="<?= $pid ?>"
                                                        data-fecha="<?= $fecha ?>"
                                                        data-turno="<?= $t ?>"
                                                        <?= $checked ? 'checked' : '' ?>
                                                    >
                                                </td>
                                            <?php endforeach; ?>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 3: PERSONAL -->
            <div class="tab-pane fade" id="tab-personal" role="tabpanel">
                <div class="sga-card p-3">
                    <h5 class="fw-bold mb-1">Nómina de Personal (12 Efectivos)</h5>
                    <p class="small text-muted mb-3">
                        Editá los apellidos/nombres reales acá para que el parser de WhatsApp los reconozca automáticamente.
                    </p>
                    <form method="POST" action="<?= $ruta ?>carga/guardarPersonal">
                        <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                        <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                        <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">

                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Legajo</th>
                                        <th>Nombre / Apellido</th>
                                        <th class="text-center">Encargado</th>
                                        <th style="width: 110px;">Cupo Quinc.</th>
                                        <th class="text-center">Prioriza Extra</th>
                                        <th class="text-center">Activo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($personal as $p): ?>
                                        <?php $pid = (int)$p->id; ?>
                                        <tr>
                                            <td><?= $pid ?></td>
                                            <td style="width: 110px;">
                                                <input type="text" class="form-control form-control-sm" name="personal[<?= $pid ?>][legajo]" value="<?= htmlspecialchars((string)($p->legajo ?? '')) ?>">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm" name="personal[<?= $pid ?>][nombre]" value="<?= htmlspecialchars($p->nombre) ?>" required>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" name="personal[<?= $pid ?>][es_encargado]" value="1" <?= (int)$p->es_encargado === 1 ? 'checked' : '' ?>>
                                            </td>
                                            <td>
                                                <input type="number" min="0" max="31" class="form-control form-control-sm" name="personal[<?= $pid ?>][cupo_quincena]" value="<?= $p->cupo_quincena !== null ? (int)$p->cupo_quincena : '' ?>" placeholder="Libre">
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" name="personal[<?= $pid ?>][prioriza_extra]" value="1" <?= (int)$p->prioriza_extra === 1 ? 'checked' : '' ?>>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" name="personal[<?= $pid ?>][activo]" value="1" <?= (int)$p->activo === 1 ? 'checked' : '' ?>>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="submit" class="btn btn-primary">Guardar Nómina de Personal</button>
                    </form>
                </div>
            </div>

            <!-- TAB 4: FERIADOS -->
            <div class="tab-pane fade" id="tab-feriados" role="tabpanel">
                <div class="row g-3">
                    <div class="col-md-5">
                        <div class="sga-card p-3">
                            <h5 class="fw-bold mb-2">Agregar Feriado</h5>
                            <p class="small text-muted">Los feriados marcan los 3 turnos (M, T, N) como <code>es_extra = 1</code>.</p>
                            <form method="POST" action="<?= $ruta ?>carga/guardarFeriado">
                                <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                                <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                                <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Fecha</label>
                                    <input type="date" name="fecha_feriado" class="form-control form-control-sm" value="<?= $periodo['fecha_inicio'] ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Descripción</label>
                                    <input type="text" name="descripcion_feriado" class="form-control form-control-sm" placeholder="Ej. Navidad / Año Nuevo" required>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Guardar Feriado</button>
                            </form>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="sga-card p-3">
                            <h5 class="fw-bold mb-2">Feriados Registrados</h5>
                            <?php if (empty($todosFeriados)): ?>
                                <div class="text-muted small">No hay feriados cargados todavía.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Descripción</th>
                                                <th class="text-end">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($todosFeriados as $fer): ?>
                                                <tr>
                                                    <td><?= date('d/m/Y', strtotime($fer->fecha)) ?></td>
                                                    <td><?= htmlspecialchars($fer->descripcion) ?></td>
                                                    <td class="text-end">
                                                        <form method="POST" action="<?= $ruta ?>carga/eliminarFeriado" class="d-inline">
                                                            <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                                                            <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                                                            <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                                                            <input type="hidden" name="fecha_feriado" value="<?= htmlspecialchars($fer->fecha) ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Eliminar</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const hash = window.location.hash;
            if (hash) {
                const btn = document.querySelector('[data-bs-target="' + hash + '"]');
                if (btn) {
                    setTimeout(() => btn.click(), 50);
                }
            }

            document.querySelectorAll('.js-disp-toggle').forEach(chk => {
                chk.addEventListener('change', async function () {
                    const el = this;
                    const body = new URLSearchParams({
                        anio: '<?= $periodo['anio'] ?>',
                        mes: '<?= $periodo['mes'] ?>',
                        quincena: '<?= $periodo['quincena'] ?>',
                        personal_id: el.dataset.pid,
                        fecha: el.dataset.fecha,
                        turno: el.dataset.turno,
                        disponible: el.checked ? '1' : '0'
                    });

                    try {
                        const resp = await fetch('<?= $ruta ?>carga/toggle', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: body.toString()
                        });
                        const data = await resp.json();
                        if (!data.ok) {
                            el.checked = !el.checked;
                            alert(data.error || 'No se pudo actualizar la disponibilidad.');
                        } else {
                            const pid = data.personal_id || el.dataset.pid;
                            const slotsEl = document.getElementById('disp-guardada-slots-' + pid);
                            const countEl = document.getElementById('disp-guardada-count-' + pid);
                            const tabBtn = document.getElementById('btn-tab-matriz');

                            if (slotsEl && Array.isArray(data.slots_personal)) {
                                if (data.slots_personal.length === 0) {
                                    slotsEl.innerHTML = '<span class="text-muted fst-italic">Sin disponibilidad cargada</span>';
                                } else {
                                    slotsEl.innerHTML = data.slots_personal.map(s => {
                                        const partes = String(s.fecha || '').split('-');
                                        const dm = partes.length === 3 ? (partes[2] + '/' + partes[1]) : s.fecha;
                                        const span = document.createElement('span');
                                        span.className = 'disp-chip';
                                        span.title = s.fecha + ' · Turno ' + s.turno;
                                        span.textContent = dm + ' · ' + s.turno;
                                        return span.outerHTML;
                                    }).join(' ');
                                }
                            }
                            if (countEl && typeof data.count_personal === 'number') {
                                countEl.textContent = String(data.count_personal);
                                countEl.className = 'badge ' + (data.count_personal > 0 ? 'text-bg-primary' : 'text-bg-light text-muted');
                            }
                            if (tabBtn && typeof data.total_registros === 'number') {
                                tabBtn.textContent = 'Matriz Manual (' + data.total_registros + ')';
                            }
                        }
                    } catch (e) {
                        el.checked = !el.checked;
                        alert('Error de comunicación al guardar disponibilidad.');
                    }
                });
            });
        })();
    </script>
</body>
</html>
