<?php
function cache_file($key) {
    $dir = __DIR__ . '/../cache';
    if (!is_dir($dir)) @mkdir($dir, 0777, true);
    return $dir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) . '.json';
}

function cache_get($key, $ttl = 60) {
    $f = cache_file($key);
    if (!is_file($f)) return null;
    if ((time() - filemtime($f)) > $ttl) return null;
    $raw = @file_get_contents($f);
    if ($raw === false) return null;
    $data = json_decode($raw, true);
    return $data;
}

function cache_set($key, $data) {
    $f = cache_file($key);
    @file_put_contents($f, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function cache_clear() {
    $dir = __DIR__ . '/../cache';
    if (!is_dir($dir)) return;
    foreach (glob($dir . '/*.json') as $f) @unlink($f);
}
