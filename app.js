// --- CONFIGURACIÓN DE TU REPOSITORIO GITHUB ---
const GITHUB_USER = 'TU_USUARIO_GITHUB';
const GITHUB_REPO = 'NOMBRE_DE_TU_REPOSITORIO';
const GITHUB_TOKEN = 'TU_TOKEN_DE_GITHUB';
const CARPETA_REPO = 'archivos';

// Elementos DOM
const filesGrid = document.getElementById('filesGrid');
const searchInput = document.getElementById('searchInput');
const filterBtns = document.querySelectorAll('.filter-btn');
const uploadForm = document.getElementById('uploadForm');
const fileInput = document.getElementById('fileInput');
const btnSubir = document.getElementById('btnSubir');
const btnActualizar = document.getElementById('btnActualizar');
const alertaBox = document.getElementById('alertaBox');
const resumenStorage = document.getElementById('resumenStorage');

let todosLosArchivos = [];
let categoriaActual = 'todos';

function mostrarAlerta(texto, tipo = 'ok') {
    alertaBox.textContent = texto;
    alertaBox.className = `alert alert-${tipo}`;
    alertaBox.style.display = 'block';
    setTimeout(() => { alertaBox.style.display = 'none'; }, 5000);
}

function formatearTamano(bytes) {
    if (!bytes) return '0 B';
    const unidades = ['B', 'KB', 'MB', 'GB'];
    let i = 0;
    while (bytes >= 1024 && i < unidades.length - 1) {
        bytes /= 1024;
        i++;
    }
    return `${bytes.toFixed(2)} ${unidades[i]}`;
}

function obtenerCategoria(nombre) {
    const ext = nombre.split('.').pop().toLowerCase();
    if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(ext)) return 'imagen';
    if (['mp4', 'webm', 'mov', 'avi', 'mkv'].includes(ext)) return 'video';
    if (['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'ppt', 'pptx'].includes(ext)) return 'documento';
    return 'otro';
}

function archivoABase64(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result.split(',')[1]);
        reader.onerror = error => reject(error);
        reader.readAsDataURL(file);
    });
}

// 1. Cargar archivos desde GitHub
async function cargarArchivos() {
    btnActualizar.disabled = true;
    btnActualizar.textContent = '⏳ Actualizando...';

    try {
        const res = await fetch(`https://github.com{GITHUB_USER}/${GITHUB_REPO}/contents/${CARPETA_REPO}?t=${Date.now()}`, {
            headers: {
                'Authorization': `Bearer ${GITHUB_TOKEN}`,
                'Accept': 'application/vnd.github.v3+json'
            }
        });

        btnActualizar.disabled = false;
        btnActualizar.textContent = '🔄 Actualizar desde GitHub';

        if (res.status === 404) {
            todosLosArchivos = [];
            resumenStorage.innerHTML = `0 archivos<br>0 B en repo`;
            renderizarTarjetas();
            return;
        }

        if (!res.ok) {
            throw new Error('Revisa que el usuario, repositorio y token en app.js sean correctos.');
        }

        const data = await res.json();
        todosLosArchivos = Array.isArray(data)
            ? data.filter(item => item.type === 'file' && item.name !== '.gitkeep')
            : [];

        const pesoTotal = todosLosArchivos.reduce((acc, f) => acc + (f.size || 0), 0);
        resumenStorage.innerHTML = `${todosLosArchivos.length} archivos<br>${formatearTamano(pesoTotal)} en repo`;

        renderizarTarjetas();
    } catch (err) {
        btnActualizar.disabled = false;
        btnActualizar.textContent = '🔄 Actualizar desde GitHub';
        mostrarAlerta(err.message, 'error');
    }
}

