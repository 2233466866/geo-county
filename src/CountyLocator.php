<?php

namespace GeojsonLookup;

class CountyLocator
{
    private static $shared = null;
    private static $neighbors = null;

    public function __construct()
    {
        if (self::$shared !== null) {
            return;
        }
        $data = json_decode(file_get_contents(__DIR__ . '/../county.json'), true);
        $bboxes = json_decode(file_get_contents(__DIR__ . '/../around.json'), true);
        $featuresByGb = array();
        foreach ($data['features'] as $f) {
            $gb = $f['properties']['gb'];
            if ($gb === null || $gb === '') {
                continue;
            }
            $featuresByGb[$gb] = array(
                'gb'     => $gb,
                'name'   => isset($f['properties']['name']) ? $f['properties']['name'] : null,
                'type'   => $f['geometry']['type'],
                'coords' => $f['geometry']['coordinates'],
                'bbox'   => isset($bboxes[$gb]) ? $bboxes[$gb] : null,
            );
        }
        $indexer = new GeoHashIndexer();
        self::$shared = array(
            'indexer'      => $indexer,
            'gridIndex'    => $indexer->buildFromFeatures($data['features']),
            'featuresByGb' => $featuresByGb,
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
        $hash = self::$shared['indexer']->encode($latitude, $longitude, GeoHashIndexer::PRECISION);
        $gridIndex    = self::$shared['gridIndex'];
        $featuresByGb = self::$shared['featuresByGb'];
        $seen = array();
        $gbList = array();
        if (isset($gridIndex[$hash])) {
            foreach ($gridIndex[$hash] as $gb) {
                if (!isset($seen[$gb])) {
                    $seen[$gb] = true;
                    $gbList[] = $gb;
                }
            }
        }
        foreach ($this->neighborHashes($hash) as $nHash) {
            if (!isset($gridIndex[$nHash])) {
                continue;
            }
            foreach ($gridIndex[$nHash] as $gb) {
                if (!isset($seen[$gb])) {
                    $seen[$gb] = true;
                    $gbList[] = $gb;
                }
            }
        }
        foreach ($gbList as $gb) {
            $f = $featuresByGb[$gb];
            if ($f['bbox'] !== null) {
                $b = $f['bbox'];
                if ($longitude < $b[0] || $longitude > $b[2] || $latitude < $b[1] || $latitude > $b[3]) {
                    continue;
                }
            }
            if (PolygonHelper::pointInGeometry($longitude, $latitude, $f['type'], $f['coords'])) {
                return $f;
            }
        }
        return null;
    }

    private function neighborHashes($hash)
    {
        if (self::$neighbors === null) {
            $table = array();
            for ($i = 0; $i < 32; $i++) {
                $list = array();
                for ($d = -2; $d <= 2; $d++) {
                    if ($d === 0) {
                        continue;
                    }
                    $ni = $i + $d;
                    if ($ni >= 0 && $ni < 32) {
                        $list[] = GeoHashIndexer::BASE32[$ni];
                    }
                }
                $table[GeoHashIndexer::BASE32[$i]] = $list;
            }
            self::$neighbors = $table;
        }
        if (strlen($hash) < 2) {
            return array();
        }
        $last = substr($hash, -1);
        if (!isset(self::$neighbors[$last])) {
            return array();
        }
        $prefix = substr($hash, 0, -1);
        $result = array();
        foreach (self::$neighbors[$last] as $c) {
            $result[] = $prefix . $c;
        }
        return $result;
    }
}