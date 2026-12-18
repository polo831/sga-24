<?php

namespace app\controllers;

use \Controller;
use \Response;
use app\models\AsignacionModel;
use app\models\DisponibilidadModel;
use app\models\FeriadoModel;
use app\models\PersonalModel;

class HomeController extends Controller
{
    public function __construct()
    {
        self::$sessionStatus = SessionController::sessionVerificacion();
    }

    /**
     * Panel inicial SGA-24 con estado de la quincena activa y accesos rápidos.
     */
    public function actionIndex($var = null)
    {
        static::path();
        $anio = isset($_GET['anio']) ? (int)$_GET['anio'] : null;
        $mes = isset($_GET['mes']) ? (int)$_GET['mes'] : null;
        $quincena = isset($_GET['quincena']) ? (int)$_GET['quincena'] : null;
        $periodo = AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);

        $personal = PersonalModel::obtenerTodos(true);
        $dispMapas = DisponibilidadModel::obtenerMapasQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        $grilla = AsignacionModel::obtenerGrillaQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        $feriados = FeriadoModel::obtenerMapaPorRango($periodo['fecha_inicio'], $periodo['fecha_fin']);

        $totalSlots = count($periodo['fechas']) * 3;
        $cubiertos = 0;
        $encargadoTurnos = 0;
        foreach ($grilla as $fecha => $turnos) {
            foreach ($turnos as $turno => $row) {
                if ($row->personal_id !== null) {
                    $cubiertos++;
                    if ((int)$row->es_encargado === 1) {
                        $encargadoTurnos++;
                    }
                }
            }
        }

        Response::render($this->viewDir(__NAMESPACE__), 'home', [
            'head'            => SiteController::head(),
            'topbar'          => SiteController::topbar($periodo),
            'ruta'            => self::$path,
            'periodo'         => $periodo,
            'personal'        => $personal,
            'dispMapas'       => $dispMapas,
            'feriados'        => $feriados,
            'totalSlots'      => $totalSlots,
            'cubiertos'       => $cubiertos,
            'encargadoTurnos' => $encargadoTurnos,
        ]);
    }
}
