<?php
session_start();
require_once 'config.php';
require_once 'acciones.php';

$archivos = [];
$peso_total = 0;

if (!empty($_SESSION['autenticado'])) {
    $lista = array_diff(scandir($CARPETA_SUBIDAS), ['.', '..', '.htaccess']);
    foreach ($lista as $item) {
        $ruta = $CARPETA_SUBIDAS . $item;
        $peso = filesize($ruta);
        $peso_total += $peso;
        $ext = pathinfo($item, PATHINFO_EXTENSION);
        $archivos[] = [
            'nombre' => $item,
            'peso' => formatearTamano($peso),
            'fecha' => date("d/m/Y", filemtime($ruta)),
            'ext' => $ext ?: 'FILE',
            'categoria' => obtenerCategoria($ext),
            'url' => $URL_SUBIDAS . rawurlencode($item)
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nube GitHub</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php if (empty($_SESSION['autenticado'])): ?>
    <div class="login-wrapper">
        <div class="login-card">
            <h2>Nube Privada</h2>
            <p style="color: var(--text-gray); font-size: 0.9rem; margin-top: 6px;">Ingresa tu clave de acceso</p>
            <?php if (!empty($error)): ?>
                <div class="alert alert-error" style="margin-top: 12px;"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="password" name="password" placeholder="Contraseña..." required autofocus>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Acceder</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="app-layout">
        <!-- BARRA LATERAL -->
        <aside class="sidebar">
            <div>
                <div class="brand">☁️ Mi Nube</div>
                <div class="nav-label">Categorías</div>
                <button class="filter-btn active" data-filter="todos">Todos los archivos</button>
                <button class="filter-btn" data-filter="imagen">Imágenes</button>
                <button class="filter-btn" data-filter="video">Videos</button>
                <button class="filter-btn" data-filter="documento">Documentos</button>
                <button class="filter-btn" data-filter="otro">Otros / ZIP</button>

                <div class="storage-box">
                    <strong>Resumen</strong>
                    <p style="color: var(--text-gray); margin-top: 4px;">
                        <?php echo count($archivos); ?> archivos<br>
                        <?php echo formatearTamano($peso_total); ?> usados
                    </p>
                </div>
            </div>

            <div class="sidebar-footer">
                <form method="POST">
                    <button type="submit" name="actualizar_git" class="btn" style="width: 100%;">
                        🔄 Actualizar GitHub
                    </button>
                </form>
                <a href="?salir=1" class="btn">Cerrar sesión</a>
            </div>
        </aside>

        <!-- ÁREA PRINCIPAL -->
        <main class="workspace">
            <div class="topbar">
                <input type="text" id="searchInput" class="search-input" placeholder="Buscar por nombre...">

                <form method="POST" enctype="multipart/form-data" class="upload-form-inline">
                    <input type="file" name="archivos[]" multiple required style="font-size: 0.85rem;">
                    <button type="submit" class="btn btn-primary">+ Subir</button>
                </form>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>"><?php echo $mensaje; ?></div>
            <?php endif; ?>

            <?php if (empty($archivos)): ?>
                <div style="text-align: center; padding: 60px 20px; background: #fff; border: 1px solid var(--border); border-radius: 12px; color: var(--text-gray);">
                    No hay archivos guardados todavía. Sube el primero arriba.
                </div>
            <?php else: ?>
                <div class="files-grid">
                    <?php foreach ($archivos as $f): ?>
                        <div class="file-card" data-name="<?php echo htmlspecialchars($f['nombre']); ?>" data-category="<?php echo $f['categoria']; ?>">
                            <div class="card-preview">
                                <?php if ($f['categoria'] === 'imagen'): ?>
                                    <img src="<?php echo $f['url']; ?>" alt="<?php echo htmlspecialchars($f['nombre']); ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="ext-badge"><?php echo htmlspecialchars($f['ext']); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <div class="card-title" title="<?php echo htmlspecialchars($f['nombre']); ?>">
                                    <?php echo htmlspecialchars($f['nombre']); ?>
                                </div>
                                <div class="card-meta"><?php echo $f['peso']; ?> • <?php echo $f['fecha']; ?></div>
                            </div>
                            <div class="card-actions">
                                <a href="<?php echo $f['url']; ?>" target="_blank" class="btn">Ver</a>
                                <a href="<?php echo $f['url']; ?>" download class="btn btn-primary">Bajar</a>
                                <a href="?eliminar=<?php echo urlencode($f['nombre']); ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar archivo?');">Borrar</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <script src="app.js"></script>
<?php endif; ?>

</body>
</html>
