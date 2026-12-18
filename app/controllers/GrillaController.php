<?php

namespace app\controllers;

use \Controller;
use \Response;
use app\models\AsignacionModel;
use app\models\DisponibilidadModel;
use app\models\FeriadoModel;
use app\models\PersonalModel;
use app\models\ResumenQuincenaModel;

class GrillaController extends Controller
{
    public function __construct()
    {
        self::$sessionStatus = SessionController::sessionVerificacion();
    }

    /**
     * Vista principal de la grilla de turnos de la quincena + cuadro de los 12 efectivos.
     */
    public function actionIndex($var = null)
    {
        static::path();
        $periodo = $this->resolverPeriodoRequest();

        $personal = PersonalModel::obtenerTodos(false);
        $activos = array_values(array_filter($personal, fn($p) => (int)$p->activo === 1));
        $feriados = FeriadoModel::obtenerMapaPorRango($periodo['fecha_inicio'], $periodo['fecha_fin']);
        $grilla = AsignacionModel::obtenerGrillaQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        $dispMapas = DisponibilidadModel::obtenerMapasQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);

        $resumenActual = ResumenQuincenaModel::obtenerMapaPorQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        $prev = $periodo['anterior'];
        $resumenPrevio = ResumenQuincenaModel::obtenerMapaPorQuincena($prev['anio'], $prev['mes'], $prev['quincena']);

        $cuadroEfectivos = self::armarCuadroEfectivos($personal, $grilla, $resumenPrevio, $dispMapas['conteo_por_personal'] ?? []);

        $totalSlots = count($periodo['fechas']) * 3;
        $cubiertos = 0;
        $bloqueados = 0;
        $extrasTotal = 0;
        $huecosLista = [];

        foreach ($periodo['fechas'] as $fecha) {
            foreach (AsignacionModel::TURNOS as $turno) {
                $row = $grilla[$fecha][$turno] ?? null;
                $esExtra = AsignacionModel::esTurnoExtra($fecha, $turno, $feriados);
                if ($esExtra === 1) {
                    $extrasTotal++;
                }
                if ($row !== null && $row->personal_id !== null) {
                    $cubiertos++;
                } else {
                    $huecosLista[] = [
                        'fecha'    => $fecha,
                        'turno'    => $turno,
                        'es_extra' => $esExtra,
                    ];
                }
                if ($row !== null && (int)$row->bloqueado_manual === 1) {
                    $bloqueados++;
                }
            }
        }

        $feedback = $_SESSION['sga_grilla_feedback'] ?? null;
        unset($_SESSION['sga_grilla_feedback']);

