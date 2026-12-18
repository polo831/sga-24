<?php

namespace app\models;

use \DataBase;
use \Model;
use \Throwable;

class AsignacionModel extends Model
{
    protected $table = 'asignaciones';
    protected $primaryKey = 'id';

    public const TURNOS = ['M', 'T', 'N'];

    public const HORARIOS = [
        'M' => '06:00 a 14:00',
        'T' => '14:00 a 22:00',
        'N' => '22:00 a 06:00',
    ];

    public const MESES_ES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    public const DIAS_CORTO_ES = [
        1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom',
    ];

    /**
     * Determina el período (anio, mes, quincena) actual o desde parámetros GET/POST.
     */
    public static function resolverPeriodo(?int $anio = null, ?int $mes = null, ?int $quincena = null): array
    {
        $anio = $anio ?? (int)date('Y');
        $mes = $mes ?? (int)date('n');
        if ($quincena === null) {
            $quincena = ((int)date('j') <= 15) ? 1 : 2;
        }

        if ($anio < 2020 || $anio > 2100) {
            $anio = (int)date('Y');
        }
        if ($mes < 1 || $mes > 12) {
            $mes = (int)date('n');
        }
        $quincena = ($quincena === 2) ? 2 : 1;

        return self::infoQuincena($anio, $mes, $quincena);
    }

    /**
     * Calcula fechas, rangos, cobro y quincenas vecinas.
     */
    public static function infoQuincena(int $anio, int $mes, int $quincena): array
    {
        $ultimoDiaMes = (int)date('t', mktime(0, 0, 0, $mes, 1, $anio));
        $diaInicio = ($quincena === 1) ? 1 : 16;
        $diaFin = ($quincena === 1) ? 15 : $ultimoDiaMes;

        $fechas = [];
        for ($d = $diaInicio; $d <= $diaFin; $d++) {
            $fechas[] = sprintf('%04d-%02d-%02d', $anio, $mes, $d);
        }

        if ($quincena === 1) {
            $fechaCobro = sprintf('%04d-%02d-24', $anio, $mes);
            $prevAnio = ($mes === 1) ? $anio - 1 : $anio;
            $prevMes = ($mes === 1) ? 12 : $mes - 1;
            $prevQ = 2;

            $nextAnio = $anio;
            $nextMes = $mes;
            $nextQ = 2;
        } else {
            $cobroAnio = ($mes === 12) ? $anio + 1 : $anio;
            $cobroMes = ($mes === 12) ? 1 : $mes + 1;
            $fechaCobro = sprintf('%04d-%02d-09', $cobroAnio, $cobroMes);

            $prevAnio = $anio;
            $prevMes = $mes;
            $prevQ = 1;

            $nextAnio = $cobroAnio;
            $nextMes = $cobroMes;
            $nextQ = 1;
        }

        $nombreMes = self::MESES_ES[$mes] ?? (string)$mes;

        return [
            'anio'         => $anio,
            'mes'          => $mes,
            'quincena'     => $quincena,
            'nombre_mes'   => $nombreMes,
            'dia_inicio'   => $diaInicio,
            'dia_fin'      => $diaFin,
            'fecha_inicio' => $fechas[0],
            'fecha_fin'    => $fechas[count($fechas) - 1],
            'fechas'       => $fechas,
            'fecha_cobro'  => $fechaCobro,
            'cobro_texto'  => date('d/m/Y', strtotime($fechaCobro)),
            'etiqueta'     => ($quincena === 1 ? '1ª Quincena' : '2ª Quincena') . " {$nombreMes} {$anio} (" . sprintf('%02d al %02d', $diaInicio, $diaFin) . ")",
            'anterior'     => ['anio' => $prevAnio, 'mes' => $prevMes, 'quincena' => $prevQ],
            'siguiente'    => ['anio' => $nextAnio, 'mes' => $nextMes, 'quincena' => $nextQ],
        ];
    }

    /**
     * Regla de turno extraordinario (es_extra = 1):
     * - Todos los turnos N (22:00 a 06:00).
     * - Feriados: 24 hs (M, T, N).
     * - Sábado: T (14:00-22:00) y N (22:00-06:00).
     * - Domingo: M, T y N (hasta lunes 06:00).
     */
    public static function esTurnoExtra(string $fecha, string $turno, array $feriadosMap = []): int
    {
        if ($turno === 'N') {
            return 1;
        }
        if (isset($feriadosMap[$fecha])) {
            return 1;
        }

        $diaSemana = (int)date('N', strtotime($fecha)); // 1=Lun ... 6=Sáb, 7=Dom
        if ($diaSemana === 7) {
            return 1;
        }
        if ($diaSemana === 6 && ($turno === 'T' || $turno === 'N')) {
            return 1;
        }

        return 0;
    }

