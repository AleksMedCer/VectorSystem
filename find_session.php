<?php
header('Content-Type: text/plain; charset=utf-8');

$possible_paths = [
    __DIR__ . '/_session.php',
    __DIR__ . '/VectorSystem/_session.php', 
    __DIR__ . '/../_session.php',
    __DIR__ . '/../../_session.php',
    __DIR__ . '/../../../_session.php',
];

echo "Buscando _session.php...\n\n";

foreach ($possible_paths as $path) {
    echo "Probando: $path\n";
    if (file_exists($path)) {
        echo "✓ ENCONTRADO en: $path\n";
        break;
    } else {
        echo "✗ No existe\n";
    }
    echo "---\n";
}

echo "\nDirectorio actual: " . __DIR__ . "\n";