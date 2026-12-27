<?php

namespace app\controllers;

use \Controller;
use \Response;
use \DataBase;
use app\models\AsignacionModel;
use app\models\DisponibilidadModel;
use app\models\FeriadoModel;
use app\models\PersonalModel;

class CargaController extends Controller
{
    public function __construct()
    {
        self::$sessionStatus = SessionController::sessionVerificacion();
    }

    /**
     * Pantalla principal de carga rápida (parser WhatsApp + matriz manual + personal + feriados).
     */
    public function actionIndex($var = null)
    {
        static::path();
        $periodo = $this->resolverPeriodoRequest();

        $personal = PersonalModel::obtenerTodos(false);
        $activos = array_values(array_filter($personal, fn($p) => (int)$p->activo === 1));
        $dispMapas = DisponibilidadModel::obtenerMapasQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        $feriadosRango = FeriadoModel::obtenerMapaPorRango($periodo['fecha_inicio'], $periodo['fecha_fin']);
        $todosFeriados = FeriadoModel::obtenerTodos();

        $feedback = $_SESSION['sga_carga_feedback'] ?? null;
        unset($_SESSION['sga_carga_feedback']);

        $preview = $_SESSION['sga_carga_preview'] ?? null;
        $textoPrevio = $_SESSION['sga_carga_texto'] ?? '';
        $guardadosPids = $_SESSION['sga_carga_guardados_pids'] ?? [];
        unset($_SESSION['sga_carga_preview'], $_SESSION['sga_carga_texto'], $_SESSION['sga_carga_guardados_pids']);

        Response::render($this->viewDir(__NAMESPACE__), 'carga_rapida', [
            'head'          => SiteController::head(),
            'topbar'        => SiteController::topbar($periodo),
            'ruta'          => self::$path,
            'periodo'       => $periodo,
            'personal'      => $personal,
            'activos'       => $activos,
            'dispMapas'     => $dispMapas,
            'feriadosRango' => $feriadosRango,
            'todosFeriados' => $todosFeriados,
            'feedback'      => $feedback,
            'preview'       => $preview,
            'textoPrevio'   => $textoPrevio,
            'guardadosPids' => $guardadosPids,
        ]);
    }

    /**
     * Parsea texto pegado desde WhatsApp y opcionalmente guarda en disponibilidad.
     */
    public function actionParsear()
    {
        static::path();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir('carga');
        }

        $periodo = $this->resolverPeriodoRequest();
        $texto = (string)($_POST['texto_whatsapp'] ?? '');
        $accion = ($_POST['accion'] ?? 'preview') === 'guardar' ? 'guardar' : 'preview';
        $reemplazar = !isset($_POST['modo_carga']) || $_POST['modo_carga'] !== 'sumar';

        $activos = PersonalModel::obtenerTodos(true);
        $resultado = self::parsearTextoWhatsapp($texto, $periodo, $activos);

        if ($accion === 'guardar') {
            if (empty($resultado['slots_por_personal'])) {
                $_SESSION['sga_carga_feedback'] = [
                    'tipo'    => 'warning',
                    'mensaje' => 'No se encontraron turnos válidos para guardar en la quincena seleccionada.',
                ];
                $_SESSION['sga_carga_preview'] = $resultado;
                $_SESSION['sga_carga_texto'] = $texto;
            } else {
                $ok = DisponibilidadModel::guardarLote(
                    $periodo['anio'],
                    $periodo['mes'],
                    $periodo['quincena'],
                    $resultado['slots_por_personal'],
                    $reemplazar
                );

                if ($ok) {
                    $cantEfectivos = count($resultado['slots_por_personal']);
                    $cantSlots = $resultado['total_slots_validos'];
                    $modoTxt = $reemplazar ? 'reemplazando la disponibilidad previa de esos efectivos' : 'sumando a la disponibilidad previa';
                    $_SESSION['sga_carga_feedback'] = [
                        'tipo'    => 'success',
                        'mensaje' => "Disponibilidad guardada: {$cantSlots} par(es) exacto(s) (fecha, turno) para {$cantEfectivos} efectivo(s) ({$modoTxt}).",
                    ];
                    $_SESSION['sga_carga_guardados_pids'] = array_map('intval', array_keys($resultado['slots_por_personal']));
                    if (!empty($resultado['errores']) || !empty($resultado['advertencias'])) {
                        $_SESSION['sga_carga_preview'] = $resultado;
                    }
                } else {
                    $_SESSION['sga_carga_feedback'] = [
                        'tipo'    => 'danger',
                        'mensaje' => 'Error al guardar la disponibilidad en la base de datos.',
                    ];
                    $_SESSION['sga_carga_preview'] = $resultado;
                    $_SESSION['sga_carga_texto'] = $texto;
                }
            }
        } else {
            $_SESSION['sga_carga_preview'] = $resultado;
            $_SESSION['sga_carga_texto'] = $texto;
        }