    /**
     * Obtiene las asignaciones de una quincena indexadas por [fecha][turno].
     */
    public static function obtenerGrillaQuincena(int $anio, int $mes, int $quincena): array
    {
        $sql = "SELECT a.*, p.nombre AS personal_nombre, p.legajo AS personal_legajo, p.es_encargado
                FROM asignaciones a
                LEFT JOIN personal p ON p.id = a.personal_id
                WHERE a.anio = :anio AND a.mes = :mes AND a.quincena = :quincena
                ORDER BY a.fecha ASC, FIELD(a.turno, 'M', 'T', 'N')";
        $rows = DataBase::query($sql, [
            ':anio'     => $anio,
            ':mes'      => $mes,
            ':quincena' => $quincena,
        ]);

        $grilla = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $grilla[$row->fecha][$row->turno] = $row;
            }
        }
        return $grilla;
    }

    /**
     * Obtiene las asignaciones de los días borde fuera de la quincena
     * (día anterior turno N, día posterior turno M) para validar descanso entre quincenas/meses.
     */
    public static function obtenerContextoBordes(string $fechaInicio, string $fechaFin): array
    {
        $diaPrevio = date('Y-m-d', strtotime($fechaInicio . ' -1 day'));
        $diaPosterior = date('Y-m-d', strtotime($fechaFin . ' +1 day'));

        $sql = "SELECT fecha, turno, personal_id
                FROM asignaciones
                WHERE personal_id IS NOT NULL
                  AND ((fecha = :dia_previo AND turno = 'N')
                    OR (fecha = :dia_posterior AND turno = 'M'))";

        $rows = DataBase::query($sql, [
            ':dia_previo'    => $diaPrevio,
            ':dia_posterior' => $diaPosterior,
        ]);

        $bordes = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $bordes[$row->fecha][$row->turno] = (int)$row->personal_id;
            }
        }
        return $bordes;
    }

    /**
     * Valida las reglas de descanso/fatiga para asignar a $personalId en ($fecha, $turno):
     * - No doble turno el mismo día.
     * - No empalme N (día D-1) -> M (día D).
     * - No empalme N (día D) -> M (día D+1).
     *
     * @param array<string, array<string, ?int>> $asignadoPorFecha Mapa [fecha][turno] => personal_id|null
     */
    public static function validarDescanso(array $asignadoPorFecha, int $personalId, string $fecha, string $turno): array
    {
        $motivos = [];

        // 1. Evitar doble turno en el mismo día (excluyendo el propio slot si se está reeditando)
        foreach (self::TURNOS as $t) {
            if ($t !== $turno && isset($asignadoPorFecha[$fecha][$t]) && (int)$asignadoPorFecha[$fecha][$t] === $personalId) {
                $motivos[] = "Ya tiene asignado el turno {$t} el mismo día (" . date('d/m', strtotime($fecha)) . ").";
            }
        }

        // 2. Evitar N(D-1) -> M(D)
        if ($turno === 'M') {
            $ayer = date('Y-m-d', strtotime($fecha . ' -1 day'));
            if (isset($asignadoPorFecha[$ayer]['N']) && (int)$asignadoPorFecha[$ayer]['N'] === $personalId) {
                $motivos[] = "Empalme prohibido: hizo Noche (N) el " . date('d/m', strtotime($ayer)) . " y no puede hacer Mañana (M) hoy.";
            }
        }

        // 3. Evitar N(D) -> M(D+1)
        if ($turno === 'N') {
            $manana = date('Y-m-d', strtotime($fecha . ' +1 day'));
            if (isset($asignadoPorFecha[$manana]['M']) && (int)$asignadoPorFecha[$manana]['M'] === $personalId) {
                $motivos[] = "Empalme prohibido: tiene Mañana (M) el " . date('d/m', strtotime($manana)) . " y no puede hacer Noche (N) hoy.";
            }
        }

        return [
            'valido'  => empty($motivos),
            'motivos' => $motivos,
        ];
    }

    /**
     * Construye el mapa [fecha][turno] => personal_id para toda una quincena más los bordes.
     */
    public static function construirMapaDescansoQuincena(int $anio, int $mes, int $quincena, string $fechaInicio, string $fechaFin): array
    {
        $mapa = self::obtenerContextoBordes($fechaInicio, $fechaFin);
        $grilla = self::obtenerGrillaQuincena($anio, $mes, $quincena);

        foreach ($grilla as $fecha => $turnos) {
            foreach ($turnos as $turno => $row) {
                $mapa[$fecha][$turno] = $row->personal_id !== null ? (int)$row->personal_id : null;
            }
        }

        return $mapa;
    }

    /**
     * Persiste el resultado del reparto automático manteniendo intactos los bloqueados manualmente
     * y recalculando resumen_quincena en la misma transacción.
     *
     * @param array<int, array{fecha:string, turno:string, personal_id:?int, es_extra:int, bloqueado_manual:int}> $slots
     */
    public static function guardarRepartoQuincena(int $anio, int $mes, int $quincena, array $slots): bool
    {
        $pdo = DataBase::connection();
        if (!($pdo instanceof \PDO)) {
            return false;
        }

        try {
            $pdo->beginTransaction();

            $stmtUpsert = $pdo->prepare(
                "INSERT INTO asignaciones (anio, mes, quincena, fecha, turno, personal_id, es_extra, bloqueado_manual)
                 VALUES (:anio, :mes, :quincena, :fecha, :turno, :personal_id, :es_extra, :bloqueado_manual)
                 ON DUPLICATE KEY UPDATE
                    anio = VALUES(anio),
                    mes = VALUES(mes),
                    quincena = VALUES(quincena),
                    es_extra = VALUES(es_extra),
                    personal_id = IF(bloqueado_manual = 1, personal_id, VALUES(personal_id)),
                    bloqueado_manual = IF(bloqueado_manual = 1, 1, VALUES(bloqueado_manual))"
            );

            foreach ($slots as $slot) {
                $stmtUpsert->execute([
                    ':anio'             => $anio,
                    ':mes'              => $mes,
                    ':quincena'         => $quincena,
                    ':fecha'            => $slot['fecha'],
                    ':turno'            => $slot['turno'],
                    ':personal_id'      => $slot['personal_id'],
                    ':es_extra'         => (int)$slot['es_extra'],
                    ':bloqueado_manual' => (int)$slot['bloqueado_manual'],
                ]);
            }

            ResumenQuincenaModel::recalcularQuincena($anio, $mes, $quincena, $pdo);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    /**
     * Guarda una edición manual de un slot y actualiza el resumen de la quincena.
     */
    public static function guardarSlotManual(
        int $anio,
        int $mes,
        int $quincena,
        string $fecha,
        string $turno,
        ?int $personalId,
        int $esExtra,
        int $bloqueadoManual
    ): bool {
        $pdo = DataBase::connection();
        if (!($pdo instanceof \PDO)) {
            return false;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO asignaciones (anio, mes, quincena, fecha, turno, personal_id, es_extra, bloqueado_manual)
                 VALUES (:anio, :mes, :quincena, :fecha, :turno, :personal_id, :es_extra, :bloqueado_manual)
                 ON DUPLICATE KEY UPDATE
                    anio = VALUES(anio),
                    mes = VALUES(mes),
                    quincena = VALUES(quincena),
                    personal_id = VALUES(personal_id),
                    es_extra = VALUES(es_extra),
                    bloqueado_manual = VALUES(bloqueado_manual)"
            );
            $stmt->execute([
                ':anio'             => $anio,
                ':mes'              => $mes,
                ':quincena'         => $quincena,
                ':fecha'            => $fecha,
                ':turno'            => $turno,
                ':personal_id'      => $personalId,
                ':es_extra'         => $esExtra ? 1 : 0,
                ':bloqueado_manual' => $bloqueadoManual ? 1 : 0,
            ]);

            ResumenQuincenaModel::recalcularQuincena($anio, $mes, $quincena, $pdo);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    /**
     * Cambia únicamente el estado de bloqueo manual de un slot.
     */
    public static function cambiarBloqueo(
        int $anio,
        int $mes,
        int $quincena,
        string $fecha,
        string $turno,
        int $esExtra,
        int $bloqueadoManual
    ): bool {
        $sql = "INSERT INTO asignaciones (anio, mes, quincena, fecha, turno, personal_id, es_extra, bloqueado_manual)
                VALUES (:anio, :mes, :quincena, :fecha, :turno, NULL, :es_extra, :bloqueado_manual)
                ON DUPLICATE KEY UPDATE bloqueado_manual = VALUES(bloqueado_manual)";

        return DataBase::execute($sql, [
            ':anio'             => $anio,
            ':mes'              => $mes,
            ':quincena'         => $quincena,
            ':fecha'            => $fecha,
            ':turno'            => $turno,
            ':es_extra'         => $esExtra ? 1 : 0,
            ':bloqueado_manual' => $bloqueadoManual ? 1 : 0,
        ]);
    }

    /**
     * Desbloquea todos los slots de una quincena.
     */
    public static function desbloquearQuincena(int $anio, int $mes, int $quincena): bool
    {
        return DataBase::execute(
            "UPDATE asignaciones SET bloqueado_manual = 0 WHERE anio = :anio AND mes = :mes AND quincena = :quincena",
            [':anio' => $anio, ':mes' => $mes, ':quincena' => $quincena]
        );
    }
}
