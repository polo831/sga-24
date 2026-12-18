<!DOCTYPE html>
<html lang="es">
<head>
    <?= $head ?>
</head>
<body>
    <?= $topbar ?>

    <?php
    $qs = '?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
    $destinoAction = 'home';
    ?>

    <div class="container-fluid px-3 px-lg-4 py-4">
        <?php require APP_PATH . 'views/inc/selector_periodo.php'; ?>

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="sga-card p-3 h-100">
                    <div class="text-muted small text-uppercase fw-semibold">Dotación Activa</div>
                    <div class="fs-2 fw-bold mt-1"><?= count($personal) ?> <span class="fs-6 fw-normal text-muted">efectivos</span></div>
                    <div class="small text-muted">Servicio continuo 24 hs (M / T / N)</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="sga-card p-3 h-100">
                    <div class="text-muted small text-uppercase fw-semibold">Disponibilidades Cargadas</div>
                    <div class="fs-2 fw-bold mt-1"><?= (int)($dispMapas['total_registros'] ?? 0) ?> <span class="fs-6 fw-normal text-muted">turnos ofrecidos</span></div>
                    <div class="small text-muted"><?= count($dispMapas['conteo_por_personal'] ?? []) ?> efectivos con carga en esta quincena</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="sga-card p-3 h-100">
                    <div class="text-muted small text-uppercase fw-semibold">Cobertura de Grilla</div>
                    <div class="fs-2 fw-bold mt-1"><?= $cubiertos ?> / <?= $totalSlots ?></div>
                    <div class="small <?= ($totalSlots - $cubiertos) > 0 ? 'text-danger fw-semibold' : 'text-success fw-semibold' ?>">
                        <?= $totalSlots - $cubiertos ?> hueco(s) sin cubrir
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="sga-card p-3 h-100">
                    <div class="text-muted small text-uppercase fw-semibold">Cupo Encargado</div>
                    <div class="fs-2 fw-bold mt-1"><?= $encargadoTurnos ?> / 8</div>
                    <div class="small text-muted"><?= count($feriados) ?> feriado(s) en la quincena</div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="sga-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge text-bg-primary mb-2">Paso 1</span>
                        <h5 class="fw-bold">Carga Rápida (WhatsApp)</h5>
                        <p class="text-muted small">
                            Pegá los mensajes de WhatsApp (<code>Apellido: 1M 1T, 4N, 12M</code>), ajustá la matriz manual, editá los 12 nombres o cargá feriados.
                        </p>
                    </div>
                    <a href="<?= $ruta ?>carga<?= $qs ?>" class="btn btn-primary w-100">Ir a Carga Rápida</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sga-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge text-bg-warning mb-2">Paso 2</span>
                        <h5 class="fw-bold">Reparto y Grilla Manual</h5>
                        <p class="text-muted small">
                            Ejecutá el reparto automático (cupo 8 encargado, cuellos de botella, descansos <code>N->M</code>, equidad, extras y compensación) y editá/bloqueá turnos.
                        </p>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="<?= $ruta ?>grilla<?= $qs ?>" class="btn btn-outline-primary">Abrir Grilla</a>
                        <form method="POST" action="<?= $ruta ?>reparto/ejecutar">
                            <input type="hidden" name="anio" value="<?= $periodo['anio'] ?>">
                            <input type="hidden" name="mes" value="<?= $periodo['mes'] ?>">
                            <input type="hidden" name="quincena" value="<?= $periodo['quincena'] ?>">
                            <button type="submit" class="btn btn-warning w-100 fw-semibold">Ejecutar Reparto Ahora</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sga-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge text-bg-success mb-2">Paso 3</span>
                        <h5 class="fw-bold">Exportar Imagen WhatsApp</h5>
                        <p class="text-muted small">
                            Generá la imagen PNG/JPG con la grilla completa, turnos extras resaltados, cuadro de los 12 efectivos y fecha de cobro lista para el grupo.
                        </p>
                    </div>
                    <a href="<?= $ruta ?>imagen/exportar<?= $qs ?>" class="btn btn-success w-100">Exportar Imagen</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
