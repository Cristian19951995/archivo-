// --- CONFIGURACIÓN DE SUPABASE (Pega tus datos aquí) ---
const SUPABASE_URL = 'https://TU_PROYECTO.supabase.co';
const SUPABASE_KEY = 'TU_ANON_PUBLIC_KEY';
const BUCKET_NAME = 'archivos';

const supabaseClient = window.supabase.createClient(SUPABASE_URL, SUPABASE_KEY);

// Referencias del DOM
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

// Utilidades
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

// 1. Cargar y mostrar archivos desde Supabase
async function cargarArchivos() {
    btnActualizar.disabled = true;
    btnActualizar.textContent = '⏳ Actualizando...';

    const { data, error } = await supabaseClient.storage
        .from(BUCKET_NAME)
        .list('', { limit: 100, sortBy: { column: 'created_at', order: 'desc' } });

    btnActualizar.disabled = false;
    btnActualizar.textContent = '🔄 Actualizar nube';

    if (error) {
        mostrarAlerta('Error al conectar con Supabase: ' + error.message, 'error');
        return;
    }

    // Filtrar archivos ocultos del sistema
    todosLosArchivos = (data || []).filter(f => f.name !== '.emptyFolderPlaceholder');

    // Actualizar estadísticas del panel lateral
    const pesoTotal = todosLosArchivos.reduce((acc, f) => acc + (f.metadata?.size || 0), 0);
    resumenStorage.innerHTML = `${todosLosArchivos.length} archivos<br>${formatearTamano(pesoTotal)} usados`;

    renderizarTarjetas();
}

function renderizarTarjetas() {
    const busqueda = searchInput.value.toLowerCase();
    const filtrados = todosLosArchivos.filter(f => {
        const coincideNombre = f.name.toLowerCase().includes(busqueda);
        const coincideCat = categoriaActual === 'todos' || obtenerCategoria(f.name) === categoriaActual;
        return coincideNombre && coincideCat;
    });

    if (filtrados.length === 0) {
        filesGrid.innerHTML = `<div class="empty-box">No hay archivos para mostrar.</div>`;
        return;
    }

    filesGrid.innerHTML = filtrados.map(f => {
        const { data: urlData } = supabaseClient.storage.from(BUCKET_NAME).getPublicUrl(f.name);
        const publicUrl = urlData.publicUrl;
        const ext = f.name.includes('.') ? f.name.split('.').pop().toUpperCase() : 'FILE';
        const categoria = obtenerCategoria(f.name);
        const peso = formatearTamano(f.metadata?.size || 0);
        const fecha = f.created_at ? new Date(f.created_at).toLocaleDateString('es-ES') : '';

        const previewHtml = categoria === 'imagen'
            ? `<img src="${publicUrl}" alt="${f.name}" loading="lazy">`
            : `<span class="ext-badge">${ext}</span>`;

        return `
            <div class="file-card">
                <div class="card-preview">${previewHtml}</div>
                <div class="card-body">
                    <div class="card-title" title="${f.name}">${f.name}</div>
                    <div class="card-meta">${peso} • ${fecha}</div>
                </div>
                <div class="card-actions">
                    <a href="${publicUrl}" target="_blank" class="btn">Ver</a>
                    <a href="${publicUrl}?download=" class="btn btn-primary">Bajar</a>
                    <button onclick="eliminarArchivo('${f.name}')" class="btn btn-danger">Borrar</button>
                </div>
            </div>
        `;
    }).join('');
}

// 2. Subir archivos
uploadForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const archivos = fileInput.files;
    if (!archivos.length) return;

    btnSubir.disabled = true;
    btnSubir.textContent = 'Subiendo...';

    let subidos = 0;
    for (const file of archivos) {
        const nombreLimpio = `${Date.now()}_${file.name.replace(/[^a-zA-Z0-9._-]/g, '_')}`;
        const { error } = await supabaseClient.storage
            .from(BUCKET_NAME)
            .upload(nombreLimpio, file);

        if (!error) subidos++;
    }

    btnSubir.disabled = false;
    btnSubir.textContent = '+ Subir';
    fileInput.value = '';

    if (subidos > 0) {
        mostrarAlerta(`Se subieron ${subidos} archivo(s) correctamente.`, 'ok');
        cargarArchivos();
    } else {
        mostrarAlerta('No se pudo subir. Verifica que el bucket sea público y tenga permisos INSERT.', 'error');
    }
});

// 3. Eliminar archivo
window.eliminarArchivo = async (nombre) => {
    if (!confirm(`¿Seguro que quieres borrar "${nombre}"?`)) return;

    const { error } = await supabaseClient.storage
        .from(BUCKET_NAME)
        .remove([nombre]);

    if (error) {
        mostrarAlerta('Error al borrar: ' + error.message, 'error');
    } else {
        mostrarAlerta('Archivo eliminado.', 'ok');
        cargarArchivos();
    }
};

// Eventos de filtros y actualización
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

// Iniciar carga
cargarArchivos();
