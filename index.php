<?php
// --- CONFIGURACIÓN ---
$claveAcceso = 'CambiaEstaClave123'; // Cambia esto por tu contraseña
$carpetaSubidas = __DIR__ . '/subidas/';
$urlSubidas = 'subidas/';

session_start();

// Cerrar sesión
if (isset($_GET['salir'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Iniciar sesión
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clave'])) {
    if (hash_equals($claveAcceso, $_POST['clave'])) {
        $_SESSION['autenticado'] = true;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Contraseña incorrecta.';
    }
}

$autenticado = !empty($_SESSION['autenticado']);
$mensaje = '';

// Acciones autenticadas
if ($autenticado) {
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

    // 3. Actualizar código desde GitHub (git pull)
    if (isset($_POST['actualizar_git'])) {
        $salida = shell_exec('git pull origin main 2>&1');
        $mensaje = 'Actualización de GitHub: ' . htmlspecialchars($salida ?: 'Listo');
    }
}

// Formatear tamaño legibles (KB / MB)
function formatearTamano($bytes) {
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    return round($bytes / 1024, 1) . ' KB';
}

// Listar archivos
$archivos = [];
if ($autenticado && is_dir($carpetaSubidas)) {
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
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            background: #f1f5f9;
            color: #0f172a;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem 1.5rem;
        }
        .topbar-inner, .container {
            max-width: 900px;
            margin: 0 auto;
        }
        .topbar-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .container {
            padding: 2rem 1.5rem;
        }
        h1 {
            font-size: 1.35rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #0f172a;
        }
        .acciones-top {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }
        .fila-subida {
            display: flex;
            gap: 0.75rem;
            align-items: center;
            flex-wrap: wrap;
        }
        input[type="password"] {
            flex: 1;
            min-width: 220px;
            padding: 0.65rem 0.9rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            background: #f8fafc;
            color: #0f172a;
        }
        input[type="file"] {
            flex: 1;
            min-width: 240px;
            padding: 0.45rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            color: #334155;
            font-size: 0.95rem;
        }
        input[type="file"]::file-selector-button {
            background: #e2e8f0;
            color: #1e293b;
            border: none;
            padding: 0.45rem 0.85rem;
            border-radius: 6px;
            margin-right: 0.75rem;
            font-weight: 500;
            cursor: pointer;
        }
        button, .btn {
            padding: 0.6rem 1.05rem;
            border: none;
            border-radius: 8px;
            font-size: 0.92rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: opacity 0.15s;
        }
        button:hover, .btn:hover { opacity: 0.9; }
        .btn-primary { background: #2563eb; color: #ffffff; }
        .btn-secondary { background: #e2e8f0; color: #1e293b; }
        .btn-git { background: #10b981; color: #ffffff; }
        .btn-danger {
            background: #ef4444;
            color: #ffffff;
            font-size: 0.82rem;
            padding: 0.38rem 0.75rem;
            border-radius: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            text-align: left;
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
            font-size: 0.9rem;
            font-weight: 600;
        }
        td {
            padding: 0.85rem 0.5rem;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 0.93rem;
            word-break: break-all;
        }
        tr:last-child td { border-bottom: none; }
        td a.archivo-link {
            color: #2563eb;
            text-decoration: none;
            font-weight: 500;
        }
        td a.archivo-link:hover { text-decoration: underline; }
        .msg {
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.25rem;
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
            font-size: 0.93rem;
        }
        .err {
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.25rem;
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            font-size: 0.93rem;
        }
        .footer {
            text-align: center;
            color: #64748b;
            font-size: 0.82rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>

<?php if (!$autenticado): ?>
    <div class="container" style="max-width: 440px; margin-top: 4rem;">
        <div class="card">
            <h1 style="margin-bottom: 1rem;">🔒 Acceso al servidor</h1>
            <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="POST" class="fila-subida">
                <input type="password" name="clave" placeholder="Contraseña" required>
                <button type="submit" class="btn-primary">Entrar</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <header class="topbar">
        <div class="topbar-inner">
            <h1>🗂️ Mis Archivos</h1>
            <div class="acciones-top">
                <a href="index.php" class="btn btn-secondary">↻ Actualizar lista</a>
                <form method="POST" style="margin:0;">
                    <button type="submit" name="actualizar_git" class="btn-git">⬇ Actualizar desde GitHub</button>
                </form>
                <a href="?salir=1" class="btn btn-secondary">Salir</a>
            </div>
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
        </div>

        <div class="card">
            <?php if (empty($archivos)): ?>
                <p style="color: #64748b; margin: 0;">No hay archivos subidos todavía.</p>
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
<?php endif; ?>

</body>
</html>
