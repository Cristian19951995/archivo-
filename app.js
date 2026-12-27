const CONFIG = {
  owner: "TU_USUARIO",
  repo: "TU_REPOSITORIO",
  branch: "main",
  folder: "archivos"
};

const DOMINIO_API = ["https://", "api.", "github.com"].join("");
const API_URL = `${DOMINIO_API}/repos/${CONFIG.owner}/${CONFIG.repo}/contents/${CONFIG.folder}`;

const fileList = document.getElementById("fileList");
const fileInput = document.getElementById("fileInput");
const status = document.getElementById("status");

function obtenerToken() {
  let token = localStorage.getItem("gh_token");
  if (!token) {
    token = prompt("Pega aquí tu token nuevo de GitHub:");
    if (token && token.trim()) {
      token = token.trim();
      localStorage.setItem("gh_token", token);
    }
  }
  return token;
}

function getHeaders(token) {
  return {
    "Authorization": `Bearer ${token}`,
    "Accept": "application/vnd.github+json",
    "Content-Type": "application/json"
  };
}

function pedirTokenManual() {
  localStorage.removeItem("gh_token");
  if (obtenerToken()) cargar();
}

async function cargar() {
  const token = obtenerToken();
  if (!token) {
    status.innerHTML = `Falta el token. <a href="#" onclick="pedirTokenManual(); return false;">Toca aquí para pegarlo</a>`;
    return;
  }

  status.textContent = "Cargando...";
  fileList.innerHTML = "";

  try {
    const res = await fetch(`${API_URL}?ref=${CONFIG.branch}&t=${Date.now()}`, {
      headers: getHeaders(token)
    });

    if (res.status === 401) {
      status.innerHTML = `Token inválido o vencido. <a href="#" onclick="pedirTokenManual(); return false;">Pegar otro token</a>`;
      return;
    }
    if (res.status === 404) {
      status.textContent = "Sin archivos.";
      return;
    }
    if (!res.ok) {
      const err = await res.json();
      status.textContent = `Error (${res.status}): ${err.message}`;
      return;
    }

    const items = await res.json();
    const files = Array.isArray(items) ? items.filter(i => i.type === "file") : [];
    status.textContent = files.length ? "" : "Sin archivos.";

    files.forEach(f => {
      const li = document.createElement("li");
      li.innerHTML = `<span>${f.name}</span><a href="${f.download_url}" target="_blank">Ver</a>`;
      fileList.appendChild(li);
    });
  } catch (e) {
    status.textContent = "Error de conexión: " + e.message;
  }
}

fileInput.addEventListener("change", async (e) => {
  const file = e.target.files[0];
  if (!file) return;

  const token = obtenerToken();
  if (!token) {
    status.innerHTML = `Falta el token. <a href="#" onclick="pedirTokenManual(); return false;">Toca aquí para pegarlo</a>`;
    fileInput.value = "";
    return;
  }

  status.textContent = `Subiendo ${file.name}...`;

  const reader = new FileReader();
  reader.onload = async () => {
    try {
      const content = reader.result.split(",")[1];
      const url = `${API_URL}/${encodeURIComponent(file.name)}`;
      const headers = getHeaders(token);
      let sha = null;

      const check = await fetch(`${url}?ref=${CONFIG.branch}`, { headers });
      if (check.ok) sha = (await check.json()).sha;

      const body = {
        message: `Subir ${file.name}`,
        content: content,
        branch: CONFIG.branch
      };
      if (sha) body.sha = sha;

      const res = await fetch(url, {
        method: "PUT",
        headers,
        body: JSON.stringify(body)
      });

      if (!res.ok) {
        const err = await res.json();
        status.textContent = `Error al subir (${res.status}): ${err.message}`;
      } else {
        status.textContent = "";
        cargar();
      }
    } catch (e) {
      status.textContent = "Error al subir: " + e.message;
    }
    fileInput.value = "";
  };
  reader.readAsDataURL(file);
});

cargar();
