<?php

namespace GeojsonLookup;

class GeoHashIndexer
{
    const PRECISION = 6;
    const BASE32 = '0123456789bcdefghjkmnpqrstuvwxyz';

    public function buildFromFeatures($features)
    {
        $index = array();
        foreach ($features as $feature) {
            if (!isset($feature['geometry']['type']) || !isset($feature['geometry']['coordinates'])) {
                continue;
            }
            $type = $feature['geometry']['type'];
            if ($type !== 'MultiPolygon' && $type !== 'Polygon') {
                continue;
            }
            if (!isset($feature['properties']['gb'])) {
                continue;
            }
            $gb = $feature['properties']['gb'];
            if ($gb === null || $gb === '') {
                continue;
            }
            $multi = $type === 'MultiPolygon'
                ? $feature['geometry']['coordinates']
                : array($feature['geometry']['coordinates']);
            $bbox = $this->bboxOfMultiPolygon($multi);
            if ($bbox === null) {
                continue;
            }
            $hashes = $this->hashesForBBox($bbox[0], $bbox[1], $bbox[2], $bbox[3]);
            foreach ($hashes as $hash) {
                $index[$hash][] = $gb;
            }
        }
        foreach ($index as $hash => $gbs) {
            $index[$hash] = array_values(array_unique($gbs));
        }
        return $index;
    }

    private function bboxOfMultiPolygon($multiPolygon)
    {
        $minLng = PHP_FLOAT_MAX;
        $minLat = PHP_FLOAT_MAX;
        $maxLng = -PHP_FLOAT_MAX;
        $maxLat = -PHP_FLOAT_MAX;
        foreach ($multiPolygon as $polygon) {
            foreach ($polygon as $ring) {
                foreach ($ring as $point) {
                    $lng = $point[0];
                    $lat = $point[1];
                    if ($lng < $minLng) $minLng = $lng;
                    if ($lng > $maxLng) $maxLng = $lng;
                    if ($lat < $minLat) $minLat = $lat;
                    if ($lat > $maxLat) $maxLat = $lat;
                }
            }
        }
        if ($minLng > $maxLng) {
            return null;
        }
        return array($minLng, $minLat, $maxLng, $maxLat);
    }

    private function hashesForBBox($minLng, $minLat, $maxLng, $maxLat)
    {
        $hashes = array();
        $width  = $maxLng - $minLng;
        $height = $maxLat - $minLat;
        $lngSteps = max(1, min(40, (int)ceil($width / 0.01)));
        $latSteps = max(1, min(40, (int)ceil($height / 0.01)));
        for ($i = 0; $i <= $lngSteps; $i++) {
            $lng = $minLng + $width * $i / $lngSteps;
            for ($j = 0; $j <= $latSteps; $j++) {
                $lat = $minLat + $height * $j / $latSteps;
                $hashes[] = $this->encode($lat, $lng, self::PRECISION);
            }
        }
        $hashes[] = $this->encode($minLat, $minLng, self::PRECISION);
        $hashes[] = $this->encode($minLat, $maxLng, self::PRECISION);
        $hashes[] = $this->encode($maxLat, $minLng, self::PRECISION);
        $hashes[] = $this->encode($maxLat, $maxLng, self::PRECISION);
        return array_unique($hashes);
    }

    public function encode($lat, $lng, $precision = 6)
    {
        $latMin = -90.0; $latMax = 90.0;
        $lngMin = -180.0; $lngMax = 180.0;
        $hash = '';
        $bit = 0;
        $ch = 0;
        $even = true;
        while (strlen($hash) < $precision) {
            if ($even) {
                $mid = ($lngMin + $lngMax) / 2;
                if ($lng >= $mid) { $ch |= (1 << (4 - $bit)); $lngMin = $mid; }
                else { $lngMax = $mid; }
            } else {
                $mid = ($latMin + $latMax) / 2;
                if ($lat >= $mid) { $ch |= (1 << (4 - $bit)); $latMin = $mid; }
                else { $latMax = $mid; }
            }
            $even = !$even;
            if ($bit < 4) { $bit++; }
            else { $hash .= self::BASE32[$ch]; $bit = 0; $ch = 0; }
        }
        return $hash;
    }
}