<?php
require_once __DIR__ . '/config.php';

$error = '';
$mensaje = '';

if (!is_dir($carpetaSubidas)) {
    mkdir($carpetaSubidas, 0755, true);
}

// 1. Subir archivo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo'])) {
    $archivo = $_FILES['archivo'];
    if ($archivo['error'] === UPLOAD_ERR_OK) {
        $nombreOriginal = basename($archivo['name']);
        $nombreLimpio = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreOriginal);
        $destino = $carpetaSubidas . time() . '_' . $nombreLimpio;

        if (move_uploaded_file($archivo['tmp_name'], $destino)) {
            $mensaje = 'Archivo subido correctamente.';
        } else {
            $error = 'No se pudo guardar el archivo. Revisa permisos de carpeta.';
        }
    } else {
        $error = 'Error al subir (código: ' . $archivo['error'] . '). Revisa el límite de tamaño en PHP.';
    }
}

// 2. Eliminar archivo
if (isset($_GET['eliminar'])) {
    $objetivo = basename($_GET['eliminar']);
    $ruta = $carpetaSubidas . $objetivo;
    if (is_file($ruta) && $objetivo !== '.htaccess') {
        unlink($ruta);
        header('Location: index.php');
        exit;
    }
}

// Formatear tamaño legible (KB / MB)
function formatearTamano($bytes) {
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    return round($bytes / 1024, 1) . ' KB';
}

// Listar archivos
$archivos = [];
if (is_dir($carpetaSubidas)) {
    foreach (scandir($carpetaSubidas) as $item) {
        if ($item === '.' || $item === '..' || $item === '.htaccess') continue;
        $ruta = $carpetaSubidas . $item;
        if (is_file($ruta)) {
            $archivos[] = [
                'nombre' => $item,
                'tamano' => formatearTamano(filesize($ruta)),
                'fecha'  => date('Y-m-d H:i', filemtime($ruta))
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Archivos</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <header class="topbar">
        <div class="topbar-inner">
            <h1>🗂️ Mis Archivos</h1>
        </div>
    </header>

    <main class="container">
        <?php if ($mensaje): ?><div class="msg"><?= $mensaje ?></div><?php endif; ?>
        <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="card">
            <form method="POST" enctype="multipart/form-data" class="fila-subida">
                <input type="file" name="archivo" required>
                <button type="submit" class="btn-primary">Subir archivo</button>
            </form>
            <div class="fila-actualizar">
                <a href="index.php" class="btn btn-secondary">↻ Actualizar lista</a>
            </div>
        </div>

        <div class="card">
            <?php if (empty($archivos)): ?>
                <p class="empty-text">No hay archivos subidos todavía.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Archivo</th>
                            <th>Tamaño</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($archivos as $f): ?>
                            <tr>
                                <td>
                                    <a class="archivo-link" href="<?= $urlSubidas . rawurlencode($f['nombre']) ?>" target="_blank">
                                        📄 <?= htmlspecialchars($f['nombre']) ?>
                                    </a>
                                </td>
                                <td><?= $f['tamano'] ?></td>
                                <td><?= $f['fecha'] ?></td>
                                <td>
                                    <a href="?eliminar=<?= rawurlencode($f['nombre']) ?>" class="btn-danger" onclick="return confirm('¿Eliminar este archivo?')">Borrar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="footer">Servidor de Archivos • Almacenamiento local</div>
    </main>

</body>
</html>
