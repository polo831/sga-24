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
     * Obtiene todas las disponibilidades de una quincena.
     */
    public static function obtenerPorQuincena(int $anio, int $mes, int $quincena): array
    {
        $sql = "SELECT d.id, d.personal_id, d.anio, d.mes, d.quincena, d.fecha, d.turno,
                       p.nombre AS personal_nombre, p.legajo AS personal_legajo, p.es_encargado
                FROM disponibilidad d
                INNER JOIN personal p ON p.id = d.personal_id
                WHERE d.anio = :anio AND d.mes = :mes AND d.quincena = :quincena
                ORDER BY d.fecha ASC, FIELD(d.turno, 'M', 'T', 'N'), p.es_encargado DESC, p.id ASC";
        $res = DataBase::query($sql, [
            ':anio'     => $anio,
            ':mes'      => $mes,
            ':quincena' => $quincena,
        ]);
        return is_array($res) ? $res : [];
    }

    /**
     * Devuelve mapas indexados para el algoritmo de reparto y la vista de carga/grilla.
     */
    public static function obtenerMapasQuincena(int $anio, int $mes, int $quincena): array
    {
        $rows = self::obtenerPorQuincena($anio, $mes, $quincena);
        $porSlot = [];
        $porPersonal = [];
        $conteoPorPersonal = [];

        foreach ($rows as $row) {
            $pid = (int)$row->personal_id;
            $fecha = $row->fecha;
            $turno = $row->turno;

            $porSlot[$fecha][$turno][] = $pid;
            $porPersonal[$pid][$fecha . '|' . $turno] = true;
            $conteoPorPersonal[$pid] = ($conteoPorPersonal[$pid] ?? 0) + 1;
        }

        return [
            'por_slot'            => $porSlot,
            'por_personal'        => $porPersonal,
            'conteo_por_personal' => $conteoPorPersonal,
            'total_registros'     => count($rows),
        ];
    }

    /**
     * Guarda la disponibilidad de varios efectivos en una quincena dentro de una transacción.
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
                if ($reemplazarExistente) {
                    $stmtDelete->execute([
                        ':pid'      => $pid,
                        ':anio'     => $anio,
                        ':mes'      => $mes,
                        ':quincena' => $quincena,
                    ]);
                }

                foreach ($slots as $slot) {
                    $stmtInsert->execute([
                        ':pid'      => $pid,
                        ':anio'     => $anio,
                        ':mes'      => $mes,
                        ':quincena' => $quincena,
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
     * Alterna un slot individual de disponibilidad para un efectivo.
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
        if ($disponible) {
            $sql = "INSERT IGNORE INTO disponibilidad (personal_id, anio, mes, quincena, fecha, turno)
                    VALUES (:pid, :anio, :mes, :quincena, :fecha, :turno)";
            return DataBase::execute($sql, [
                ':pid'      => $personalId,
                ':anio'     => $anio,
                ':mes'      => $mes,
                ':quincena' => $quincena,
                ':fecha'    => $fecha,
                ':turno'    => $turno,
            ]);
        }

        $sql = "DELETE FROM disponibilidad
                WHERE personal_id = :pid AND fecha = :fecha AND turno = :turno";
        return DataBase::execute($sql, [
            ':pid'   => $personalId,
            ':fecha' => $fecha,
            ':turno' => $turno,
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
