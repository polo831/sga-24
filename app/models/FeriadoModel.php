<?php

namespace app\models;

use \DataBase;
use \Model;

class FeriadoModel extends Model
{
    protected $table = 'feriados';
    protected $primaryKey = 'fecha';

    /**
     * Lista todos los feriados ordenados descendentemente.
     */
    public static function obtenerTodos(): array
    {
        $sql = "SELECT fecha, descripcion FROM feriados ORDER BY fecha DESC";
        $res = DataBase::query($sql);
        return is_array($res) ? $res : [];
    }

    /**
     * Devuelve un mapa ['YYYY-MM-DD' => 'Descripción'] dentro del rango de fechas.
     */
    public static function obtenerMapaPorRango(string $fechaInicio, string $fechaFin): array
    {
        $sql = "SELECT fecha, descripcion
                FROM feriados
                WHERE fecha BETWEEN :inicio AND :fin
                ORDER BY fecha ASC";
        $rows = DataBase::query($sql, [
            ':inicio' => $fechaInicio,
            ':fin'    => $fechaFin,
        ]);

        $mapa = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $mapa[$row->fecha] = $row->descripcion;
            }
        }
        return $mapa;
    }

    /**
     * Crea o actualiza un feriado.
     */
    public static function guardar(string $fecha, string $descripcion): bool
    {
        $sql = "INSERT INTO feriados (fecha, descripcion)
                VALUES (:fecha, :descripcion)
                ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion)";
        return DataBase::execute($sql, [
            ':fecha'       => $fecha,
            ':descripcion' => trim($descripcion),
        ]);
    }

    /**
     * Elimina un feriado por fecha.
     */
    public static function eliminar(string $fecha): bool
    {
        return DataBase::execute("DELETE FROM feriados WHERE fecha = :fecha", [
            ':fecha' => $fecha,
        ]);
    }
}