        Response::render($this->viewDir(__NAMESPACE__), 'grilla', [
            'head'            => SiteController::head(),
            'topbar'          => SiteController::topbar($periodo),
            'ruta'            => self::$path,
            'periodo'         => $periodo,
            'personal'        => $personal,
            'activos'         => $activos,
            'feriados'        => $feriados,
            'grilla'          => $grilla,
            'dispMapas'       => $dispMapas,
            'resumenActual'   => $resumenActual,
            'resumenPrevio'   => $resumenPrevio,
            'cuadroEfectivos' => $cuadroEfectivos,
            'resumenGrilla'   => [
                'total_slots' => $totalSlots,
                'cubiertos'   => $cubiertos,
                'huecos'      => $totalSlots - $cubiertos,
                'bloqueados'  => $bloqueados,
                'extras'      => $extrasTotal,
                'huecos_lista'=> $huecosLista,
            ],
            'feedback'        => $feedback,
        ]);
    }

    /**
     * Guarda edición manual de un slot (asignación de efectivo o hueco + bloqueo manual).
     */
    public function actionGuardarSlot()
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
            return;
        }

        $anio = (int)($_POST['anio'] ?? 0);
        $mes = (int)($_POST['mes'] ?? 0);
        $quincena = (int)($_POST['quincena'] ?? 0);
        $fecha = trim((string)($_POST['fecha'] ?? ''));
        $turno = strtoupper(trim((string)($_POST['turno'] ?? '')));
        $pidRaw = trim((string)($_POST['personal_id'] ?? ''));
        $personalId = ($pidRaw !== '' && (int)$pidRaw > 0) ? (int)$pidRaw : null;
        $bloqueadoManual = ((int)($_POST['bloqueado_manual'] ?? 1)) === 1 ? 1 : 0;
        $forzar = ((int)($_POST['forzar'] ?? 0)) === 1;

        $periodo = AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);
        if (!in_array($fecha, $periodo['fechas'], true) || !in_array($turno, AsignacionModel::TURNOS, true)) {
            echo json_encode(['ok' => false, 'error' => 'Fecha o turno fuera de la quincena activa.']);
            return;
        }

        // Verificar reglas de descanso si se está asignando a un efectivo
        if ($personalId !== null && !$forzar) {
            $mapaDescanso = AsignacionModel::construirMapaDescansoQuincena(
                $periodo['anio'],
                $periodo['mes'],
                $periodo['quincena'],
                $periodo['fecha_inicio'],
                $periodo['fecha_fin']
            );
            $check = AsignacionModel::validarDescanso($mapaDescanso, $personalId, $fecha, $turno);
            if (!$check['valido']) {
                echo json_encode([
                    'ok'                    => false,
                    'requiere_confirmacion' => true,
                    'motivos'               => $check['motivos'],
                ]);
                return;
            }
        }

        $feriados = FeriadoModel::obtenerMapaPorRango($periodo['fecha_inicio'], $periodo['fecha_fin']);
        $esExtra = AsignacionModel::esTurnoExtra($fecha, $turno, $feriados);

        $ok = AsignacionModel::guardarSlotManual(
            $periodo['anio'],
            $periodo['mes'],
            $periodo['quincena'],
            $fecha,
            $turno,
            $personalId,
            $esExtra,
            $bloqueadoManual
        );

        echo json_encode([
            'ok'               => $ok,
            'es_extra'         => $esExtra,
            'bloqueado_manual' => $bloqueadoManual,
        ]);
    }

    /**
     * Cambia únicamente el candado de bloqueo manual de un slot.
     */
    public function actionToggleBloqueo()
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
            return;
        }

        $anio = (int)($_POST['anio'] ?? 0);
        $mes = (int)($_POST['mes'] ?? 0);
        $quincena = (int)($_POST['quincena'] ?? 0);
        $fecha = trim((string)($_POST['fecha'] ?? ''));
        $turno = strtoupper(trim((string)($_POST['turno'] ?? '')));
        $bloqueado = ((int)($_POST['bloqueado_manual'] ?? 0)) === 1 ? 1 : 0;

        $periodo = AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);
        if (!in_array($fecha, $periodo['fechas'], true) || !in_array($turno, AsignacionModel::TURNOS, true)) {
            echo json_encode(['ok' => false, 'error' => 'Fecha o turno inválido.']);
            return;
        }

        $feriados = FeriadoModel::obtenerMapaPorRango($periodo['fecha_inicio'], $periodo['fecha_fin']);
        $esExtra = AsignacionModel::esTurnoExtra($fecha, $turno, $feriados);

        $ok = AsignacionModel::cambiarBloqueo(
            $periodo['anio'],
            $periodo['mes'],
            $periodo['quincena'],
            $fecha,
            $turno,
            $esExtra,
            $bloqueado
        );

        echo json_encode(['ok' => $ok, 'bloqueado_manual' => $bloqueado]);
    }

    /**
     * Libera todos los candados manuales de la quincena.
     */
    public function actionDesbloquearTodos()
    {
        static::path();
        $periodo = $this->resolverPeriodoRequest();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            AsignacionModel::desbloquearQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
            $_SESSION['sga_grilla_feedback'] = [
                'tipo'    => 'info',
                'mensaje' => 'Se desbloquearon todos los turnos de la quincena.',
            ];
        }
        $url = self::$path . 'grilla?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
        header('Location: ' . $url);
        exit();
    }

    /**
     * Calcula el cuadro de totales por efectivo (normales, extras, total y quincena anterior).
     */
    public static function armarCuadroEfectivos(
        array $personal,
        array $grilla,
        array $resumenPrevio,
        array $conteoDisp = []
    ): array {
        $cuadro = [];
        foreach ($personal as $p) {
            $pid = (int)$p->id;
            $cuadro[$pid] = [
                'personal'      => $p,
                'normales'      => 0,
                'extras'        => 0,
                'total'         => 0,
                'prev_total'    => isset($resumenPrevio[$pid]) ? (int)$resumenPrevio[$pid]->total_turnos : 0,
                'prev_extras'   => isset($resumenPrevio[$pid]) ? (int)$resumenPrevio[$pid]->total_extras : 0,
                'disponibles'   => $conteoDisp[$pid] ?? 0,
            ];
        }

        foreach ($grilla as $fecha => $turnos) {
            foreach ($turnos as $turno => $row) {
                if ($row->personal_id === null) {
                    continue;
                }
                $pid = (int)$row->personal_id;
                if (!isset($cuadro[$pid])) {
                    continue;
                }
                $cuadro[$pid]['total']++;
                if ((int)$row->es_extra === 1) {
                    $cuadro[$pid]['extras']++;
                } else {
                    $cuadro[$pid]['normales']++;
                }
            }
        }

        return array_values($cuadro);
    }

    private function resolverPeriodoRequest(): array
    {
        $anio = isset($_REQUEST['anio']) ? (int)$_REQUEST['anio'] : null;
        $mes = isset($_REQUEST['mes']) ? (int)$_REQUEST['mes'] : null;
        $quincena = isset($_REQUEST['quincena']) ? (int)$_REQUEST['quincena'] : null;
        return AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);
    }
}
