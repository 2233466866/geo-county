<?php

namespace GeojsonLookup;

class CountyLocator
{
    private static $shared = null;

    public function __construct()
    {
        if (self::$shared !== null) {
            return;
        }
        $data = json_decode(file_get_contents(__DIR__ . '/../county.json'), true);
        $bboxes = json_decode(file_get_contents(__DIR__ . '/../around.json'), true);
        $features = array();
        foreach ($data['features'] as $f) {
            $gb = $f['properties']['gb'];
            if ($gb === null || $gb === '') {
                continue;
            }
            $features[$gb] = array(
                'gb'     => $gb,
                'name'   => isset($f['properties']['name']) ? $f['properties']['name'] : null,
                'type'   => $f['geometry']['type'],
                'coords' => $f['geometry']['coordinates'],
            );
        }
        unset($data);
        $bboxList = array();
        foreach ($bboxes as $gb => $b) {
            if (isset($features[$gb])) {
                $bboxList[(string)$gb] = $b;
            }
        }
        self::$shared = array(
            'features' => $features,
            'bboxes'   => $bboxList,
        );
    }

    public function getGbCode($longitude, $latitude)
    {
        $f = $this->findFeature($longitude, $latitude);
        return $f === null ? null : $f['gb'];
    }

    public function batchGetGbCodes($coordinates)
    {
        $results = array();
        foreach ($coordinates as $coord) {
            if (!isset($coord['lng']) || !isset($coord['lat'])) {
                continue;
            }
            $results[] = array(
                'longitude' => $coord['lng'],
                'latitude'  => $coord['lat'],
                'gb_code'   => $this->getGbCode($coord['lng'], $coord['lat']),
            );
        }
        return $results;
    }

    public function getCountyInfo($longitude, $latitude)
    {
        $f = $this->findFeature($longitude, $latitude);
        if ($f === null) {
            return null;
        }
        return array('name' => $f['name'], 'gb' => $f['gb']);
    }

    public static function clearIndexCache()
    {
        if (self::$shared === null) {
            return 0;
        }
        self::$shared = null;
        return 1;
    }

    private function findFeature($longitude, $latitude)
    {
        $shared = self::$shared;

        $candidateGbs = array();
        foreach ($shared['bboxes'] as $gb => $b) {
            if ($longitude >= $b[0] && $longitude <= $b[2] && $latitude >= $b[1] && $latitude <= $b[3]) {
                $candidateGbs[] = $gb;
            }
        }
        if (empty($candidateGbs)) {
            return null;
        }

        foreach ($candidateGbs as $gb) {
            $f = $shared['features'][$gb];
            if (PolygonHelper::pointInGeometry($longitude, $latitude, $f['type'], $f['coords'])) {
                return $f;
            }
        }
        return null;
    }
}