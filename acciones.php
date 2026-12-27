<?php
if (isset($_POST['password'])) {
    if ($_POST['password'] === $CLAVE_ACCESO) {
        $_SESSION['autenticado'] = true;
    } else {
        $error = "Contraseña incorrecta.";
    }
}

if (isset($_GET['salir'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$mensaje = "";
$tipo_mensaje = "info";

if (!empty($_SESSION['autenticado'])) {

    // Actualizar desde GitHub
    if (isset($_POST['actualizar_git'])) {
        $salida = shell_exec('git pull 2>&1');
        $mensaje = "GitHub:\n" . htmlspecialchars($salida);
        $tipo_mensaje = "git";
    }

    // Subir archivos
    if (isset($_FILES['archivos'])) {
        $total = count($_FILES['archivos']['name']);
        $subidos = 0;

        for ($i = 0; $i < $total; $i++) {
            if ($_FILES['archivos']['error'][$i] === UPLOAD_ERR_OK) {
                $nombre_original = basename($_FILES['archivos']['name'][$i]);
                $nombre_limpio = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombre_original);
                $destino = $CARPETA_SUBIDAS . $nombre_limpio;

                if (file_exists($destino)) {
                    $destino = $CARPETA_SUBIDAS . time() . '_' . $nombre_limpio;
                }

                if (move_uploaded_file($_FILES['archivos']['tmp_name'][$i], $destino)) {
                    $subidos++;
                }
            }
        }
        if ($subidos > 0) {
            $mensaje = "$subidos archivo(s) guardado(s) en la nube.";
            $tipo_mensaje = "ok";
        } else {
            $mensaje = "Error al subir. Revisa el límite de peso en tu hosting.";
            $tipo_mensaje = "error";
        }
    }

    // Eliminar archivo
    if (isset($_GET['eliminar'])) {
        $archivo_borrar = basename($_GET['eliminar']);
        $ruta_borrar = $CARPETA_SUBIDAS . $archivo_borrar;
        if ($archivo_borrar !== '.htaccess' && file_exists($ruta_borrar)) {
            unlink($ruta_borrar);
            $mensaje = "Eliminado: " . htmlspecialchars($archivo_borrar);
            $tipo_mensaje = "ok";
        }
    }
}
?>
