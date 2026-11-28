<?php

// This edits only the disposable CI manifest, never the published package policy.
$manifest = json_decode(file_get_contents('composer.json'), true, 512, JSON_THROW_ON_ERROR);
$laravel = $manifest['require']['laravel/framework'];
if (!in_array($laravel, ['12.*', '13.*'], true)) {
    throw new RuntimeException('Expected an explicitly selected Laravel test lane.');
}

// Test releases, rather than silently resolving an unaudited development branch.
$manifest['minimum-stability'] = 'stable';
file_put_contents('composer.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
