<?php

require __DIR__ . '/vendor/autoload.php';

use GeojsonLookup\GeoHashIndexer;

$geojsonPath = isset($argv[1]) ? $argv[1] : __DIR__ . '/county.json';
if (!is_file($geojsonPath)) {
    fwrite(STDERR, "GeoJSON 文件不存在: {$geojsonPath}\n");
    exit(1);
}
$content = file_get_contents($geojsonPath);
$data = json_decode($content, true);
if (!isset($data['features']) || !is_array($data['features'])) {
    fwrite(STDERR, "无效的 GeoJSON 格式\n");
    exit(1);
}
$indexer = new GeoHashIndexer();
$index = $indexer->buildFromFeatures($data['features']);
$cacheDir = sys_get_temp_dir() . '/geo-county-cache';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}
$hash = md5($content);
$path = $cacheDir . '/geohash_' . $hash . '.php';
file_put_contents($path, "<?php\nreturn " . var_export($index, true) . ";\n");
echo "索引生成完成\n";
echo "  源文件: {$geojsonPath}\n";
echo "  网格数: " . count($index) . "\n";
echo "  缓存:   {$path}\n";