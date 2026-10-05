<?php

namespace GeojsonLookup;

class PolygonHelper
{
    public static function pointInGeometry($longitude, $latitude, $type, $coordinates)
    {
        switch ($type) {
            case 'Polygon':
                return self::pointInPolygonWithHoles($longitude, $latitude, $coordinates);
            case 'MultiPolygon':
                return self::pointInMultiPolygon($longitude, $latitude, $coordinates);
            default:
                return false;
        }
    }

    public static function pointInMultiPolygon($longitude, $latitude, $multiPolygon)
    {
        foreach ($multiPolygon as $polygon) {
            if (self::pointInPolygonWithHoles($longitude, $latitude, $polygon)) {
                return true;
            }
        }
        return false;
    }

    public static function pointInPolygonWithHoles($longitude, $latitude, $polygon)
    {
        if (empty($polygon) || !isset($polygon[0])) {
            return false;
        }
        if (!self::pointInPolygon($longitude, $latitude, $polygon[0])) {
            return false;
        }
        $holeCount = count($polygon);
        for ($i = 1; $i < $holeCount; $i++) {
            if (self::pointInPolygon($longitude, $latitude, $polygon[$i])) {
                return false;
            }
        }
        return true;
    }

    public static function pointInPolygon($longitude, $latitude, $polygon)
    {
        $n = count($polygon);
        if ($n < 3) {
            return false;
        }
        $inside = false;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i][0];
            $yi = $polygon[$i][1];
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];
            if (($yi > $latitude) === ($yj > $latitude)) {
                continue;
            }
            $intersect = ($longitude < ($xj - $xi) * ($latitude - $yi) / ($yj - $yi) + $xi);
            if ($intersect) {
                $inside = !$inside;
            }
        }
        return $inside;
    }
}