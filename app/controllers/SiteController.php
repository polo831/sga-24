<?php

namespace app\controllers;

use \Controller;
use app\models\AsignacionModel;

class SiteController extends Controller
{
    public function __construct()
    {
        self::$sessionStatus = SessionController::sessionVerificacion();
    }

    public static function head(): string
    {
        static::ruta();
        static::path();
        $headPath = APP_PATH . 'views/inc/head.php';
        if (!file_exists($headPath)) {
            return '';
        }
        $head = file_get_contents($headPath);
        return str_replace('#PATH#', self::$path, $head);
    }

    public static function header($from_request = null): string
    {
        return '';
    }

    public static function topbar(?array $periodo = null): string
    {
        static::path();
        $filePath = APP_PATH . 'views/inc/topbar.php';
        if (!file_exists($filePath)) {
            return '';
        }

        if ($periodo === null) {
            $anio = isset($_GET['anio']) ? (int)$_GET['anio'] : null;
            $mes = isset($_GET['mes']) ? (int)$_GET['mes'] : null;
            $quincena = isset($_GET['quincena']) ? (int)$_GET['quincena'] : null;
            $periodo = AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);
        }

        $qs = '?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena'];
        $urlActual = $_GET['url'] ?? 'home';
        $ctrlActual = strtolower(explode('/', $urlActual)[0] ?? 'home');

        $topbar = file_get_contents($filePath);
        return strtr($topbar, [
            '#PATH#'           => self::$path,
            '#QS#'             => $qs,
            '#PERIODO_LABEL#'  => htmlspecialchars($periodo['etiqueta'], ENT_QUOTES, 'UTF-8'),
            '#COBRO_TEXTO#'    => htmlspecialchars($periodo['cobro_texto'], ENT_QUOTES, 'UTF-8'),
            '#ACTIVE_HOME#'    => $ctrlActual === 'home' ? 'active' : '',
            '#ACTIVE_CARGA#'   => $ctrlActual === 'carga' ? 'active' : '',
            '#ACTIVE_GRILLA#'  => $ctrlActual === 'grilla' ? 'active' : '',
            '#ACTIVE_IMAGEN#'  => $ctrlActual === 'imagen' ? 'active' : '',
        ]);
    }
}
