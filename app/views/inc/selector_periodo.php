<?php
/**
 * Selector reutilizable de Año / Mes / Quincena.
 * Espera $ruta, $periodo y $destinoAction (ej. 'carga', 'grilla', 'imagen/exportar').
 */
$prev = $periodo['anterior'];
$next = $periodo['siguiente'];
$qsPrev = '?anio=' . $prev['anio'] . '&mes=' . $prev['mes'] . '&quincena=' . $prev['quincena'];
$qsNext = '?anio=' . $next['anio'] . '&mes=' . $next['mes'] . '&quincena=' . $next['quincena'];
$meses = \app\models\AsignacionModel::MESES_ES;
$anioBase = (int)date('Y');
?>
<div class="sga-card p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <a class="btn btn-outline-secondary btn-sm" href="<?= $ruta . $destinoAction . $qsPrev ?>">&laquo; Quincena anterior</a>
            <form method="GET" action="<?= $ruta . $destinoAction ?>" class="d-flex flex-wrap align-items-center gap-2">
                <select name="quincena" class="form-select form-select-sm w-auto">
                    <option value="1" <?= $periodo['quincena'] === 1 ? 'selected' : '' ?>>Q1 (1 al 15)</option>
                    <option value="2" <?= $periodo['quincena'] === 2 ? 'selected' : '' ?>>Q2 (16 al fin)</option>
                </select>
                <select name="mes" class="form-select form-select-sm w-auto">
                    <?php foreach ($meses as $numMes => $nombreMes): ?>
                        <option value="<?= $numMes ?>" <?= $periodo['mes'] === $numMes ? 'selected' : '' ?>><?= $nombreMes ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="anio" class="form-select form-select-sm w-auto">
                    <?php for ($y = $anioBase - 1; $y <= $anioBase + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $periodo['anio'] === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Ir</button>
            </form>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $ruta . $destinoAction . $qsNext ?>">Quincena siguiente &raquo;</a>
        </div>
        <div class="text-end small">
            <span class="fw-semibold text-dark"><?= htmlspecialchars($periodo['etiqueta']) ?></span>
            <span class="ms-2 badge text-bg-success">Cobro: <?= htmlspecialchars($periodo['cobro_texto']) ?></span>
        </div>
    </div>
</div>
