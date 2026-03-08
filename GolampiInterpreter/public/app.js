// estado global
let lastResult = "";
let lastErrors = [];
let lastSymbols = [];
let lastDot = null;
let currentFile = "sin_titulo.golampi";

const txtEditor = document.getElementById("txtEditor");
const consoleOutput = document.getElementById("consoleOutput");
const nombreArchivo = document.getElementById("nombreArchivo");
const fileInput = document.getElementById("fileInput");


// ── helpers ───────────────────────────────────────────────────────────────────

function logConsola(texto) {
  consoleOutput.textContent = texto;
}

// limpiar el textarea de consola
function limpiarConsolaUI() {
  consoleOutput.textContent = "";
}

function descargar(nombre, contenido, mime = "text/plain") {
  const blob = new Blob([contenido], { type: mime });
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = nombre;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

function escHtml(str) {
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

// ── botones toolbar ───────────────────────────────────────────────────────────

function nuevoArchivo() {
  if (txtEditor.value.trim()) {
    if (!confirm("¿Limpiar el editor y empezar un archivo nuevo?")) return;
  }
  txtEditor.value = "";
  currentFile = "sin_titulo.golampi";
  nombreArchivo.textContent = currentFile;
  limpiarConsolaUI();
  lastResult = "";
  lastErrors = [];
  lastSymbols = [];
  lastDot = null;
  txtEditor.focus();
}

function guardarCodigo() {
  // forzar extension .gl sin importar el nombre actual
  const nombre = currentFile.replace(/\.[^.]+$/, "") || "codigo";
  descargar(nombre + ".gl", txtEditor.value);
}

fileInput.addEventListener("change", (e) => {
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = (ev) => {
    txtEditor.value = ev.target.result;
    currentFile = file.name;
    nombreArchivo.textContent = file.name;
    txtEditor.focus();
  };
  reader.readAsText(file, "UTF-8");
  fileInput.value = "";
});

document.getElementById("btnNuevo").addEventListener("click", nuevoArchivo);
document
  .getElementById("btnAbrir")
  .addEventListener("click", () => fileInput.click());
document.getElementById("btnGuardar").addEventListener("click", guardarCodigo);
document
  .getElementById("btnLimpiarConsola")
  .addEventListener("click", limpiarConsolaUI);

// ── ejecutar ──────────────────────────────────────────────────────────────────

async function ejecutar() {
  const codigo = txtEditor.value;
  if (!codigo.trim()) {
    logConsola("El editor esta vacio. Escribe codigo para ejecutar.");
    return;
  }

  logConsola("Ejecutando...");
  const btnRun = document.getElementById("btnRun");
  btnRun.disabled = true;

  try {
    // mandar a la api de php
    const resp = await fetch("api.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ codigo_fuente: codigo }),
    });

    if (!resp.ok)
      throw new Error("HTTP " + resp.status + " " + resp.statusText);

    const datos = await resp.json();
    procesarRespuesta(datos);
  } catch (err) {
    logConsola("Error al conectar con el servidor:\n" + err.message);
  } finally {
    btnRun.disabled = false;
  }
}

document.getElementById("btnRun").addEventListener("click", ejecutar);

// F5 para ejecutar rapido
document.addEventListener("keydown", (e) => {
  if (e.key === "F5") {
    e.preventDefault();
    ejecutar();
  }
  if (e.ctrlKey && e.key === "s") {
    e.preventDefault();
    guardarCodigo();
  }
  if (e.ctrlKey && e.key === "o") {
    e.preventDefault();
    fileInput.click();
  }
});

// ── procesar respuesta ────────────────────────────────────────────────────────

function procesarRespuesta(datos) {
  const salida = datos.salida ?? datos.respuesta ?? "";
  lastResult = salida;
  logConsola(salida || "(Sin salida)");

  lastErrors = Array.isArray(datos.errores) ? datos.errores : [];
  lastSymbols = Array.isArray(datos.tabla) ? datos.tabla : [];
  lastDot = datos.dot ?? null;
}

// ── viz.js para exportar svg ──────────────────────────────────────────────────
let _vizPromise = null;
function getViz() {
  if (!_vizPromise) _vizPromise = Viz.instance();
  return _vizPromise;
}

// ── botones de descarga ───────────────────────────────────────────────────────

document
  .getElementById("btnDescargarResultado")
  .addEventListener("click", () => {
    const texto = consoleOutput.textContent;
    if (!texto.trim()) {
      alert("La consola esta vacia.");
      return;
    }
    descargar("salida.txt", texto);
  });

document.getElementById("btnDescargarErrores").addEventListener("click", () => {
  if (!lastErrors.length) {
    alert("No hay errores para descargar.");
    return;
  }
  const filas = lastErrors
    .map(
      (e, i) =>
        `<tr><td>${i + 1}</td><td>${escHtml(e.tipo || "")}</td><td>${escHtml(e.descripcion || "")}</td><td>${e.linea ?? "-"}</td><td>${e.columna ?? "-"}</td></tr>`,
    )
    .join("");
  const html = `<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Errores - Golampi</title></head><body style="font-family:Arial,sans-serif;background:#f0f0f0;padding:16px">
<h2 style="margin-bottom:10px">Reporte de Errores</h2>
<table style="border-collapse:collapse;width:100%;background:#fff">
<thead><tr style="background:#cccccc"><th style="border:1px solid #333;padding:5px 8px">#</th><th style="border:1px solid #333;padding:5px 8px">Tipo</th><th style="border:1px solid #333;padding:5px 8px">Descripcion</th><th style="border:1px solid #333;padding:5px 8px">Linea</th><th style="border:1px solid #333;padding:5px 8px">Columna</th></tr></thead>
<tbody>${filas}</tbody></table></body></html>`;
  descargar("errores.html", html, "text/html");
});

document.getElementById("btnDescargarTabla").addEventListener("click", () => {
  if (!lastSymbols.length) {
    alert("No hay tabla de simbolos para descargar.");
    return;
  }
  const filas = lastSymbols
    .map(
      (s) =>
        `<tr><td>${escHtml(s.identificador || "")}</td><td>${escHtml(s.tipo || "")}</td><td>${escHtml(String(s.valor ?? ""))}</td><td>${escHtml(s.ambito || "")}</td><td>${s.linea ?? "-"}</td><td>${s.columna ?? "-"}</td></tr>`,
    )
    .join("");
  const html = `<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Tabla de Simbolos - Golampi</title></head><body style="font-family:Arial,sans-serif;background:#f0f0f0;padding:16px">
<h2 style="margin-bottom:10px">Tabla de Simbolos</h2>
<table style="border-collapse:collapse;width:100%;background:#fff">
<thead><tr style="background:#cccccc"><th style="border:1px solid #333;padding:5px 8px">Identificador</th><th style="border:1px solid #333;padding:5px 8px">Tipo</th><th style="border:1px solid #333;padding:5px 8px">Valor</th><th style="border:1px solid #333;padding:5px 8px">Ambito</th><th style="border:1px solid #333;padding:5px 8px">Linea</th><th style="border:1px solid #333;padding:5px 8px">Columna</th></tr></thead>
<tbody>${filas}</tbody></table></body></html>`;
  descargar("tabla_simbolos.html", html, "text/html");
});

// descargar ast como svg
document
  .getElementById("btnDescargarAST")
  .addEventListener("click", async () => {
    if (!lastDot) {
      alert("No hay AST. Ejecuta el codigo primero.");
      return;
    }
    try {
      const viz = await getViz();
      const svgEl = viz.renderSVGElement(lastDot);
      const svgStr = new XMLSerializer().serializeToString(svgEl);
      descargar("ast.svg", svgStr, "image/svg+xml");
    } catch (err) {
      alert("Error al generar SVG: " + err.message);
    }
  });
