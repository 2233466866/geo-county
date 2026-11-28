<?php
$countyPath = __DIR__ . '/county.json';
$aroundPath = __DIR__ . '/around.json';
$data = json_decode(file_get_contents($countyPath), true);
$around = array();
foreach ($data['features'] as $f) {
    $gb = $f['properties']['gb'];
    if ($gb === '' || $gb === null) continue;
    $minLng = PHP_FLOAT_MAX;
    $minLat = PHP_FLOAT_MAX;
    $maxLng = -PHP_FLOAT_MAX;
    $maxLat = -PHP_FLOAT_MAX;
    foreach ($f['geometry']['coordinates'] as $polygon) {
        foreach ($polygon as $ring) {
            foreach ($ring as $pt) {
                if ($pt[0] < $minLng) $minLng = $pt[0];
                if ($pt[0] > $maxLng) $maxLng = $pt[0];
                if ($pt[1] < $minLat) $minLat = $pt[1];
                if ($pt[1] > $maxLat) $maxLat = $pt[1];
            }
        }
    }
    $around[(string)$gb] = array(
        round($minLng, 6), round($minLat, 6),
        round($maxLng, 6), round($maxLat, 6),
    );
}
file_put_contents($aroundPath, json_encode($around));
