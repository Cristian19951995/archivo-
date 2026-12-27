const CONFIG = {
  owner: "TU_USUARIO_GITHUB",
  repo: "NOMBRE_DE_TU_REPOSITORIO",
  branch: "main",
  folder: "archivos",
  token: "ghp_TU_TOKEN_DE_GITHUB"
};

const API_URL = `https://github.com{CONFIG.owner}/${CONFIG.repo}/contents/${CONFIG.folder}`;
const headers = {
  "Authorization": `Bearer ${CONFIG.token}`,
  "Accept": "application/vnd.github+json",
  "Content-Type": "application/json"
};

const fileList = document.getElementById("fileList");
const fileInput = document.getElementById("fileInput");
const status = document.getElementById("status");

async function cargar() {
  status.textContent = "Cargando...";
  fileList.innerHTML = "";
  try {
    const res = await fetch(`${API_URL}?ref=${CONFIG.branch}&t=${Date.now()}`, { headers });
    if (res.status === 404) {
      status.textContent = "Sin archivos.";
      return;
    }
    const items = await res.json();
    const files = items.filter(i => i.type === "file");
    status.textContent = files.length ? "" : "Sin archivos.";

    files.forEach(f => {
      const li = document.createElement("li");
      li.innerHTML = `<span>${f.name}</span><a href="${f.download_url}" target="_blank">Ver</a>`;
      fileList.appendChild(li);
    });
  } catch {
    status.textContent = "Error al cargar.";
  }
}

fileInput.addEventListener("change", async (e) => {
  const file = e.target.files[0];
  if (!file) return;
  status.textContent = `Subiendo ${file.name}...`;

  const reader = new FileReader();
  reader.onload = async () => {
    const content = reader.result.split(",")[1];
    const url = `${API_URL}/${encodeURIComponent(file.name)}`;
    let sha = null;

    const check = await fetch(url, { headers });
    if (check.ok) sha = (await check.json()).sha;

    const body = { message: `Subir ${file.name}`, content, branch: CONFIG.branch };
    if (sha) body.sha = sha;

    const res = await fetch(url, { method: "PUT", headers, body: JSON.stringify(body) });
    status.textContent = res.ok ? "" : "Error al subir.";
    fileInput.value = "";
    cargar();
  };
  reader.readAsDataURL(file);
});

cargar();