function renderizarTarjetas() {
    const busqueda = searchInput.value.toLowerCase();
    const filtrados = todosLosArchivos.filter(f => {
        const coincideNombre = f.name.toLowerCase().includes(busqueda);
        const coincideCat = categoriaActual === 'todos' || obtenerCategoria(f.name) === categoriaActual;
        return coincideNombre && coincideCat;
    });

    if (filtrados.length === 0) {
        filesGrid.innerHTML = `<div class="empty-box">No hay archivos guardados todavía.</div>`;
        return;
    }

    filesGrid.innerHTML = filtrados.map(f => {
        const ext = f.name.includes('.') ? f.name.split('.').pop().toUpperCase() : 'FILE';
        const categoria = obtenerCategoria(f.name);
        const peso = formatearTamano(f.size);
        const downloadUrl = f.download_url;

        const previewHtml = categoria === 'imagen'
            ? `<img src="${downloadUrl}" alt="${f.name}" loading="lazy">`
            : `<span class="ext-badge">${ext}</span>`;

        return `
            <div class="file-card">
                <div class="card-preview">${previewHtml}</div>
                <div class="card-body">
                    <div class="card-title" title="${f.name}">${f.name}</div>
                    <div class="card-meta">${peso}</div>
                </div>
                <div class="card-actions">
                    <a href="${downloadUrl}" target="_blank" class="btn">Ver</a>
                    <a href="${downloadUrl}" download="${f.name}" class="btn btn-primary">Bajar</a>
                    <button onclick="eliminarArchivo('${f.name}', '${f.sha}')" class="btn btn-danger">Borrar</button>
                </div>
            </div>
        `;
    }).join('');
}

// 2. Subir archivos a GitHub
uploadForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const archivos = fileInput.files;
    if (!archivos.length) return;

    btnSubir.disabled = true;
    btnSubir.textContent = 'Subiendo...';

    let subidos = 0;

    for (const file of archivos) {
        if (file.size > 25 * 1024 * 1024) {
            mostrarAlerta(`"${file.name}" supera los 25 MB permitidos por GitHub.`, 'error');
            continue;
        }

        try {
            const base64Content = await archivoABase64(file);
            const nombreLimpio = `${Date.now()}_${file.name.replace(/[^a-zA-Z0-9._-]/g, '_')}`;
            const ruta = `${CARPETA_REPO}/${nombreLimpio}`;

            const res = await fetch(`https://github.com{GITHUB_USER}/${GITHUB_REPO}/contents/${ruta}`, {
                method: 'PUT',
                headers: {
                    'Authorization': `Bearer ${GITHUB_TOKEN}`,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    message: `Subir archivo: ${nombreLimpio}`,
                    content: base64Content
                })
            });

            if (res.ok) subidos++;
        } catch (err) {
            console.error(err);
        }
    }

    btnSubir.disabled = false;
    btnSubir.textContent = '+ Subir a GitHub';
    fileInput.value = '';

    if (subidos > 0) {
        mostrarAlerta(`Se guardaron ${subidos} archivo(s) en GitHub.`, 'ok');
        cargarArchivos();
    }
});

// 3. Eliminar archivo de GitHub
window.eliminarArchivo = async (nombre, sha) => {
    if (!confirm(`¿Eliminar "${nombre}" de GitHub?`)) return;

    const ruta = `${CARPETA_REPO}/${nombre}`;

    try {
        const res = await fetch(`https://github.com{GITHUB_USER}/${GITHUB_REPO}/contents/${ruta}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${GITHUB_TOKEN}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                message: `Eliminar archivo: ${nombre}`,
                sha: sha
            })
        });

        if (res.ok) {
            mostrarAlerta('Archivo eliminado.', 'ok');
            cargarArchivos();
        } else {
            mostrarAlerta('No se pudo eliminar el archivo.', 'error');
        }
    } catch (err) {
        mostrarAlerta('Error de red al eliminar.', 'error');
    }
};

// Eventos
searchInput.addEventListener('input', renderizarTarjetas);

filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
        filterBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        categoriaActual = btn.dataset.filter;
        renderizarTarjetas();
    });
});

btnActualizar.addEventListener('click', cargarArchivos);

// Carga automática al abrir
cargarArchivos();
