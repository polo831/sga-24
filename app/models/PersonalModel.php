<?php

namespace app\models;

use \DataBase;
use \Model;

class PersonalModel extends Model
{
    protected $table = 'personal';
    protected $primaryKey = 'id';

    /**
     * Obtiene la nómina de efectivos ordenada con el encargado primero.
     */
    public static function obtenerTodos(bool $soloActivos = false): array
    {
        $where = $soloActivos ? 'WHERE activo = 1' : '';
        $sql = "SELECT id, legajo, nombre, es_encargado, cupo_quincena, prioriza_extra, activo, creado_en
                FROM personal
                {$where}
                ORDER BY es_encargado DESC, id ASC";
        $res = DataBase::query($sql);
        return is_array($res) ? $res : [];
    }

    /**
     * Obtiene al encargado activo.
     */
    public static function obtenerEncargado(): ?object
    {
        $sql = "SELECT * FROM personal WHERE es_encargado = 1 AND activo = 1 ORDER BY id ASC LIMIT 1";
        $row = DataBase::getRecord($sql);
        return $row ?: null;
    }

    /**
     * Actualiza datos de un efectivo.
     */
    public static function actualizar(
        int $id,
        ?string $legajo,
        string $nombre,
        int $esEncargado,
        ?int $cupoQuincena,
        int $priorizaExtra,
        int $activo
    ): bool {
        $sql = "UPDATE personal
                SET legajo = :legajo,
                    nombre = :nombre,
                    es_encargado = :es_encargado,
                    cupo_quincena = :cupo_quincena,
                    prioriza_extra = :prioriza_extra,
                    activo = :activo
                WHERE id = :id";

        return DataBase::execute($sql, [
            ':legajo'         => $legajo !== '' ? $legajo : null,
            ':nombre'         => $nombre,
            ':es_encargado'   => $esEncargado ? 1 : 0,
            ':cupo_quincena'  => $cupoQuincena,
            ':prioriza_extra' => $priorizaExtra ? 1 : 0,
            ':activo'         => $activo ? 1 : 0,
            ':id'             => $id,
        ]);
    }

    /**
     * Normaliza un texto para comparación flexible (sin tildes, minúsculas, espacios colapsados).
     */
    public static function normalizarTexto(string $texto): string
    {
        $texto = trim($texto);
        $reemplazos = [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'Á' => 'a', 'À' => 'a', 'Ä' => 'a', 'Â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e', 'É' => 'e', 'È' => 'e', 'Ë' => 'e', 'Ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i', 'Í' => 'i', 'Ì' => 'i', 'Ï' => 'i', 'Î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'Ó' => 'o', 'Ò' => 'o', 'Ö' => 'o', 'Ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u', 'Ú' => 'u', 'Ù' => 'u', 'Ü' => 'u', 'Û' => 'u',
            'ñ' => 'n', 'Ñ' => 'n',
        ];
        $texto = strtr($texto, $reemplazos);
        $texto = strtolower($texto);
        $texto = preg_replace('/[^a-z0-9\s]/', ' ', $texto);
        $texto = preg_replace('/\s+/', ' ', $texto);
        return trim($texto);
    }

    /**
     * Busca un efectivo activo a partir de su apellido, nombre completo o legajo.
     * Devuelve ['match' => object|null, 'ambiguo' => bool, 'candidatos' => array].
     */
    public static function buscarPorIdentificador(string $identificador, ?array $listaActivos = null): array
    {
        $efectivos = $listaActivos ?? self::obtenerTodos(true);
        $needle = self::normalizarTexto($identificador);
        if ($needle === '') {
            return ['match' => null, 'ambiguo' => false, 'candidatos' => []];
        }

        $needleNoZero = ltrim($needle, '0');

        // 1. Coincidencia exacta por legajo o nombre completo normalizado
        foreach ($efectivos as $p) {
            $legajoNorm = self::normalizarTexto((string)($p->legajo ?? ''));
            $nombreNorm = self::normalizarTexto($p->nombre);
            if ($legajoNorm !== '' && ($legajoNorm === $needle || ltrim($legajoNorm, '0') === $needleNoZero)) {
                return ['match' => $p, 'ambiguo' => false, 'candidatos' => [$p]];
            }
            if ($nombreNorm === $needle) {
                return ['match' => $p, 'ambiguo' => false, 'candidatos' => [$p]];
            }
            if ($legajoNorm !== '' && $nombreNorm !== '' && $needle === ($legajoNorm . ' ' . $nombreNorm)) {
                return ['match' => $p, 'ambiguo' => false, 'candidatos' => [$p]];
            }
        }

        // 2. Coincidencia por palabra exacta (ej. Apellido) o alias "encargado"
        if (in_array($needle, ['encargado', 'vos', 'yo', 'jefe'], true)) {
            foreach ($efectivos as $p) {
                if ((int)$p->es_encargado === 1) {
                    return ['match' => $p, 'ambiguo' => false, 'candidatos' => [$p]];
                }
            }
        }

        $exactWordMatches = [];
        foreach ($efectivos as $p) {
            $palabras = explode(' ', self::normalizarTexto($p->nombre));
            if (in_array($needle, $palabras, true)) {
                $exactWordMatches[] = $p;
            }
        }
        if (count($exactWordMatches) === 1) {
            return ['match' => $exactWordMatches[0], 'ambiguo' => false, 'candidatos' => $exactWordMatches];
        }
        if (count($exactWordMatches) > 1) {
            return ['match' => null, 'ambiguo' => true, 'candidatos' => $exactWordMatches];
        }

        // 3. Coincidencia parcial por subcadena (ej: "02" -> "Efectivo 02", "Gonz" -> "Gonzalez")
        $partialMatches = [];
        foreach ($efectivos as $p) {
            $nombreNorm = self::normalizarTexto($p->nombre);
            if (strpos($nombreNorm, $needle) !== false) {
                $partialMatches[] = $p;
            }
        }

        if (count($partialMatches) === 1) {
            return ['match' => $partialMatches[0], 'ambiguo' => false, 'candidatos' => $partialMatches];
        }

        return [
            'match'      => null,
            'ambiguo'    => count($partialMatches) > 1,
            'candidatos' => $partialMatches,
        ];
    }
}
