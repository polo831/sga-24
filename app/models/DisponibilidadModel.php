<?php

namespace app\models;

use \DataBase;
use \Model;
use \Throwable;

class DisponibilidadModel extends Model
{
    protected $table = 'disponibilidad';
    protected $primaryKey = 'id';

    /**
     * Obtiene todas las disponibilidades válidas de una quincena (fecha dentro de la quincena y turno M/T/N).
     */
    public static function obtenerPorQuincena(int $anio, int $mes, int $quincena, bool $soloActivos = true): array
    {
        $periodo = AsignacionModel::infoQuincena($anio, $mes, $quincena);
        $filtroActivo = $soloActivos ? 'AND p.activo = 1' : '';

        $sql = "SELECT d.id, d.personal_id, d.anio, d.mes, d.quincena, d.fecha, d.turno,
                       p.nombre AS personal_nombre, p.legajo AS personal_legajo, p.es_encargado
                FROM disponibilidad d
                INNER JOIN personal p ON p.id = d.personal_id
                WHERE d.anio = :anio
                  AND d.mes = :mes
                  AND d.quincena = :quincena
                  AND d.fecha BETWEEN :fecha_inicio AND :fecha_fin
                  AND d.turno IN ('M', 'T', 'N')
                  {$filtroActivo}
                ORDER BY d.fecha ASC, FIELD(d.turno, 'M', 'T', 'N'), p.es_encargado DESC, p.id ASC";
        $res = DataBase::query($sql, [
            ':anio'         => $periodo['anio'],
            ':mes'          => $periodo['mes'],
            ':quincena'     => $periodo['quincena'],
            ':fecha_inicio' => $periodo['fecha_inicio'],
            ':fecha_fin'    => $periodo['fecha_fin'],
        ]);
        return is_array($res) ? $res : [];
    }

    /**
     * Devuelve mapas indexados para el algoritmo de reparto y la vista de carga/grilla.
     * Cada entrada representa exclusivamente el par exacto (fecha, turno) cargado.
     */
    public static function obtenerMapasQuincena(int $anio, int $mes, int $quincena): array
    {
        $rows = self::obtenerPorQuincena($anio, $mes, $quincena, true);
        $porSlot = [];
        $porPersonal = [];
        $slotsPorPersonal = [];
        $conteoPorPersonal = [];
        $vistos = [];

        foreach ($rows as $row) {
            $pid = (int)$row->personal_id;
            $fecha = (string)$row->fecha;
            $turno = strtoupper(trim((string)$row->turno));

            if (!in_array($turno, AsignacionModel::TURNOS, true)) {
                continue;
            }

            $claveUnica = $pid . '|' . $fecha . '|' . $turno;
            if (isset($vistos[$claveUnica])) {
                continue;
            }
            $vistos[$claveUnica] = true;

            $porSlot[$fecha][$turno][] = $pid;
            $porPersonal[$pid][$fecha . '|' . $turno] = true;
            $slotsPorPersonal[$pid][] = [
                'fecha' => $fecha,
                'turno' => $turno,
            ];
            $conteoPorPersonal[$pid] = ($conteoPorPersonal[$pid] ?? 0) + 1;
        }

        return [
            'por_slot'            => $porSlot,
            'por_personal'        => $porPersonal,
            'slots_por_personal'  => $slotsPorPersonal,
            'conteo_por_personal' => $conteoPorPersonal,
            'total_registros'     => count($vistos),
        ];
    }

    /**
     * Normaliza y valida una lista de pares (fecha, turno) sin expandir a otros días ni otros turnos.
     *
     * @param array<int, array{fecha?:string, turno?:string}> $slots
     * @return array<int, array{fecha:string, turno:string}>
     */
    public static function normalizarSlotsQuincena(int $anio, int $mes, int $quincena, array $slots): array
    {
        $periodo = AsignacionModel::infoQuincena($anio, $mes, $quincena);
        $fechasValidas = array_flip($periodo['fechas']);
        $vistos = [];
        $normalizados = [];

        foreach ($slots as $slot) {
            if (!is_array($slot)) {
                continue;
            }
            $fecha = trim((string)($slot['fecha'] ?? ''));
            $turno = strtoupper(trim((string)($slot['turno'] ?? '')));

            if (!isset($fechasValidas[$fecha]) || !in_array($turno, AsignacionModel::TURNOS, true)) {
                continue;
            }

            $clave = $fecha . '|' . $turno;
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;
            $normalizados[] = [
                'fecha' => $fecha,
                'turno' => $turno,
            ];
        }

        usort($normalizados, static function (array $a, array $b): int {
            $cmp = strcmp($a['fecha'], $b['fecha']);
            if ($cmp !== 0) {
                return $cmp;
            }
            $orden = ['M' => 1, 'T' => 2, 'N' => 3];
            return ($orden[$a['turno']] ?? 9) <=> ($orden[$b['turno']] ?? 9);
        });

        return $normalizados;
    }

