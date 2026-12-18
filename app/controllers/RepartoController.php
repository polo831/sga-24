<?php

namespace app\controllers;

use \Controller;
use app\models\AsignacionModel;
use app\models\DisponibilidadModel;
use app\models\FeriadoModel;
use app\models\PersonalModel;
use app\models\ResumenQuincenaModel;

class RepartoController extends Controller
{
    public function __construct()
    {
        self::$sessionStatus = SessionController::sessionVerificacion();
    }

    public function actionIndex($var = null)
    {
        $this->actionEjecutar();
    }

    /**
     * Ejecuta el algoritmo de reparto para la quincena seleccionada y redirige a la grilla.
     */
    public function actionEjecutar()
    {
        static::path();
        $anio = isset($_REQUEST['anio']) ? (int)$_REQUEST['anio'] : null;
        $mes = isset($_REQUEST['mes']) ? (int)$_REQUEST['mes'] : null;
        $quincena = isset($_REQUEST['quincena']) ? (int)$_REQUEST['quincena'] : null;

        $periodo = AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);
        $personal = PersonalModel::obtenerTodos(true);
        $feriados = FeriadoModel::obtenerMapaPorRango($periodo['fecha_inicio'], $periodo['fecha_fin']);
        $dispMapas = DisponibilidadModel::obtenerMapasQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        $grillaActual = AsignacionModel::obtenerGrillaQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        $bordes = AsignacionModel::obtenerContextoBordes($periodo['fecha_inicio'], $periodo['fecha_fin']);
        $prev = $periodo['anterior'];
        $resumenPrevio = ResumenQuincenaModel::obtenerMapaPorQuincena($prev['anio'], $prev['mes'], $prev['quincena']);

        $resultado = self::calcularReparto(
            $periodo,
            $personal,
            $dispMapas,
            $feriados,
            $grillaActual,
            $bordes,
            $resumenPrevio
        );

        $guardado = AsignacionModel::guardarRepartoQuincena(
            $periodo['anio'],
            $periodo['mes'],
            $periodo['quincena'],
            $resultado['slots']
        );

        if ($guardado) {
            $stats = $resultado['estadisticas'];
            $tipo = $stats['huecos'] > 0 ? 'warning' : 'success';
            $msgEnc = $stats['encargado_objetivo'] !== null
                ? "Encargado: {$stats['encargado_asignados']}/{$stats['encargado_objetivo']} turnos."
                : '';
            $_SESSION['sga_grilla_feedback'] = [
                'tipo'    => $tipo,
                'mensaje' => "Reparto ejecutado: {$stats['cubiertos']}/{$stats['total_slots']} turnos cubiertos ({$stats['huecos']} hueco(s) sin cubrir). {$msgEnc}",
            ];
        } else {
            $_SESSION['sga_grilla_feedback'] = [
                'tipo'    => 'danger',
                'mensaje' => 'No se pudo guardar el reparto automático en la base de datos.',
            ];
        }