        $this->redirigir('carga', $periodo);
    }

    /**
     * Alterna un casillero individual de disponibilidad vía AJAX.
     */
    public function actionToggle()
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
            return;
        }

        $personalId = (int)($_POST['personal_id'] ?? 0);
        $fecha = trim((string)($_POST['fecha'] ?? ''));
        $turno = strtoupper(trim((string)($_POST['turno'] ?? '')));
        $disponible = ((int)($_POST['disponible'] ?? 0)) === 1;
        $anio = (int)($_POST['anio'] ?? 0);
        $mes = (int)($_POST['mes'] ?? 0);
        $quincena = (int)($_POST['quincena'] ?? 0);

        if ($personalId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !in_array($turno, AsignacionModel::TURNOS, true)) {
            echo json_encode(['ok' => false, 'error' => 'Parámetros inválidos']);
            return;
        }

        $periodo = AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);
        if (!in_array($fecha, $periodo['fechas'], true)) {
            echo json_encode(['ok' => false, 'error' => 'La fecha no pertenece a la quincena activa']);
            return;
        }

        $ok = DisponibilidadModel::toggleSlot(
            $personalId,
            $periodo['anio'],
            $periodo['mes'],
            $periodo['quincena'],
            $fecha,
            $turno,
            $disponible
        );

        if (!$ok) {
            echo json_encode(['ok' => false, 'error' => 'No se pudo actualizar la disponibilidad.']);
            return;
        }

        $dispMapas = DisponibilidadModel::obtenerMapasQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        echo json_encode([
            'ok'              => true,
            'personal_id'     => $personalId,
            'slots_personal'  => $dispMapas['slots_por_personal'][$personalId] ?? [],
            'count_personal'  => $dispMapas['conteo_por_personal'][$personalId] ?? 0,
            'total_registros' => $dispMapas['total_registros'] ?? 0,
        ]);
    }

    /**
     * Limpia toda la disponibilidad de la quincena actual.
     */
    public function actionLimpiar()
    {
        static::path();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $periodo = $this->resolverPeriodoRequest();
            DisponibilidadModel::limpiarQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
            $_SESSION['sga_carga_feedback'] = [
                'tipo'    => 'info',
                'mensaje' => 'Se vació toda la disponibilidad de la quincena seleccionada.',
            ];
            $this->redirigir('carga', $periodo);
        }
        $this->redirigir('carga');
    }

    /**
     * Actualiza los nombres, legajos y configuración de los 12 efectivos.
     */
    public function actionGuardarPersonal()
    {
        static::path();
        $periodo = $this->resolverPeriodoRequest();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['personal']) && is_array($_POST['personal'])) {
            $actualizados = 0;
            foreach ($_POST['personal'] as $id => $datos) {
                $pid = (int)$id;
                $nombre = trim((string)($datos['nombre'] ?? ''));
                if ($pid <= 0 || $nombre === '') {
                    continue;
                }
                $legajo = trim((string)($datos['legajo'] ?? ''));
                $esEncargado = isset($datos['es_encargado']) ? 1 : 0;
                $cupoRaw = trim((string)($datos['cupo_quincena'] ?? ''));
                $cupo = ($cupoRaw !== '' && is_numeric($cupoRaw)) ? max(0, (int)$cupoRaw) : null;
                $priorizaExtra = isset($datos['prioriza_extra']) ? 1 : 0;
                $activo = isset($datos['activo']) ? 1 : 0;

                if (PersonalModel::actualizar($pid, $legajo, $nombre, $esEncargado, $cupo, $priorizaExtra, $activo)) {
                    $actualizados++;
                }
            }
            $_SESSION['sga_carga_feedback'] = [
                'tipo'    => 'success',
                'mensaje' => "Se actualizó la nómina de personal ({$actualizados} registro(s)).",
            ];
        }

        $this->redirigir('carga', $periodo, '#tab-personal');
    }

    /**
     * Agrega o actualiza un feriado y sincroniza es_extra en asignaciones de esa fecha.
     */
    public function actionGuardarFeriado()
    {
        static::path();
        $periodo = $this->resolverPeriodoRequest();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fecha = trim((string)($_POST['fecha_feriado'] ?? ''));
            $descripcion = trim((string)($_POST['descripcion_feriado'] ?? ''));

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) && $descripcion !== '') {
                FeriadoModel::guardar($fecha, $descripcion);
                DataBase::execute(
                    "UPDATE asignaciones SET es_extra = 1 WHERE fecha = :fecha",
                    [':fecha' => $fecha]
                );
                $_SESSION['sga_carga_feedback'] = [
                    'tipo'    => 'success',
                    'mensaje' => "Feriado guardado: " . date('d/m/Y', strtotime($fecha)) . " ({$descripcion}).",
                ];
            } else {
                $_SESSION['sga_carga_feedback'] = [
                    'tipo'    => 'warning',
                    'mensaje' => 'Indicá una fecha válida y una descripción para el feriado.',
                ];
            }
        }

        $this->redirigir('carga', $periodo, '#tab-feriados');
    }

    /**
     * Elimina un feriado y recalcula es_extra en asignaciones de esa fecha.
     */
    public function actionEliminarFeriado()
    {
        static::path();
        $periodo = $this->resolverPeriodoRequest();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fecha = trim((string)($_POST['fecha_feriado'] ?? ''));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                FeriadoModel::eliminar($fecha);
                foreach (AsignacionModel::TURNOS as $turno) {
                    $extra = AsignacionModel::esTurnoExtra($fecha, $turno, []);
                    DataBase::execute(
                        "UPDATE asignaciones SET es_extra = :extra WHERE fecha = :fecha AND turno = :turno",
                        [':extra' => $extra, ':fecha' => $fecha, ':turno' => $turno]
                    );
                }
                $_SESSION['sga_carga_feedback'] = [
                    'tipo'    => 'info',
                    'mensaje' => "Feriado eliminado (" . date('d/m/Y', strtotime($fecha)) . ").",
                ];
            }
        }

        $this->redirigir('carga', $periodo, '#tab-feriados');
    }

    /**
     * Parser de mensajes de WhatsApp con disponibilidad exacta (fecha, turno M/T/N).
     * Nunca expande un pedido a otros días ni a otros turnos.
     * Soporta formatos como:
     *   Apellido: 1M 1T, 4N, 12M
     *   [14:20, 18/12/2026] Gonzalez: 1M/T, 3-5N, 10 M T
     *   002 - Perez: 16/12 M, 18/12/2026 N, 2026-12-20 T
     */
    public static function parsearTextoWhatsapp(string $texto, array $periodo, array $efectivosActivos): array
    {
        $lineas = preg_split('/\r\n|\r|\n/', $texto) ?: [];
        $diaInicio = (int)$periodo['dia_inicio'];
        $diaFin = (int)$periodo['dia_fin'];
        $anio = (int)$periodo['anio'];
        $mes = (int)$periodo['mes'];
        $fechasValidas = array_flip($periodo['fechas'] ?? []);

        $matches = [];
        $slotsPorPersonal = [];
        $errores = [];
        $advertencias = [];
        $totalSlotsValidos = 0;

        foreach ($lineas as $idx => $rawLine) {
            $numLinea = $idx + 1;
            $linea = trim($rawLine);
            if ($linea === '') {
                continue;
            }

            // Quitar prefijo de timestamp copiado desde WhatsApp Web/App
            $linea = preg_replace('/^\[[^\]]+\]\s*/u', '', $linea);
            $linea = preg_replace('/^\d{1,2}\/\d{1,2}\/\d{2,4},?\s+\d{1,2}:\d{2}(?:\s*[ap]\.?\s*m\.?)?\s*-\s*/iu', '', $linea);
            $linea = trim($linea);

            $identificador = '';
            $cuerpo = '';

            if (strpos($linea, ':') !== false) {
                [$identificador, $cuerpo] = explode(':', $linea, 2);
            } elseif (preg_match('/^([A-Za-zÁÉÍÓÚáéíóúÑñ0-9\s\.\-]+?)\s+(\d{1,4}(?:[\/\-]\d{1,2}(?:[\/\-]\d{2,4})?)?\s*[MTN].*)$/iu', $linea, $m)) {
                $identificador = $m[1];
                $cuerpo = $m[2];
            } else {
                $errores[] = "Línea {$numLinea}: formato no reconocido (falta ':') -> \"{$rawLine}\"";
                continue;
            }

            $identificador = trim($identificador);
            $cuerpo = trim($cuerpo);

            $busqueda = PersonalModel::buscarPorIdentificador($identificador, $efectivosActivos);
            if ($busqueda['match'] === null) {
                if ($busqueda['ambiguo']) {
                    $nombres = array_map(fn($p) => $p->nombre, $busqueda['candidatos']);
                    $errores[] = "Línea {$numLinea}: \"{$identificador}\" es ambiguo (" . implode(', ', $nombres) . ").";
                } else {
                    $errores[] = "Línea {$numLinea}: no se encontró ningún efectivo activo para \"{$identificador}\".";
                }
                continue;
            }

            $efectivo = $busqueda['match'];
            $pid = (int)$efectivo->id;

            if ($cuerpo === '') {
                $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): no indicó turnos.";
                continue;
            }

            // Normalizar conectores explícitos y espacios entre fecha/día y turno(s):
            // "1 al 3 N" -> "1-3N", "1 M / T" -> "1MT", "10 M T" -> "10MT", "16/12 M" -> "16/12M"
            $cuerpoNorm = preg_replace('/\b(\d{1,2})\s+al\s+(\d{1,2})\b/iu', '$1-$2', $cuerpo);
            $cuerpoNorm = preg_replace('/([MTN])\s*\/\s*([MTN])/iu', '$1$2', $cuerpoNorm);
            $cuerpoNorm = preg_replace('/([MTN])\s*\/\s*([MTN])/iu', '$1$2', $cuerpoNorm);
            while (preg_match('/(\d[MTN]*)\s+([MTN]+)\b/iu', $cuerpoNorm)) {
                $cuerpoNorm = preg_replace('/(\d[MTN]*)\s+([MTN]+)\b/iu', '$1$2', $cuerpoNorm);
            }

            $tokens = preg_split('/[\s,;]+|\by\b/iu', $cuerpoNorm, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            $diasPendientes = [];
            $paresParseados = [];

            foreach ($tokens as $token) {
                $token = strtoupper(trim($token));
                if ($token === '') {
                    continue;
                }

                // Caso 0a: Fecha ISO exacta con turnos -> ej. "2026-12-16M" o "2026-12-16MT"
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})([MTN]+)$/', $token, $m)) {
                    $yTok = (int)$m[1];
                    $mTok = (int)$m[2];
                    $dTok = (int)$m[3];
                    $letras = str_split($m[4]);
                    if ($yTok !== $anio || $mTok !== $mes || !checkdate($mTok, $dTok, $yTok)) {
                        $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): fecha \"{$token}\" fuera del período de esta quincena.";
                        continue;
                    }
                    $dias = array_merge($diasPendientes, [$dTok]);
                    $diasPendientes = [];
                    foreach ($dias as $diaItem) {
                        foreach ($letras as $t) {
                            $paresParseados[] = [$diaItem, $t];
                        }
                    }
                    continue;
                }

                // Caso 0b: Fecha dd/mm o dd/mm/yyyy con turnos -> ej. "16/12M", "16/12/2026TN"
                if (preg_match('/^(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?([MTN]+)$/', $token, $m)) {
                    $dTok = (int)$m[1];
                    $mTok = (int)$m[2];
                    $yTok = isset($m[3]) && $m[3] !== ''
                        ? (strlen($m[3]) === 2 ? 2000 + (int)$m[3] : (int)$m[3])
                        : $anio;
                    $letras = str_split($m[4]);
                    if ($yTok !== $anio || $mTok !== $mes || !checkdate($mTok, $dTok, $yTok)) {
                        $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): fecha \"{$token}\" fuera del período de esta quincena.";
                        continue;
                    }
                    $dias = array_merge($diasPendientes, [$dTok]);
                    $diasPendientes = [];
                    foreach ($dias as $diaItem) {
                        foreach ($letras as $t) {
                            $paresParseados[] = [$diaItem, $t];
                        }
                    }
                    continue;
                }

                // Caso 0c: Fecha dd/mm o dd/mm/yyyy sin turnos aún -> ej. "16/12" en "16/12, 18/12 N"
                if (preg_match('/^(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?$/', $token, $m)) {
                    $dTok = (int)$m[1];
                    $mTok = (int)$m[2];
                    $yTok = isset($m[3]) && $m[3] !== ''
                        ? (strlen($m[3]) === 2 ? 2000 + (int)$m[3] : (int)$m[3])
                        : $anio;
                    if ($yTok !== $anio || $mTok !== $mes || !checkdate($mTok, $dTok, $yTok)) {
                        $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): fecha \"{$token}\" fuera del período de esta quincena.";
                        continue;
                    }
                    $diasPendientes[] = $dTok;
                    continue;
                }

                // Caso A: Rango ascendente de días con turnos -> ej. "1-4N" o "1-4MT"
                if (preg_match('/^(\d{1,2})-(\d{1,2})([MTN]+)$/', $token, $m)) {
                    $d1 = (int)$m[1];
                    $d2 = (int)$m[2];
                    $letras = str_split($m[3]);
                    if ($d1 > $d2) {
                        $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): rango inválido \"{$token}\" (orden invertido, no se expande).";
                        continue;
                    }
                    $dias = array_merge($diasPendientes, range($d1, $d2));
                    $diasPendientes = [];
                    foreach ($dias as $d) {
                        foreach ($letras as $t) {
                            $paresParseados[] = [$d, $t];
                        }
                    }
                    continue;
                }

                // Caso B: Rango ascendente de días sin turnos aún -> ej. "1-4"
                if (preg_match('/^(\d{1,2})-(\d{1,2})$/', $token, $m)) {
                    $d1 = (int)$m[1];
                    $d2 = (int)$m[2];
                    if ($d1 > $d2) {
                        $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): rango inválido \"{$token}\" (orden invertido, no se expande).";
                        continue;
                    }
                    $diasPendientes = array_merge($diasPendientes, range($d1, $d2));
                    continue;
                }

                // Caso C: Día con uno o varios turnos -> ej. "1M", "12MT", "4N"
                if (preg_match('/^(\d{1,2})([MTN]+)$/', $token, $m)) {
                    $d = (int)$m[1];
                    $letras = str_split($m[2]);
                    $dias = array_merge($diasPendientes, [$d]);
                    $diasPendientes = [];
                    foreach ($dias as $diaItem) {
                        foreach ($letras as $t) {
                            $paresParseados[] = [$diaItem, $t];
                        }
                    }
                    continue;
                }

                // Caso D: Día solo -> ej. "1" en "1, 3 y 5 N" (sin turno nunca se guarda ni se expande)
                if (preg_match('/^(\d{1,2})$/', $token, $m)) {
                    $diasPendientes[] = (int)$m[1];
                    continue;
                }

                // Caso E: Turno(s) aplicables únicamente a días pendientes explícitos (sin día no se expande)
                if (preg_match('/^[MTN]+$/', $token)) {
                    if (!empty($diasPendientes)) {
                        $letras = str_split($token);
                        foreach ($diasPendientes as $diaItem) {
                            foreach ($letras as $t) {
                                $paresParseados[] = [$diaItem, $t];
                            }
                        }
                        $diasPendientes = [];
                    } else {
                        $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): turno \"{$token}\" sin número de día (no se expande).";
                    }
                    continue;
                }

                $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): token ignorado \"{$token}\".";
            }

            if (!empty($diasPendientes)) {
                $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): día(s) sin turno M/T/N (" . implode(', ', $diasPendientes) . ").";
            }

            if (!isset($slotsPorPersonal[$pid])) {
                $slotsPorPersonal[$pid] = [];
            }
            if (!isset($matches[$pid])) {
                $matches[$pid] = [
                    'efectivo' => $efectivo,
                    'slots'    => [],
                ];
            }

            $vistos = [];
            foreach ($slotsPorPersonal[$pid] as $sExistente) {
                $vistos[$sExistente['fecha'] . '|' . $sExistente['turno']] = true;
            }

            foreach ($paresParseados as [$dia, $turno]) {
                $turno = strtoupper((string)$turno);
                if (!in_array($turno, AsignacionModel::TURNOS, true)) {
                    continue;
                }
                if ($dia < $diaInicio || $dia > $diaFin || !checkdate($mes, $dia, $anio)) {
                    $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): día {$dia}{$turno} fuera del rango de esta quincena ({$diaInicio} al {$diaFin}).";
                    continue;
                }
                $fecha = sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
                if (!isset($fechasValidas[$fecha])) {
                    $advertencias[] = "Línea {$numLinea} ({$efectivo->nombre}): fecha {$fecha} {$turno} fuera de la quincena activa.";
                    continue;
                }
                $clave = $fecha . '|' . $turno;
                if (!isset($vistos[$clave])) {
                    $vistos[$clave] = true;
                    $slot = ['fecha' => $fecha, 'turno' => $turno, 'dia' => $dia];
                    $slotsPorPersonal[$pid][] = ['fecha' => $fecha, 'turno' => $turno];
                    $matches[$pid]['slots'][] = $slot;
                    $totalSlotsValidos++;
                }
            }
        }

        $ordenTurnos = ['M' => 1, 'T' => 2, 'N' => 3];
        $compararSlots = static function (array $a, array $b) use ($ordenTurnos): int {
            $cmp = strcmp($a['fecha'], $b['fecha']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return ($ordenTurnos[$a['turno']] ?? 9) <=> ($ordenTurnos[$b['turno']] ?? 9);
        };

        // Eliminar efectivos que quedaron sin slots válidos y ordenar sus pares exactos (fecha, turno)
        foreach ($slotsPorPersonal as $pid => $lista) {
            if (empty($lista)) {
                unset($slotsPorPersonal[$pid], $matches[$pid]);
            } else {
                usort($slotsPorPersonal[$pid], $compararSlots);
                usort($matches[$pid]['slots'], $compararSlots);
            }
        }

        return [
            'matches'             => array_values($matches),
            'slots_por_personal'  => $slotsPorPersonal,
            'errores'             => $errores,
            'advertencias'        => $advertencias,
            'total_slots_validos' => $totalSlotsValidos,
        ];
    }

    private function resolverPeriodoRequest(): array
    {
        $anio = isset($_REQUEST['anio']) ? (int)$_REQUEST['anio'] : null;
        $mes = isset($_REQUEST['mes']) ? (int)$_REQUEST['mes'] : null;
        $quincena = isset($_REQUEST['quincena']) ? (int)$_REQUEST['quincena'] : null;
        return AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);
    }

    private function redirigir(string $controlador, ?array $periodo = null, string $hash = ''): void
    {
        static::path();
        $url = self::$path . $controlador;
        if ($periodo !== null) {
            $url .= '?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
        }
        header('Location: ' . $url . $hash);
        exit();
    }
}
