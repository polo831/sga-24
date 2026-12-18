<!DOCTYPE html>
<html lang="es">
<head>
    <?= $head ?>
    <style>
        .grilla-table td, .grilla-table th {
            vertical-align: middle;
        }
        .slot-cell {
            min-width: 205px;
        }
        .slot-cell select {
            font-size: 0.84rem;
        }
        .btn-lock {
            min-width: 34px;
        }
    </style>
</head>
<body>
    <?= $topbar ?>

    <?php
    $qs = '?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
    $destinoAction = 'grilla';
    $porSlotDisp = $dispMapas['por_slot'] ?? [];
    ?>

    <div class="container-fluid px-3 px-lg-4 py-4">
        <?php require APP_PATH . 'views/inc/selector_periodo.php'; ?>

        <?php if ($feedback): ?>
            <div class="alert alert-<?= htmlspecialchars($feedback['tipo']) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($feedback['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <!-- Barra de acciones y KPIs -->
        <div class="sga-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-2 small">
                    <span class="badge text-bg-dark fs-6">Cubiertos: <?= $resumenGrilla['cubiertos'] ?> / <?= $resumenGrilla['total_slots'] ?></span>
                    <span class="badge <?= $resumenGrilla['huecos'] > 0 ? 'text-bg-danger' : 'text-bg-success' ?> fs-6">
                        Huecos: <?= $resumenGrilla['huecos'] ?>
                    </span>
                    <span class="badge text-bg-primary fs-6">Bloqueados 🔒: <?= $resumenGrilla['bloqueados'] ?></span>
                    <span class="badge badge-extra fs-6">Turnos Extra: <?= $resumenGrilla['extras'] ?></span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= $ruta ?>carga<?= $qs ?>" class="btn btn-outline-secondary btn-sm">Cargar Disponibilidad</a>
                    <form method="POST" action="<?= $ruta ?>reparto/ejecutar" class="d-inline">
                        <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                        <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                        <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold">
                            Ejecutar Reparto Automático
                        </button>
                    </form>
                    <form method="POST" action="<?= $ruta ?>grilla/desbloquearTodos" class="d-inline" onsubmit="return confirm('¿Desbloquear todos los turnos fijados manualmente en esta quincena?');">
                        <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                        <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                        <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                        <button type="submit" class="btn btn-outline-primary btn-sm">Desbloquear todos</button>
                    </form>
                    <a href="<?= $ruta ?>imagen/exportar<?= $qs ?>" class="btn btn-success btn-sm fw-semibold">
                        Exportar Imagen WhatsApp
                    </a>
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

        <div class="row g-3">
            <!-- GRILLA DIARIA -->
            <div class="col-lg-8">
                <div class="sga-card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0">Grilla de Turnos (Edición Manual y Bloqueo)</h5>
                        <span class="small text-muted">★ = marcado disponible en WhatsApp · 🔒 = protegido al re-repartir</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm grilla-table mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th style="min-width: 120px;">Día / Fecha</th>
                                    <th>M (06:00 - 14:00)</th>
                                    <th>T (14:00 - 22:00)</th>
                                    <th>N (22:00 - 06:00)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($periodo['fechas'] as $fecha): ?>
                                    <?php
                                    $diaSem = (int)date('N', strtotime($fecha));
                                    $diaNombre = \app\models\AsignacionModel::DIAS_CORTO_ES[$diaSem];
                                    $esFeriado = isset($feriados[$fecha]);
                                    ?>
                                    <tr>
                                        <td class="fw-semibold <?= $esFeriado ? 'table-warning' : ($diaSem >= 6 ? 'table-secondary' : '') ?>">
                                            <div><?= $diaNombre ?> <?= date('d/m', strtotime($fecha)) ?></div>
                                            <?php if ($esFeriado): ?>
                                                <span class="badge text-bg-warning text-dark" title="<?= htmlspecialchars($feriados[$fecha]) ?>">FERIADO</span>
                                            <?php elseif ($diaSem >= 6): ?>
                                                <span class="badge text-bg-secondary">Finde</span>
                                            <?php endif; ?>
                                        </td>

                                        <?php foreach (\app\models\AsignacionModel::TURNOS as $turno): ?>
                                            <?php
                                            $row = $grilla[$fecha][$turno] ?? null;
                                            $pidAsignado = ($row !== null && $row->personal_id !== null) ? (int)$row->personal_id : null;
                                            $bloqueado = ($row !== null && (int)$row->bloqueado_manual === 1);
                                            $esExtra = \app\models\AsignacionModel::esTurnoExtra($fecha, $turno, $feriados) === 1;
                                            $dispSlot = $porSlotDisp[$fecha][$turno] ?? [];

                                            $cellClass = 'slot-cell';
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
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="small fw-semibold <?= $esExtra ? 'text-warning-emphasis' : 'text-muted' ?>">
                                                        <?= $esExtra ? '<span class="badge badge-extra">EXTRA</span>' : 'Normal' ?>
                                                    </span>
                                                    <span class="small text-muted">
                                                        Disp: <?= count($dispSlot) ?>
                                                    </span>
                                                </div>

                                                <div class="input-group input-group-sm">
                                                    <select
                                                        class="form-select js-slot-select"
                                                        data-fecha="<?= $fecha ?>"
                                                        data-turno="<?= $turno ?>"
                                                        data-prev="<?= $pidAsignado ?? '' ?>"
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
            </div>

            <!-- CUADRO DE LOS 12 EFECTIVOS -->
            <div class="col-lg-4">
                <div class="sga-card p-3">
                    <h5 class="fw-bold mb-1">Cuadro de los 12 Efectivos</h5>
                    <p class="small text-muted mb-2">
                        Totales de la quincena actual y comparación con la quincena anterior (<code>resumen_quincena</code>).
                    </p>

                    <div class="table-responsive">
                        <table class="table table-sm table-striped align-middle small mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Efectivo</th>
                                    <th class="text-center">Disp</th>
                                    <th class="text-center">Norm</th>
                                    <th class="text-center">Ext</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Q.Ant</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cuadroEfectivos as $item): ?>
                                    <?php
                                    $p = $item['personal'];
                                    $esEnc = (int)$p->es_encargado === 1;
                                    $cupo = $p->cupo_quincena !== null ? (int)$p->cupo_quincena : null;
                                    ?>
                                    <tr class="<?= (int)$p->activo === 0 ? 'table-secondary text-muted' : '' ?>">
                                        <td>
                                            <div class="fw-semibold">
                                                <?= htmlspecialchars($p->nombre) ?>
                                                <?php if ($esEnc): ?>
                                                    <span class="badge text-bg-dark">Enc.</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($cupo !== null): ?>
                                                <div class="text-muted" style="font-size: 0.72rem;">Cupo objetivo: <?= $cupo ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center text-muted"><?= $item['disponibles'] ?></td>
                                        <td class="text-center"><?= $item['normales'] ?></td>
                                        <td class="text-center fw-semibold text-warning-emphasis"><?= $item['extras'] ?></td>
                                        <td class="text-center">
                                            <?php if ($cupo !== null): ?>
                                                <span class="badge <?= $item['total'] >= $cupo ? 'text-bg-success' : 'text-bg-warning text-dark' ?>">
                                                    <?= $item['total'] ?>/<?= $cupo ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge text-bg-primary"><?= $item['total'] ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center text-muted" title="Turnos (Extras) quincena anterior">
                                            <?= $item['prev_total'] ?> <span style="font-size:0.7rem;">(<?= $item['prev_extras'] ?>e)</span>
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

    <script>
        (function () {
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
