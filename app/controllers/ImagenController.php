<?php

namespace app\controllers;

use \Controller;
use \Response;
use app\models\AsignacionModel;
use app\models\FeriadoModel;
use app\models\PersonalModel;
use app\models\ResumenQuincenaModel;

class ImagenController extends Controller
{
    public function __construct()
    {
        self::$sessionStatus = SessionController::sessionVerificacion();
    }

    public function actionIndex($var = null)
    {
        $this->actionExportar();
    }

    /**
     * Pantalla de previsualización y exportación PNG/JPG para WhatsApp (HTML5 Canvas + respaldo GD).
     */
    public function actionExportar()
    {
        static::path();
        $periodo = $this->resolverPeriodoRequest();
        $datosExport = $this->construirDatosExport($periodo);

        Response::render($this->viewDir(__NAMESPACE__), 'exportar', [
            'head'            => SiteController::head(),
            'topbar'          => SiteController::topbar($periodo),
            'ruta'            => self::$path,
            'periodo'         => $periodo,
            'filasGrilla'     => $datosExport['filas'],
            'cuadroEfectivos' => $datosExport['cuadro'],
            'gdDisponible'    => extension_loaded('gd'),
            'exportJson'      => json_encode([
                'titulo'       => 'SGA-24 | SERVICIO ADICIONAL',
                'subtitulo'    => $periodo['etiqueta'],
                'cobro'        => 'Fecha de cobro: ' . $periodo['cobro_texto'],
                'filas'        => $datosExport['filas'],
                'cuadro'       => $datosExport['cuadro_simple'],
                'archivo_base' => sprintf('SGA24_%04d-%02d_Q%d', $periodo['anio'], $periodo['mes'], $periodo['quincena']),
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * Respaldo server-side con PHP GD (si la extensión gd está habilitada en php.ini).
     */
    public function actionDescargarGd()
    {
        if (!extension_loaded('gd')) {
            static::path();
            $periodo = $this->resolverPeriodoRequest();
            $_SESSION['sga_grilla_feedback'] = [
                'tipo'    => 'warning',
                'mensaje' => 'La extensión PHP GD no está habilitada en XAMPP; usá el exportador HTML/Canvas.',
            ];
            header('Location: ' . self::$path . 'imagen/exportar?anio=' . $periodo['anio'] . '&mes=' . $periodo['mes'] . '&quincena=' . $periodo['quincena']);
            exit();
        }

        $periodo = $this->resolverPeriodoRequest();
        $datos = $this->construirDatosExport($periodo);
        $filas = $datos['filas'];
        $cuadro = $datos['cuadro_simple'];

        $width = 1040;
        $headerH = 95;
        $rowH = 34;
        $table1H = 38 + count($filas) * $rowH;
        $table2H = 60 + count($cuadro) * 26;
        $height = $headerH + $table1H + $table2H + 45;

        $im = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($im, 248, 250, 252);
        $navy = imagecolorallocate($im, 15, 23, 42);
        $slate = imagecolorallocate($im, 51, 65, 85);
        $white = imagecolorallocate($im, 255, 255, 255);
        $border = imagecolorallocate($im, 203, 213, 225);
        $extraBg = imagecolorallocate($im, 254, 243, 199);
        $huecoBg = imagecolorallocate($im, 254, 226, 226);
        $altRow = imagecolorallocate($im, 241, 245, 249);
        $amberTxt = imagecolorallocate($im, 146, 64, 14);
        $redTxt = imagecolorallocate($im, 185, 28, 28);

        imagefill($im, 0, 0, $bg);
        imagefilledrectangle($im, 0, 0, $width, $headerH, $navy);
        imagestring($im, 5, 24, 18, 'SGA-24 - PLANILLA DE SERVICIO ADICIONAL', $white);
        imagestring($im, 4, 24, 46, $this->asciiSafe($periodo['etiqueta']), $white);
        imagestring($im, 3, 24, 70, 'Cobro estimado: ' . $periodo['cobro_texto'] . ' | Turnos: M(06-14) T(14-22) N(22-06)', $white);

        $y = $headerH + 14;
        $cols = [20, 175, 460, 745, 1020];
        imagefilledrectangle($im, $cols[0], $y, $cols[4], $y + 30, $slate);
        imagestring($im, 4, $cols[0] + 10, $y + 7, 'FECHA', $white);
        imagestring($im, 4, $cols[1] + 10, $y + 7, 'MANANA (06-14)', $white);
        imagestring($im, 4, $cols[2] + 10, $y + 7, 'TARDE (14-22)', $white);
        imagestring($im, 4, $cols[3] + 10, $y + 7, 'NOCHE (22-06)', $white);
        $y += 30;

        foreach ($filas as $idx => $fila) {
            $baseColor = ($idx % 2 === 0) ? $white : $altRow;
            imagefilledrectangle($im, $cols[0], $y, $cols[4], $y + $rowH, $baseColor);
            imagerectangle($im, $cols[0], $y, $cols[4], $y + $rowH, $border);
            imagestring($im, 3, $cols[0] + 8, $y + 9, $this->asciiSafe($fila['fecha_corta']), $navy);

            foreach (['M' => 1, 'T' => 2, 'N' => 3] as $t => $colIdx) {
                $celda = $fila['turnos'][$t];
                $x1 = $cols[$colIdx];
                $x2 = $cols[$colIdx + 1];
                if ($celda['hueco']) {
                    imagefilledrectangle($im, $x1 + 1, $y + 1, $x2 - 1, $y + $rowH - 1, $huecoBg);
                    $txtColor = $redTxt;
                } elseif ($celda['es_extra']) {
                    imagefilledrectangle($im, $x1 + 1, $y + 1, $x2 - 1, $y + $rowH - 1, $extraBg);
                    $txtColor = $amberTxt;
                } else {
                    $txtColor = $navy;
                }
                imagerectangle($im, $x1, $y, $x2, $y + $rowH, $border);
                $label = $celda['hueco'] ? 'SIN CUBRIR' : $celda['nombre'];
                if ($celda['es_extra'] && !$celda['hueco']) {
                    $label .= ' *';
                }
                imagestring($im, 3, $x1 + 8, $y + 9, $this->asciiSafe(substr($label, 0, 28)), $txtColor);
            }
            $y += $rowH;
        }

        $y += 18;
        imagestring($im, 4, 20, $y, 'RESUMEN POR EFECTIVO (* = Extra)', $navy);
        $y += 24;
        foreach ($cuadro as $item) {
            $linea = sprintf('%-28s | Normales: %2d | Extras: %2d | Total: %2d', substr($item['nombre'], 0, 28), $item['normales'], $item['extras'], $item['total']);
            imagestring($im, 3, 24, $y, $this->asciiSafe($linea), $navy);
            $y += 24;
        }

        $nombreArchivo = sprintf('SGA24_%04d-%02d_Q%d.png', $periodo['anio'], $periodo['mes'], $periodo['quincena']);
        header('Content-Type: image/png');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        imagepng($im);
        imagedestroy($im);
        exit();
    }

    private function construirDatosExport(array $periodo): array
    {
        $personal = PersonalModel::obtenerTodos(false);
        $feriados = FeriadoModel::obtenerMapaPorRango($periodo['fecha_inicio'], $periodo['fecha_fin']);
        $grilla = AsignacionModel::obtenerGrillaQuincena($periodo['anio'], $periodo['mes'], $periodo['quincena']);
        $prev = $periodo['anterior'];
        $resumenPrevio = ResumenQuincenaModel::obtenerMapaPorQuincena($prev['anio'], $prev['mes'], $prev['quincena']);

        $cuadro = GrillaController::armarCuadroEfectivos($personal, $grilla, $resumenPrevio);

        $filas = [];
        foreach ($periodo['fechas'] as $fecha) {
            $diaSem = (int)date('N', strtotime($fecha));
            $diaNombre = AsignacionModel::DIAS_CORTO_ES[$diaSem] ?? '';
            $esFeriado = isset($feriados[$fecha]);

            $turnosData = [];
            foreach (AsignacionModel::TURNOS as $turno) {
                $row = $grilla[$fecha][$turno] ?? null;
                $esExtra = AsignacionModel::esTurnoExtra($fecha, $turno, $feriados) === 1;
                $hueco = ($row === null || $row->personal_id === null);
                $turnosData[$turno] = [
                    'nombre'       => $hueco ? 'SIN CUBRIR' : (string)$row->personal_nombre,
                    'es_encargado' => !$hueco && (int)$row->es_encargado === 1,
                    'es_extra'     => $esExtra,
                    'hueco'        => $hueco,
                    'bloqueado'    => $row !== null && (int)$row->bloqueado_manual === 1,
                ];
            }

            $filas[] = [
                'fecha'        => $fecha,
                'fecha_corta'  => $diaNombre . ' ' . date('d/m', strtotime($fecha)) . ($esFeriado ? ' (FER)' : ''),
                'es_feriado'   => $esFeriado,
                'feriado_desc' => $feriados[$fecha] ?? '',
                'es_finde'     => $diaSem >= 6,
                'turnos'       => $turnosData,
            ];
        }

        $cuadroSimple = array_map(static function ($item) {
            return [
                'nombre'       => $item['personal']->nombre,
                'es_encargado' => (int)$item['personal']->es_encargado === 1,
                'normales'     => $item['normales'],
                'extras'       => $item['extras'],
                'total'        => $item['total'],
            ];
        }, $cuadro);

        return [
            'filas'         => $filas,
            'cuadro'        => $cuadro,
            'cuadro_simple' => $cuadroSimple,
        ];
    }

    private function asciiSafe(string $texto): string
    {
        return strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N',
            'ª' => 'a', 'º' => 'o',
        ]);
    }

    private function resolverPeriodoRequest(): array
    {
        $anio = isset($_REQUEST['anio']) ? (int)$_REQUEST['anio'] : null;
        $mes = isset($_REQUEST['mes']) ? (int)$_REQUEST['mes'] : null;
        $quincena = isset($_REQUEST['quincena']) ? (int)$_REQUEST['quincena'] : null;
        return AsignacionModel::resolverPeriodo($anio ?: null, $mes ?: null, $quincena ?: null);
    }
}
