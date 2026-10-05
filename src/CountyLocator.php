<?php

namespace GeojsonLookup;

class CountyLocator
{
    private $geojsonData;
    private $gridIndex;
    private $featuresByGb;
    private $indexer;
    private static $cacheDir = null;

    public function __construct($geojsonPath = null)
    {
        if ($geojsonPath === null || $geojsonPath === '') {
            $geojsonPath = __DIR__ . '/../county.json';
        } elseif (!is_file($geojsonPath)) {
            $geojsonPath = __DIR__ . '/../county.json';
        }
        $jsonContent = @file_get_contents($geojsonPath);
        if ($jsonContent === false) {
            throw new \InvalidArgumentException('无法读取 GeoJSON 文件: ' . $geojsonPath);
        }
        $data = json_decode($jsonContent, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException('无效的JSON文件: ' . json_last_error_msg());
        }
        if (!isset($data['features']) || !is_array($data['features'])) {
            throw new \InvalidArgumentException('无效的GeoJSON格式');
        }
        $this->geojsonData = $data;
        $this->featuresByGb = array();
        foreach ($data['features'] as $feature) {
            if (isset($feature['properties']['gb'])) {
                $gb = $feature['properties']['gb'];
                if ($gb !== null) {
                    $this->featuresByGb[$gb] = $feature;
                }
            }
        }
        $this->indexer = new GeoHashIndexer();
        $this->gridIndex = $this->loadOrBuildIndex($jsonContent, $data['features']);
    }

    public function getGbCode($longitude, $latitude)
    {
        $feature = $this->findFeature($longitude, $latitude);
        if ($feature === null) {
            return null;
        }
        return isset($feature['properties']['gb']) ? $feature['properties']['gb'] : null;
    }

    public function batchGetGbCodes($coordinates)
    {
        $results = array();
        foreach ($coordinates as $coord) {
            if (!isset($coord['lng']) || !isset($coord['lat'])) {
                continue;
            }
            $gbCode = $this->getGbCode($coord['lng'], $coord['lat']);
            $results[] = array(
                'longitude' => $coord['lng'],
                'latitude'  => $coord['lat'],
                'gb_code'   => $gbCode,
            );
        }
        return $results;
    }

    public function getCountyInfo($longitude, $latitude)
    {
        $feature = $this->findFeature($longitude, $latitude);
        if ($feature === null) {
            return null;
        }
        return array(
            'name' => isset($feature['properties']['name']) ? $feature['properties']['name'] : null,
            'gb'   => isset($feature['properties']['gb']) ? $feature['properties']['gb'] : null,
        );
    }

    public static function clearIndexCache()
    {
        $dir = self::getCacheDir();
        $count = 0;
        $files = glob($dir . '/geohash_*.php');
        if ($files === false) {
            $files = array();
        }
        foreach ($files as $file) {
            if (@unlink($file)) {
                $count++;
            }
        }
        return $count;
    }

    private function findFeature($longitude, $latitude)
    {
        $hash = $this->indexer->encode($latitude, $longitude, GeoHashIndexer::PRECISION);
        $candidates = $this->gatherCandidates($hash);
        if (empty($candidates)) {
            return null;
        }
        foreach ($candidates as $gb) {
            if (!isset($this->featuresByGb[$gb])) {
                continue;
            }
            $feature = $this->featuresByGb[$gb];
            $type = isset($feature['geometry']['type']) ? $feature['geometry']['type'] : '';
            $coords = isset($feature['geometry']['coordinates']) ? $feature['geometry']['coordinates'] : array();
            if (PolygonHelper::pointInGeometry($longitude, $latitude, $type, $coords)) {
                return $feature;
            }
        }
        return null;
    }

    private function gatherCandidates($centerHash)
    {
        $candidates = array();
        if (isset($this->gridIndex[$centerHash])) {
            foreach ($this->gridIndex[$centerHash] as $gb) {
                $candidates[$gb] = true;
            }
        }
        foreach ($this->neighborHashes($centerHash) as $nHash) {
            if (isset($this->gridIndex[$nHash])) {
                foreach ($this->gridIndex[$nHash] as $gb) {
                    $candidates[$gb] = true;
                }
            }
        }
        return array_keys($candidates);
    }

    private function neighborHashes($hash)
    {
        if (strlen($hash) < 2) {
            return array();
        }
        $prefix   = substr($hash, 0, -1);
        $lastChar = substr($hash, -1);
        $base32   = '0123456789bcdefghjkmnpqrstuvwxyz';
        $idx      = strpos($base32, $lastChar);
        if ($idx === false) {
            return array();
        }
        $neighbors = array();
        for ($d = -2; $d <= 2; $d++) {
            if ($d === 0) {
                continue;
            }
            $ni = $idx + $d;
            if ($ni >= 0 && $ni < 32) {
                $neighbors[] = $prefix . $base32[$ni];
            }
        }
        return $neighbors;
    }

    private function loadOrBuildIndex($jsonContent, $features)
    {
        $contentHash = md5($jsonContent);
        $cacheDir = self::getCacheDir();
        $cachePath = $cacheDir . '/geohash_' . $contentHash . '.php';
        if (is_file($cachePath)) {
            $cached = @include $cachePath;
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }
        }
        $index = $this->indexer->buildFromFeatures($features);
        if (is_writable($cacheDir)) {
            @file_put_contents(
                $cachePath,
                "<?php\nreturn " . var_export($index, true) . ";\n"
            );
        }
        return $index;
    }

    private static function getCacheDir()
    {
        if (self::$cacheDir !== null) {
            return self::$cacheDir;
        }
        $dir = sys_get_temp_dir() . '/geo-county-cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_writable($dir)) {
            $dir = __DIR__ . '/../data';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }
        self::$cacheDir = $dir;
        return $dir;
    }
}