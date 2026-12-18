<?php

namespace app\models;

use \DataBase;
use \Model;
use \Throwable;

class ResumenQuincenaModel extends Model
{
    protected $table = 'resumen_quincena';
    protected $primaryKey = 'id';

    /**
     * Obtiene el resumen de turnos y extras por personal_id para una quincena.
     * Devuelve mapa [personal_id => object{total_turnos, total_extras}].
     */
    public static function obtenerMapaPorQuincena(int $anio, int $mes, int $quincena): array
    {
        $sql = "SELECT personal_id, total_turnos, total_extras
                FROM resumen_quincena
                WHERE anio = :anio AND mes = :mes AND quincena = :quincena";
        $rows = DataBase::query($sql, [
            ':anio'     => $anio,
            ':mes'      => $mes,
            ':quincena' => $quincena,
        ]);

        $mapa = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $mapa[(int)$row->personal_id] = $row;
            }
        }
        return $mapa;
    }

    /**
     * Recalcula y persiste resumen_quincena a partir de las asignaciones reales de la quincena.
     */
    public static function recalcularQuincena(int $anio, int $mes, int $quincena, ?\PDO $pdoExterno = null): bool
    {
        $pdo = $pdoExterno ?? DataBase::connection();
        if (!($pdo instanceof \PDO)) {
            return false;
        }

        $sql = "SELECT p.id AS personal_id,
                       COUNT(a.id) AS total_turnos,
                       COALESCE(SUM(a.es_extra), 0) AS total_extras
                FROM personal p
                LEFT JOIN asignaciones a
                       ON a.personal_id = p.id
                      AND a.anio = :anio
                      AND a.mes = :mes
                      AND a.quincena = :quincena
                GROUP BY p.id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':anio'     => $anio,
            ':mes'      => $mes,
            ':quincena' => $quincena,
        ]);
        $totales = $stmt->fetchAll(\PDO::FETCH_OBJ);

        $stmtUpsert = $pdo->prepare(
            "INSERT INTO resumen_quincena (personal_id, anio, mes, quincena, total_turnos, total_extras)
             VALUES (:pid, :anio, :mes, :quincena, :total_turnos, :total_extras)
             ON DUPLICATE KEY UPDATE
                total_turnos = VALUES(total_turnos),
                total_extras = VALUES(total_extras)"
        );

        foreach ($totales as $row) {
            $stmtUpsert->execute([
                ':pid'          => (int)$row->personal_id,
                ':anio'         => $anio,
                ':mes'          => $mes,
                ':quincena'     => $quincena,
                ':total_turnos' => (int)$row->total_turnos,
                ':total_extras' => (int)$row->total_extras,
            ]);
        }

        return true;
    }
}