    /**
     * Guarda la disponibilidad exacta (fecha, turno) de varios efectivos en una quincena dentro de una transacción.
     *
     * @param array<int, array<int, array{fecha:string, turno:string}>> $slotsPorPersonal
     */
    public static function guardarLote(
        int $anio,
        int $mes,
        int $quincena,
        array $slotsPorPersonal,
        bool $reemplazarExistente = true
    ): bool {
        $pdo = DataBase::connection();
        if (!($pdo instanceof \PDO)) {
            return false;
        }

        $periodo = AsignacionModel::infoQuincena($anio, $mes, $quincena);

        try {
            $pdo->beginTransaction();

            $stmtDelete = $pdo->prepare(
                "DELETE FROM disponibilidad
                 WHERE personal_id = :pid AND anio = :anio AND mes = :mes AND quincena = :quincena"
            );
            $stmtInsert = $pdo->prepare(
                "INSERT IGNORE INTO disponibilidad (personal_id, anio, mes, quincena, fecha, turno)
                 VALUES (:pid, :anio, :mes, :quincena, :fecha, :turno)"
            );

            foreach ($slotsPorPersonal as $personalId => $slots) {
                $pid = (int)$personalId;
                if ($pid <= 0 || !is_array($slots)) {
                    continue;
                }

                $slotsValidos = self::normalizarSlotsQuincena(
                    $periodo['anio'],
                    $periodo['mes'],
                    $periodo['quincena'],
                    $slots
                );

                if ($reemplazarExistente) {
                    $stmtDelete->execute([
                        ':pid'      => $pid,
                        ':anio'     => $periodo['anio'],
                        ':mes'      => $periodo['mes'],
                        ':quincena' => $periodo['quincena'],
                    ]);
                }

                foreach ($slotsValidos as $slot) {
                    $stmtInsert->execute([
                        ':pid'      => $pid,
                        ':anio'     => $periodo['anio'],
                        ':mes'      => $periodo['mes'],
                        ':quincena' => $periodo['quincena'],
                        ':fecha'    => $slot['fecha'],
                        ':turno'    => $slot['turno'],
                    ]);
                }
            }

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
     * Alterna un slot individual exacto (fecha, turno) de disponibilidad para un efectivo.
     */
    public static function toggleSlot(
        int $personalId,
        int $anio,
        int $mes,
        int $quincena,
        string $fecha,
        string $turno,
        bool $disponible
    ): bool {
        $periodo = AsignacionModel::infoQuincena($anio, $mes, $quincena);
        $fecha = trim($fecha);
        $turno = strtoupper(trim($turno));

        if ($personalId <= 0 || !in_array($fecha, $periodo['fechas'], true) || !in_array($turno, AsignacionModel::TURNOS, true)) {
            return false;
        }

        if ($disponible) {
            $sql = "INSERT IGNORE INTO disponibilidad (personal_id, anio, mes, quincena, fecha, turno)
                    VALUES (:pid, :anio, :mes, :quincena, :fecha, :turno)";
            return DataBase::execute($sql, [
                ':pid'      => $personalId,
                ':anio'     => $periodo['anio'],
                ':mes'      => $periodo['mes'],
                ':quincena' => $periodo['quincena'],
                ':fecha'    => $fecha,
                ':turno'    => $turno,
            ]);
        }

        $sql = "DELETE FROM disponibilidad
                WHERE personal_id = :pid
                  AND anio = :anio
                  AND mes = :mes
                  AND quincena = :quincena
                  AND fecha = :fecha
                  AND turno = :turno";
        return DataBase::execute($sql, [
            ':pid'      => $personalId,
            ':anio'     => $periodo['anio'],
            ':mes'      => $periodo['mes'],
            ':quincena' => $periodo['quincena'],
            ':fecha'    => $fecha,
            ':turno'    => $turno,
        ]);
    }

    /**
     * Borra toda la disponibilidad cargada para la quincena.
     */
    public static function limpiarQuincena(int $anio, int $mes, int $quincena): bool
    {
        return DataBase::execute(
            "DELETE FROM disponibilidad WHERE anio = :anio AND mes = :mes AND quincena = :quincena",
            [':anio' => $anio, ':mes' => $mes, ':quincena' => $quincena]
        );
    }
}
