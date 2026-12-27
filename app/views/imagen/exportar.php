<!DOCTYPE html>
<html lang="es">
<head>
    <?= $head ?>
    <style>
        .canvas-preview-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            background: #e2e8f0;
            padding: 18px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            text-align: center;
        }
        #canvasSga24 {
            max-width: 100%;
            min-width: 680px;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.18);
            background: #ffffff;
        }
        @media (min-width: 992px) {
            #canvasSga24 {
                min-width: 0;
            }
        }
    </style>
</head>
<body>
    <?= $topbar ?>

    <?php
    $qs = '?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
    $destinoAction = 'imagen/exportar';
    ?>

    <div class="container-fluid px-3 px-lg-4 py-4">
        <?php require APP_PATH . 'views/inc/selector_periodo.php'; ?>

        <div class="sga-card p-3 p-lg-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="fw-bold mb-1">Exportar Planilla para WhatsApp</h5>
                    <div class="small text-muted">
                        Imagen generada en alta definición lista para enviar al grupo de WhatsApp.
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="<?= $ruta ?>grilla<?= $qs ?>" class="btn btn-outline-secondary btn-sm">&laquo; Volver a Grilla</a>
                    <span class="vr d-none d-sm-inline mx-1"></span>
                    <button type="button" id="btnDescargarPng" class="btn btn-success btn-sm fw-semibold px-3">Descargar PNG</button>
                    <button type="button" id="btnDescargarJpg" class="btn btn-primary btn-sm fw-semibold px-3">Descargar JPG</button>
                    <button type="button" id="btnCopiarImagen" class="btn btn-dark btn-sm fw-semibold px-3">Copiar al Portapapeles</button>
                    <?php if ($gdDisponible): ?>
                        <a href="<?= $ruta ?>imagen/descargarGd<?= $qs ?>" class="btn btn-outline-success btn-sm">PNG Server (GD)</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="canvas-preview-wrap">
            <canvas id="canvasSga24"></canvas>
        </div>
    </div>

    <script>
        (function () {
            const datos = <?= $exportJson ?>;
            const canvas = document.getElementById('canvasSga24');
            const ctx = canvas.getContext('2d');

            const W = 1140;
            const pad = 32;
            const headerH = 116;
            const rowH = 42;
            const colFechaW = 180;
            const colTurnoW = (W - pad * 2 - colFechaW) / 3;

            const rows = datos.filas || [];
            const cuadro = datos.cuadro || [];
            const cuadroCols = 2;
            const cuadroFilas = Math.ceil(cuadro.length / cuadroCols);
            const cuadroRowH = 38;

            const table1Top = headerH + 24;
            const table1H = 46 + rows.length * rowH;
            const summaryTitleTop = table1Top + table1H + 38;
            const summaryTop = summaryTitleTop + 26;
            const H = summaryTop + cuadroFilas * cuadroRowH + 48;

            canvas.width = W;
            canvas.height = H;

            // Fondo general
            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(0, 0, W, H);

            // Cabecera
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(0, 0, W, headerH);
            ctx.fillStyle = '#f59e0b';
            ctx.fillRect(0, headerH - 5, W, 5);

            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 28px "Segoe UI", Arial, sans-serif';
            ctx.fillText(datos.titulo, pad, 42);

            ctx.font = '600 19px "Segoe UI", Arial, sans-serif';
            ctx.fillStyle = '#e2e8f0';
            ctx.fillText(datos.subtitulo, pad, 72);

            ctx.font = 'bold 16px "Segoe UI", Arial, sans-serif';
            ctx.fillStyle = '#fbbf24';
            ctx.fillText(datos.cobro + '  |  Turnos: M (06-14) · T (14-22) · N (22-06)  |  ★ = Extra', pad, 98);

            // Encabezado de tabla principal con acento por turno
            const headers = [
                { text: 'DÍA / FECHA', x: pad, w: colFechaW, accent: null },
                { text: 'M · MAÑANA (06-14)', x: pad + colFechaW, w: colTurnoW, accent: '#38bdf8' },
                { text: 'T · TARDE (14-22)', x: pad + colFechaW + colTurnoW, w: colTurnoW, accent: '#2dd4bf' },
                { text: 'N · NOCHE (22-06)', x: pad + colFechaW + colTurnoW * 2, w: colTurnoW, accent: '#818cf8' }
            ];

            ctx.fillStyle = '#1e293b';
            ctx.fillRect(pad, table1Top, W - pad * 2, 46);
            headers.forEach(h => {
                if (h.accent) {
                    ctx.fillStyle = h.accent;
                    ctx.fillRect(h.x, table1Top, h.w, 4);
                }
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 15px "Segoe UI", Arial, sans-serif';
                ctx.fillText(h.text, h.x + 14, table1Top + 29);
            });

            // Filas diarias
            let y = table1Top + 46;
            rows.forEach((fila, idx) => {
                const bgRow = idx % 2 === 0 ? '#ffffff' : '#f1f5f9';
                ctx.fillStyle = bgRow;
                ctx.fillRect(pad, y, W - pad * 2, rowH);

                // Celda Fecha
                if (fila.es_feriado) {
                    ctx.fillStyle = '#fef3c7';
                    ctx.fillRect(pad, y, colFechaW, rowH);
                } else if (fila.es_finde) {
                    ctx.fillStyle = '#e2e8f0';
                    ctx.fillRect(pad, y, colFechaW, rowH);
                }

                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = 1;
                ctx.strokeRect(pad, y, colFechaW, rowH);

                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 15px "Segoe UI", Arial, sans-serif';
                ctx.fillText(fila.fecha_corta, pad + 12, y + 26);

                ['M', 'T', 'N'].forEach((t, tIdx) => {
                    const c = fila.turnos[t];
                    const x = pad + colFechaW + tIdx * colTurnoW;

                    if (c.hueco) {
                        ctx.fillStyle = '#fee2e2';
                        ctx.fillRect(x, y, colTurnoW, rowH);
                        ctx.fillStyle = '#ef4444';
                        ctx.fillRect(x, y, 4, rowH);
                    } else if (c.es_extra) {
                        ctx.fillStyle = '#fffbeb';
                        ctx.fillRect(x, y, colTurnoW, rowH);
                        ctx.fillStyle = '#f59e0b';
                        ctx.fillRect(x, y, 4, rowH);
                    }
                    ctx.strokeStyle = '#cbd5e1';
                    ctx.strokeRect(x, y, colTurnoW, rowH);

                    ctx.font = c.hueco || c.es_encargado ? 'bold 15px "Segoe UI", Arial, sans-serif' : '500 15px "Segoe UI", Arial, sans-serif';
                    ctx.fillStyle = c.hueco ? '#b91c1c' : (c.es_extra ? '#92400e' : '#0f172a');

                    let label = c.hueco ? 'SIN CUBRIR' : c.nombre;
                    if (c.es_extra && !c.hueco) {
                        label += ' ★';
                    }
                    ctx.fillText(label.slice(0, 30), x + 14, y + 26);
                });

                y += rowH;
            });

            // Resumen de los 12 efectivos
            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 17px "Segoe UI", Arial, sans-serif';
            ctx.fillText('RESUMEN DE TURNOS POR EFECTIVO', pad, summaryTitleTop);

            const boxW = (W - pad * 2 - 20) / 2;
            cuadro.forEach((item, i) => {
                const col = i < cuadroFilas ? 0 : 1;
                const row = i < cuadroFilas ? i : i - cuadroFilas;
                const bx = pad + col * (boxW + 20);
                const by = summaryTop + row * cuadroRowH;

                ctx.fillStyle = item.es_encargado ? '#eff6ff' : '#ffffff';
                ctx.fillRect(bx, by, boxW, cuadroRowH - 6);
                ctx.strokeStyle = item.es_encargado ? '#3b82f6' : '#cbd5e1';
                ctx.strokeRect(bx, by, boxW, cuadroRowH - 6);

                ctx.fillStyle = '#0f172a';
                ctx.font = item.es_encargado ? 'bold 14px "Segoe UI", Arial, sans-serif' : '600 14px "Segoe UI", Arial, sans-serif';
                ctx.fillText(item.nombre.slice(0, 28), bx + 12, by + 21);

                ctx.font = '600 13px "Segoe UI", Arial, sans-serif';
                ctx.fillStyle = '#475569';
                const stats = 'Norm: ' + item.normales + '   |   Ext: ' + item.extras + '   |   Total: ' + item.total;
                ctx.fillText(stats, bx + boxW - 230, by + 21);
            });

            ctx.fillStyle = '#64748b';
            ctx.font = '12px "Segoe UI", Arial, sans-serif';
            ctx.fillText('Generado por SGA-24 · Sistema de Servicio Adicional', pad, H - 14);

            function descargar(mime, ext) {
                const link = document.createElement('a');
                link.download = datos.archivo_base + '.' + ext;
                link.href = canvas.toDataURL(mime, 0.95);
                link.click();
            }

            document.getElementById('btnDescargarPng').addEventListener('click', () => descargar('image/png', 'png'));
            document.getElementById('btnDescargarJpg').addEventListener('click', () => descargar('image/jpeg', 'jpg'));

            document.getElementById('btnCopiarImagen').addEventListener('click', async function () {
                const btn = this;
                if (!navigator.clipboard || !window.ClipboardItem) {
                    alert('Tu navegador no permite copiar imágenes directamente desde este contexto. Usá "Descargar PNG".');
                    return;
                }
                canvas.toBlob(async (blob) => {
                    try {
                        await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                        const orig = btn.textContent;
                        btn.textContent = '¡Imagen copiada!';
                        setTimeout(() => btn.textContent = orig, 2000);
                    } catch (e) {
                        alert('No se pudo copiar al portapapeles (requiere HTTPS o localhost). Usá "Descargar PNG".');
                    }
                }, 'image/png');
            });
        })();
    </script>
</body>
</html>