        $url = self::$path . 'grilla?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
        header('Location: ' . $url);
        exit();
    }

    /**
     * Algoritmo puro de reparto por quincena:
     * 1) Preserva asignaciones bloqueadas manualmente.
     * 2) Cubre cupo del encargado (ej. 8) priorizando extras sin romper descansos ni robar cuellos de botella innecesarios.
     * 3) Cubre el resto en orden MRV (cuellos de botella primero) equilibrando turnos, extras y compensación de quincena anterior.
     */
    public static function calcularReparto(
        array $periodo,
        array $personalActivo,
        array $dispMapas,
        array $feriadosMap,
        array $grillaActual,
        array $bordes,
        array $resumenPrevio
    ): array {
        $porSlotDisp = $dispMapas['por_slot'] ?? [];
        $conteoDisp = $dispMapas['conteo_por_personal'] ?? [];

        $personalById = [];
        $encargado = null;
        $turnosActuales = [];
        $extrasActuales = [];
        $prevTurnos = [];
        $prevExtras = [];

        foreach ($personalActivo as $p) {
            $pid = (int)$p->id;
            $personalById[$pid] = $p;
            $turnosActuales[$pid] = 0;
            $extrasActuales[$pid] = 0;
            $prevTurnos[$pid] = isset($resumenPrevio[$pid]) ? (int)$resumenPrevio[$pid]->total_turnos : 0;
            $prevExtras[$pid] = isset($resumenPrevio[$pid]) ? (int)$resumenPrevio[$pid]->total_extras : 0;
            if ((int)$p->es_encargado === 1 && $encargado === null) {
                $encargado = $p;
            }
        }

        // Mapa de descanso inicializado con bordes externos (día -1 turno N, día +1 turno M)
        $asignadoPorFecha = $bordes;
        $slots = []; // Clave "fecha|turno"

        foreach ($periodo['fechas'] as $fecha) {
            foreach (AsignacionModel::TURNOS as $turno) {
                $clave = $fecha . '|' . $turno;
                $esExtra = AsignacionModel::esTurnoExtra($fecha, $turno, $feriadosMap);
                $rowActual = $grillaActual[$fecha][$turno] ?? null;

                $bloqueado = $rowActual !== null && (int)$rowActual->bloqueado_manual === 1;
                $pidBloqueado = ($bloqueado && $rowActual->personal_id !== null) ? (int)$rowActual->personal_id : null;

                $slots[$clave] = [
                    'fecha'            => $fecha,
                    'turno'            => $turno,
                    'personal_id'      => $bloqueado ? $pidBloqueado : null,
                    'es_extra'         => $esExtra,
                    'bloqueado_manual' => $bloqueado ? 1 : 0,
                ];

                if ($bloqueado && $pidBloqueado !== null) {
                    $asignadoPorFecha[$fecha][$turno] = $pidBloqueado;
                    if (isset($turnosActuales[$pidBloqueado])) {
                        $turnosActuales[$pidBloqueado]++;
                        if ($esExtra === 1) {
                            $extrasActuales[$pidBloqueado]++;
                        }
                    }
                } else {
                    $asignadoPorFecha[$fecha][$turno] = null;
                }
            }
        }

        // FASE A: Cupo del Encargado (ej. 8 turnos, priorizando extras sin romper descansos)
        if ($encargado !== null) {
            $encId = (int)$encargado->id;
            $cupoEnc = $encargado->cupo_quincena !== null ? (int)$encargado->cupo_quincena : 8;
            $priorizaExtra = (int)$encargado->prioriza_extra === 1;

            while ($turnosActuales[$encId] < $cupoEnc) {
                $candidatosSlotEnc = [];

                foreach ($slots as $clave => $slot) {
                    if ($slot['bloqueado_manual'] === 1 || $slot['personal_id'] !== null) {
                        continue;
                    }
                    $disponibles = $porSlotDisp[$slot['fecha']][$slot['turno']] ?? [];
                    if (!in_array($encId, $disponibles, true)) {
                        continue;
                    }

                    $checkEnc = AsignacionModel::validarDescanso($asignadoPorFecha, $encId, $slot['fecha'], $slot['turno']);
                    if (!$checkEnc['valido']) {
                        continue;
                    }

                    // Analizar cuántos OTROS efectivos válidos podrían cubrir este slot
                    $otrosValidos = 0;
                    $minDispOtro = PHP_INT_MAX;
                    foreach ($disponibles as $otroPid) {
                        $otroPid = (int)$otroPid;
                        if ($otroPid === $encId || !isset($personalById[$otroPid])) {
                            continue;
                        }
                        $cupoOtro = $personalById[$otroPid]->cupo_quincena;
                        if ($cupoOtro !== null && $turnosActuales[$otroPid] >= (int)$cupoOtro) {
                            continue;
                        }
                        $checkOtro = AsignacionModel::validarDescanso($asignadoPorFecha, $otroPid, $slot['fecha'], $slot['turno']);
                        if ($checkOtro['valido']) {
                            $otrosValidos++;
                            $dispOtro = $conteoDisp[$otroPid] ?? 0;
                            if ($dispOtro < $minDispOtro) {
                                $minDispOtro = $dispOtro;
                            }
                        }
                    }

                    $candidatosSlotEnc[] = [
                        'clave'         => $clave,
                        'fecha'         => $slot['fecha'],
                        'turno'         => $slot['turno'],
                        'es_extra'      => $slot['es_extra'],
                        'es_unico'      => $otrosValidos === 0 ? 1 : 0,
                        'otros_validos' => $otrosValidos,
                        'min_disp_otro' => $otrosValidos > 0 ? $minDispOtro : 999,
                    ];
                }

                if (empty($candidatosSlotEnc)) {
                    break;
                }

                // Ordenar mejor slot para el encargado:
                // 1) Si el encargado es el único disponible, tomarlo ya para evitar hueco (respetando extra primero).
                // 2) Priorizar es_extra si prioriza_extra = 1.
                // 3) Preferir slots donde otros efectivos también abundan (no quitar el único turno a alguien con poca disponibilidad).
                usort($candidatosSlotEnc, static function ($a, $b) use ($priorizaExtra) {
                    if ($a['es_unico'] !== $b['es_unico']) {
                        return $b['es_unico'] <=> $a['es_unico'];
                    }
                    if ($priorizaExtra && $a['es_extra'] !== $b['es_extra']) {
                        return $b['es_extra'] <=> $a['es_extra'];
                    }
                    if ($a['min_disp_otro'] !== $b['min_disp_otro']) {
                        return $b['min_disp_otro'] <=> $a['min_disp_otro'];
                    }
                    if ($a['otros_validos'] !== $b['otros_validos']) {
                        return $b['otros_validos'] <=> $a['otros_validos'];
                    }
                    return strcmp($a['fecha'] . $a['turno'], $b['fecha'] . $b['turno']);
                });

                $elegido = $candidatosSlotEnc[0];
                $claveElegida = $elegido['clave'];
                $slots[$claveElegida]['personal_id'] = $encId;
                $asignadoPorFecha[$elegido['fecha']][$elegido['turno']] = $encId;
                $turnosActuales[$encId]++;
                if ($elegido['es_extra'] === 1) {
                    $extrasActuales[$encId]++;
                }
            }
        }

        // FASE B: Reparto dinámico MRV (cuellos de botella primero + descanso + equidad + extras + compensación)
        while (true) {
            $mejorSlot = null;
            $mejoresCandidatos = [];

            foreach ($slots as $clave => $slot) {
                if ($slot['bloqueado_manual'] === 1 || $slot['personal_id'] !== null) {
                    continue;
                }

                $disponibles = $porSlotDisp[$slot['fecha']][$slot['turno']] ?? [];
                $validos = [];

                foreach ($disponibles as $pidRaw) {
                    $pid = (int)$pidRaw;
                    if (!isset($personalById[$pid])) {
                        continue;
                    }
                    $cupo = $personalById[$pid]->cupo_quincena;
                    if ($cupo !== null && $turnosActuales[$pid] >= (int)$cupo) {
                        continue;
                    }
                    $check = AsignacionModel::validarDescanso($asignadoPorFecha, $pid, $slot['fecha'], $slot['turno']);
                    if ($check['valido']) {
                        $validos[] = $pid;
                    }
                }

                if (empty($validos)) {
                    continue;
                }

                if ($mejorSlot === null) {
                    $mejorSlot = $slot;
                    $mejorSlot['clave'] = $clave;
                    $mejoresCandidatos = $validos;
                } else {
                    $cmpCant = count($validos) <=> count($mejoresCandidatos);
                    if ($cmpCant < 0) {
                        $mejorSlot = $slot;
                        $mejorSlot['clave'] = $clave;
                        $mejoresCandidatos = $validos;
                    } elseif ($cmpCant === 0) {
                        if ($slot['es_extra'] > $mejorSlot['es_extra']) {
                            $mejorSlot = $slot;
                            $mejorSlot['clave'] = $clave;
                            $mejoresCandidatos = $validos;
                        }
                    }
                }
            }

            if ($mejorSlot === null) {
                break;
            }

            $esExtraSlot = (int)$mejorSlot['es_extra'];

            // Ordenar candidatos por equidad actual, compensación quincena anterior, extras y escasez de disponibilidad
            usort($mejoresCandidatos, static function (int $pidA, int $pidB) use (
                $esExtraSlot,
                $turnosActuales,
                $extrasActuales,
                $prevTurnos,
                $prevExtras,
                $conteoDisp
            ) {
                // 1. Equidad en la quincena actual (menos turnos primero)
                $cmp = $turnosActuales[$pidA] <=> $turnosActuales[$pidB];
                if ($cmp !== 0) {
                    return $cmp;
                }

                // 2. Compensación acumulada con la quincena anterior
                $acumA = $turnosActuales[$pidA] + $prevTurnos[$pidA];
                $acumB = $turnosActuales[$pidB] + $prevTurnos[$pidB];
                $cmp = $acumA <=> $acumB;
                if ($cmp !== 0) {
                    return $cmp;
                }

                // 3. Equidad + compensación de turnos extraordinarios
                if ($esExtraSlot === 1) {
                    $cmp = $extrasActuales[$pidA] <=> $extrasActuales[$pidB];
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                    $extAcumA = $extrasActuales[$pidA] + $prevExtras[$pidA];
                    $extAcumB = $extrasActuales[$pidB] + $prevExtras[$pidB];
                    $cmp = $extAcumA <=> $extAcumB;
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                }

                // 4. Quien dio menos disponibilidad total se prioriza para aprovechar su ventana
                $dispA = $conteoDisp[$pidA] ?? 0;
                $dispB = $conteoDisp[$pidB] ?? 0;
                $cmp = $dispA <=> $dispB;
                if ($cmp !== 0) {
                    return $cmp;
                }

                return $pidA <=> $pidB;
            });

            $pidElegido = $mejoresCandidatos[0];
            $claveElegida = $mejorSlot['clave'];
            $slots[$claveElegida]['personal_id'] = $pidElegido;
            $asignadoPorFecha[$mejorSlot['fecha']][$mejorSlot['turno']] = $pidElegido;
            $turnosActuales[$pidElegido]++;
            if ($esExtraSlot === 1) {
                $extrasActuales[$pidElegido]++;
            }
        }

        $cubiertos = 0;
        $huecos = 0;
        foreach ($slots as $slot) {
            if ($slot['personal_id'] !== null) {
                $cubiertos++;
            } else {
                $huecos++;
            }
        }

        return [
            'slots'        => array_values($slots),
            'estadisticas' => [
                'total_slots'         => count($slots),
                'cubiertos'           => $cubiertos,
                'huecos'              => $huecos,
                'encargado_asignados' => $encargado !== null ? $turnosActuales[(int)$encargado->id] : 0,
                'encargado_objetivo'  => $encargado !== null ? ($encargado->cupo_quincena !== null ? (int)$encargado->cupo_quincena : 8) : null,
                'turnos_por_personal' => $turnosActuales,
                'extras_por_personal' => $extrasActuales,
            ],
        ];
    }
}
