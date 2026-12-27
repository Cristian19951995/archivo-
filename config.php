<?php
$CLAVE_ACCESO = 'TuClaveSegura2026'; // ¡Cámbiala antes de subir!
$CARPETA_SUBIDAS = __DIR__ . '/subidas/';
$URL_SUBIDAS = 'subidas/';

if (!is_dir($CARPETA_SUBIDAS)) {
    mkdir($CARPETA_SUBIDAS, 0755, true);
}

function formatearTamano($bytes) {
    $unidades = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($unidades) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $unidades[$i];
}

function obtenerCategoria($extension) {
    $ext = strtolower($extension);
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) return 'imagen';
    if (in_array($ext, ['mp4', 'webm', 'mov', 'avi', 'mkv'])) return 'video';
    if (in_array($ext, ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'ppt', 'pptx'])) return 'documento';
    return 'otro';
}
?>
