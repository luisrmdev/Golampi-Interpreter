/* ============================================
   GOLAMPI INTERPRETER — Frontend Logic
   ============================================ */

// ─── State ───────────────────────────────────
let lastResult = "";
let lastErrors = [];
let lastSymbols = [];
let lastAst = null;
let lastDot = null;
let currentFile = "sin_titulo.golampi";

// ─── DOM refs ────────────────────────────────
const consolaEl = document.getElementById("txt_consola");
const filenameLabel = document.getElementById("filename_label");
const statusIndicator = document.getElementById("status_indicator");
const cursorPos = document.getElementById("cursor_pos");
const errorBadge = document.getElementById("error_count_badge");
const fileInput = document.getElementById("file_input");

// ─── CodeMirror setup ─────────────────────────
const editor = CodeMirror.fromTextArea(document.getElementById("txt_editor"), {
  mode: "text/x-go",
  theme: "dracula",
  lineNumbers: true,
  matchBrackets: true,
  autoCloseBrackets: true,
  styleActiveLine: true,
  indentUnit: 4,
  tabSize: 4,
  indentWithTabs: false,
  lineWrapping: false,
  extraKeys: {
    F5: () => ejecutar(),
    "Ctrl-N": () => nuevoArchivo(),
    "Ctrl-S": () => guardarCodigo(),
    "Ctrl-O": () => fileInput.click(),
  },
});

// Track cursor position
editor.on("cursorActivity", () => {
  const { line, ch } = editor.getCursor();
  cursorPos.textContent = `Ln ${line + 1}, Col ${ch + 1}`;
});

// Force correct size after DOM is ready (fixes CodeMirror height 0 bug)
editor.setSize("100%", "100%");
window.addEventListener("load", () => {
  editor.setSize("100%", "100%");
  editor.refresh();
});
window.addEventListener("resize", () => editor.refresh());

// ─── Demo code ────────────────────────────────
const DEMO_CODE = `// Golampi Interpreter — Ejemplo básico
// Organización de Lenguajes y Compiladores 2

func suma(a int32, b int32) int32 {
    return a + b
}

func main() {
    var x int32 = 10
    var y int32 = 20

    fmt.Println("Hola Mundo!")

    var resultado int32 = suma(x, y)
    fmt.Println("Resultado:", resultado)

    if resultado > 25 {
        fmt.Println("El resultado es mayor que 25")
    } else {
        fmt.Println("El resultado es menor o igual a 25")
    }

    for i := 0; i < 3; i++ {
        fmt.Println("Iteración:", i)
    }
}
`;

editor.setValue(DEMO_CODE);
editor.setCursor({ line: 0, ch: 0 });

// ─── Utility helpers ─────────────────────────

function setStatus(mode, text) {
  statusIndicator.className = `status-badge status-${mode}`;
  statusIndicator.textContent = `● ${text}`;
}

function logConsola(text) {
  consolaEl.textContent = text;
}

function clearConsola() {
  consolaEl.textContent = "";
}

function descargar(nombre, contenido, mime = "text/plain") {
  const blob = new Blob([contenido], { type: mime });
  const url = URL.createObjectURL(blob);
  const a = Object.assign(document.createElement("a"), {
    href: url,
    download: nombre,
  });
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

// ─── Tab system ──────────────────────────────
document.querySelectorAll(".tab-btn").forEach((btn) => {
  btn.addEventListener("click", () => {
    const target = btn.dataset.tab;
    document
      .querySelectorAll(".tab-btn")
      .forEach((b) => b.classList.remove("active"));
    document
      .querySelectorAll(".tab-content")
      .forEach((c) => c.classList.remove("active"));
    btn.classList.add("active");
    document.getElementById(`tab-${target}`).classList.add("active");
  });
});

// ─── Toolbar buttons ─────────────────────────

function nuevoArchivo() {
  if (editor.getValue().trim()) {
    if (!confirm("¿Limpiar el editor y empezar uno nuevo?")) return;
  }
  editor.setValue("");
  currentFile = "sin_titulo.golampi";
  filenameLabel.textContent = currentFile;
  clearConsola();
  resetReportes();
  setStatus("idle", "Listo");
  editor.focus();
}

function guardarCodigo() {
  const contenido = editor.getValue();
  descargar(currentFile, contenido);
}

function limpiarConsola() {
  clearConsola();
}

// Cargar archivo
fileInput.addEventListener("change", (e) => {
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = (ev) => {
    editor.setValue(ev.target.result);
    currentFile = file.name;
    filenameLabel.textContent = file.name;
    setStatus("idle", "Archivo cargado");
    editor.focus();
  };
  reader.readAsText(file, "UTF-8");
  fileInput.value = "";
});

document.getElementById("btn_nuevo").addEventListener("click", nuevoArchivo);
document
  .getElementById("btn_cargar")
  .addEventListener("click", () => fileInput.click());
document.getElementById("btn_guardar").addEventListener("click", guardarCodigo);
document
  .getElementById("btn_limpiar_consola")
  .addEventListener("click", limpiarConsola);

// ─── Execute ─────────────────────────────────

async function ejecutar() {
  const codigoFuente = editor.getValue();
  if (!codigoFuente.trim()) {
    logConsola("⚠ El editor está vacío. Escribe código para ejecutar.");
    return;
  }

  setStatus("running", "Ejecutando...");
  document.getElementById("btn_ejecutar").classList.add("running");
  logConsola("Ejecutando...\n");

  try {
    const respuesta = await fetch("api.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ codigo_fuente: codigoFuente }),
    });

    if (!respuesta.ok) {
      throw new Error(`HTTP ${respuesta.status}: ${respuesta.statusText}`);
    }

    const datos = await respuesta.json();
    procesarRespuesta(datos);
  } catch (error) {
    const msg = `Error al comunicarse con el servidor:\n${error.message}`;
    logConsola(msg);
    setStatus("error", "Error");
  } finally {
    document.getElementById("btn_ejecutar").classList.remove("running");
  }
}

document.getElementById("btn_ejecutar").addEventListener("click", ejecutar);

// ─── Process API response ─────────────────────

function procesarRespuesta(datos) {
  // Console output — support both 'salida' and 'respuesta' field names
  const salida = datos.salida ?? datos.respuesta ?? "";
  lastResult = salida;
  logConsola(salida || "(Sin salida)");

  // Errors
  const errores = Array.isArray(datos.errores) ? datos.errores : [];
  lastErrors = errores;
  renderTablaErrores(errores);

  // Symbol table
  const tabla = Array.isArray(datos.tabla) ? datos.tabla : [];
  lastSymbols = tabla;
  renderTablaSimbolos(tabla);

  // AST
  const ast = datos.ast ?? null;
  lastAst = ast;
  renderAST(ast);

  // Status
  if (errores.length > 0) {
    setStatus("error", `${errores.length} error(es)`);
    // Switch to errors tab automatically
    activateTab("errors");
  } else {
    setStatus("ok", "Ejecución exitosa");
  }
}

function activateTab(id) {
  document
    .querySelectorAll(".tab-btn")
    .forEach((b) => b.classList.remove("active"));
  document
    .querySelectorAll(".tab-content")
    .forEach((c) => c.classList.remove("active"));
  document.querySelector(`[data-tab="${id}"]`).classList.add("active");
  document.getElementById(`tab-${id}`).classList.add("active");
}

// ─── Render AST tree ─────────────────────────

// ─── Viz.js lazy loader ──────────────────────
let _vizPromise = null;
function getViz() {
  if (!_vizPromise) _vizPromise = Viz.instance();
  return _vizPromise;
}

// ─── AST → Graphviz DOT ───────────────────────
const AST_NODE_COLORS = {
  Program: "#1d4ed8",
  FuncDecl: "#7c3aed",
  Param: "#5b21b6",
  VarDecl: "#166534",
  ConstDecl: "#14532d",
  ShortVarDecl: "#15803d",
  Block: "#3f3f46",
  If: "#92400e",
  ElseIf: "#b45309",
  Else: "#78350f",
  For: "#c2410c",
  ForClassic: "#b91c1c",
  ForWhile: "#c2410c",
  ForPost: "#dc2626",
  Switch: "#9f1239",
  Case: "#be123c",
  Default: "#9f1239",
  Return: "#0e7490",
  Break: "#0369a1",
  Continue: "#075985",
  Assign: "#1e3a8a",
  AugAssign: "#1d4ed8",
  IncDec: "#2563eb",
  BinaryExpr: "#374151",
  UnaryExpr: "#4b5563",
  Call: "#92400e",
  MethodCall: "#78350f",
  Index: "#451a03",
  Ident: "#374151",
  IntLit: "#064e3b",
  FloatLit: "#065f46",
  StringLit: "#4a1d96",
  BoolLit: "#1e3a5f",
  RuneLit: "#6b21a8",
  NilLit: "#374151",
  ArrayLit: "#155e75",
  Type: "#3f3f46",
};

function astToDot(ast) {
  let counter = 0;
  const nodeDefs = [];
  const edges = [];

  function dotEsc(str) {
    return String(str)
      .replace(/\\/g, "\\\\")
      .replace(/"/g, '\\"')
      .replace(/\n/g, "\\n")
      .replace(/\r/g, "");
  }

  function visit(node) {
    if (!node || typeof node !== "object") return null;
    const id = `N${counter++}`;
    const type = node.type || "?";
    const lbl = node.label
      ? `${dotEsc(type)}\\n${dotEsc(node.label)}`
      : dotEsc(type);
    const color = AST_NODE_COLORS[type] || "#374151";
    nodeDefs.push(`  ${id} [label="${lbl}", fillcolor="${color}"];`);
    if (node.children && node.children.length > 0) {
      for (const child of node.children) {
        const cid = visit(child);
        if (cid) edges.push(`  ${id} -> ${cid};`);
      }
    }
    return id;
  }

  visit(ast);

  return [
    "digraph AST {",
    '  graph [bgcolor="transparent", rankdir="TB", nodesep=0.3, ranksep=0.5, splines=curved];',
    '  node [shape=box, style="filled,rounded", fontname="Courier New,monospace", fontsize=9, fontcolor="white", margin="0.12,0.07", penwidth=0];',
    '  edge [color="#555577", arrowsize=0.6, arrowhead=open];',
    ...nodeDefs,
    ...edges,
    "}",
  ].join("\n");
}

// ─── Render AST (Graphviz SVG) ────────────────
async function renderAST(ast) {
  const container = document.getElementById("ast_container");
  if (!ast) {
    container.innerHTML = `<p class="empty-state">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="36" height="36">
        <line x1="12" y1="2" x2="12" y2="6"></line>
        <line x1="12" y1="6" x2="4" y2="14"></line>
        <line x1="12" y1="6" x2="20" y2="14"></line>
        <circle cx="12" cy="2" r="2"></circle>
        <circle cx="4" cy="14" r="2"></circle>
        <circle cx="20" cy="14" r="2"></circle>
      </svg>
      AST vacío<br><small>Ejecuta el código para ver el árbol sintáctico.</small>
    </p>`;
    return;
  }

  container.innerHTML =
    '<div class="ast-loading">Generando grafo Graphviz…</div>';

  try {
    const viz = await getViz();
    const dot = astToDot(ast);
    lastDot = dot;
    const svgElem = viz.renderSVGElement(dot);
    svgElem.removeAttribute("width");
    svgElem.removeAttribute("height");
    svgElem.style.display = "block";

    container.innerHTML = "";

    const toolbar = document.createElement("div");
    toolbar.className = "ast-toolbar";
    toolbar.innerHTML = `
      <button class="btn btn-tool btn-xs" onclick="astZoomIn()">+ Zoom</button>
      <button class="btn btn-tool btn-xs" onclick="astZoomOut()">− Zoom</button>
      <button class="btn btn-tool btn-xs" onclick="astZoomFit()">⊟ Ajustar</button>
    `;
    container.appendChild(toolbar);

    const wrapper = document.createElement("div");
    wrapper.className = "ast-svg-wrapper";
    wrapper.id = "ast_svg_wrapper";
    wrapper.appendChild(svgElem);
    container.appendChild(wrapper);

    initAstPanZoom(wrapper, svgElem);
  } catch (err) {
    container.innerHTML = `<p class="empty-state">Error al renderizar el grafo: ${err.message}</p>`;
  }
}

function initAstPanZoom(wrapper, svg) {
  let scale = 1,
    tx = 0,
    ty = 0;
  let dragging = false,
    startX,
    startY,
    startTx,
    startTy;

  function apply() {
    svg.style.transformOrigin = "0 0";
    svg.style.transform = `translate(${tx}px,${ty}px) scale(${scale})`;
  }

  wrapper.addEventListener(
    "wheel",
    (e) => {
      e.preventDefault();
      const rect = wrapper.getBoundingClientRect();
      const mx = e.clientX - rect.left;
      const my = e.clientY - rect.top;
      const factor = e.deltaY < 0 ? 1.12 : 1 / 1.12;
      const ns = Math.min(5, Math.max(0.1, scale * factor));
      tx = mx - (mx - tx) * (ns / scale);
      ty = my - (my - ty) * (ns / scale);
      scale = ns;
      apply();
    },
    { passive: false },
  );

  wrapper.addEventListener("mousedown", (e) => {
    if (e.button !== 0) return;
    dragging = true;
    startX = e.clientX;
    startY = e.clientY;
    startTx = tx;
    startTy = ty;
    wrapper.style.cursor = "grabbing";
    e.preventDefault();
  });

  document.addEventListener("mousemove", (e) => {
    if (!dragging) return;
    tx = startTx + (e.clientX - startX);
    ty = startTy + (e.clientY - startY);
    apply();
  });

  document.addEventListener("mouseup", () => {
    if (dragging) {
      dragging = false;
      wrapper.style.cursor = "grab";
    }
  });

  wrapper._getState = () => ({ scale, tx, ty });
  wrapper._setState = (s, x, y) => {
    scale = s;
    tx = x;
    ty = y;
    apply();
  };
  apply();
}

function astZoomIn() {
  const w = document.getElementById("ast_svg_wrapper");
  if (!w) return;
  const { scale, tx, ty } = w._getState();
  w._setState(Math.min(5, scale * 1.25), tx, ty);
}
function astZoomOut() {
  const w = document.getElementById("ast_svg_wrapper");
  if (!w) return;
  const { scale, tx, ty } = w._getState();
  w._setState(Math.max(0.1, scale * 0.8), tx, ty);
}
function astZoomFit() {
  const w = document.getElementById("ast_svg_wrapper");
  if (!w) return;
  w._setState(1, 0, 0);
}

// ─── Render error table ───────────────────────

function renderTablaErrores(errores) {
  const container = document.getElementById("error_table_container");

  // Update badge
  if (errores.length > 0) {
    errorBadge.textContent = errores.length;
    errorBadge.style.display = "inline-block";
  } else {
    errorBadge.style.display = "none";
  }

  if (!errores.length) {
    container.innerHTML = `<p class="empty-state">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="36" height="36">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
        <polyline points="22 4 12 14.01 9 11.01"></polyline>
      </svg>
      Sin errores<br><small>El código se ejecutó sin errores.</small>
    </p>`;
    return;
  }

  const filas = errores
    .map((e, i) => {
      const tipo = (e.tipo || "")
        .toLowerCase()
        .replace("á", "a")
        .replace("é", "e");
      const cls = tipo.includes("lexico")
        ? "error-type-lexico"
        : tipo.includes("sintact")
          ? "error-type-sintactico"
          : tipo.includes("semant")
            ? "error-type-semantico"
            : "";
      return `<tr>
      <td>${i + 1}</td>
      <td class="${cls}">${escHtml(e.tipo || "")}</td>
      <td title="${escHtml(e.descripcion || "")}">${escHtml(e.descripcion || "")}</td>
      <td>${e.linea ?? "-"}</td>
      <td>${e.columna ?? "-"}</td>
    </tr>`;
    })
    .join("");

  container.innerHTML = `
    <table class="report-table">
      <thead>
        <tr>
          <th>#</th><th>Tipo</th><th>Descripción</th><th>Línea</th><th>Col</th>
        </tr>
      </thead>
      <tbody>${filas}</tbody>
    </table>`;
}

// ─── Render symbols table ─────────────────────

function renderTablaSimbolos(tabla) {
  const container = document.getElementById("symbols_table_container");

  if (!tabla.length) {
    container.innerHTML = `<p class="empty-state">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="36" height="36">
        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
        <line x1="3" y1="9" x2="21" y2="9"></line>
        <line x1="3" y1="15" x2="21" y2="15"></line>
        <line x1="9" y1="3" x2="9" y2="21"></line>
      </svg>
      Tabla de Símbolos vacía<br><small>No se registraron identificadores.</small>
    </p>`;
    return;
  }

  const filas = tabla
    .map(
      (s) => `<tr>
    <td title="${escHtml(s.identificador || "")}">${escHtml(s.identificador || "")}</td>
    <td>${escHtml(s.tipo || "")}</td>
    <td title="${escHtml(String(s.valor ?? ""))}">${escHtml(String(s.valor ?? ""))}</td>
    <td>${escHtml(s.ambito || "")}</td>
    <td>${s.linea ?? "-"}</td>
    <td>${s.columna ?? "-"}</td>
  </tr>`,
    )
    .join("");

  container.innerHTML = `
    <table class="report-table">
      <thead>
        <tr>
          <th>Identificador</th><th>Tipo</th><th>Valor</th>
          <th>Ámbito</th><th>Línea</th><th>Col</th>
        </tr>
      </thead>
      <tbody>${filas}</tbody>
    </table>`;
}

// ─── Reset reports ────────────────────────────

function resetReportes() {
  lastResult = "";
  lastErrors = [];
  lastSymbols = [];
  lastAst = null;
  lastDot = null;
  errorBadge.style.display = "none";
  renderTablaErrores([]);
  renderTablaSimbolos([]);
  renderAST(null);
}

// ─── Download buttons ─────────────────────────

document
  .getElementById("btn_descargar_resultado")
  .addEventListener("click", () => {
    if (!lastResult) {
      alert("No hay resultado para descargar.");
      return;
    }
    descargar("resultado.txt", lastResult);
  });

document
  .getElementById("btn_descargar_errores")
  .addEventListener("click", () => {
    if (!lastErrors.length) {
      alert("No hay errores para descargar.");
      return;
    }
    const csv =
      "Numero,Tipo,Descripcion,Linea,Columna\n" +
      lastErrors
        .map(
          (e, i) =>
            `${i + 1},"${e.tipo || ""}","${e.descripcion || ""}",${e.linea || ""},${e.columna || ""}`,
        )
        .join("\n");
    descargar("errores.csv", csv, "text/csv");
  });

document.getElementById("btn_descargar_tabla").addEventListener("click", () => {
  if (!lastSymbols.length) {
    alert("No hay tabla de símbolos para descargar.");
    return;
  }
  const csv =
    "Identificador,Tipo,Valor,Ambito,Linea,Columna\n" +
    lastSymbols
      .map(
        (s) =>
          `"${s.identificador || ""}","${s.tipo || ""}","${s.valor ?? ""}","${s.ambito || ""}",${s.linea || ""},${s.columna || ""}`,
      )
      .join("\n");
  descargar("tabla_simbolos.csv", csv, "text/csv");
});

document.getElementById("btn_descargar_ast").addEventListener("click", () => {
  if (!lastDot) {
    alert("No hay AST para descargar. Ejecuta el código primero.");
    return;
  }
  descargar("ast.dot", lastDot, "text/plain");
});

// ─── HTML escaping ────────────────────────────
function escHtml(str) {
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

// ─── Resize handles ───────────────────────────

(function initResize() {
  // ── Vertical: drag between editor and reports panels ──
  const resizeV = document.getElementById("resize-v");
  const editorPanel = document.querySelector(".editor-panel");
  const reportsPanel = document.querySelector(".reports-panel");

  resizeV.addEventListener("mousedown", (e) => {
    e.preventDefault();
    const startX = e.clientX;
    const startEditorW = editorPanel.getBoundingClientRect().width;
    const startReportsW = reportsPanel.getBoundingClientRect().width;

    resizeV.classList.add("dragging");
    document.body.style.cursor = "col-resize";
    document.body.style.userSelect = "none";

    function onMove(e) {
      const dx = e.clientX - startX;
      const newEditor = Math.max(200, startEditorW + dx);
      const newReports = Math.max(180, startReportsW - dx);
      editorPanel.style.flex = `0 0 ${newEditor}px`;
      reportsPanel.style.width = `${newReports}px`;
    }

    function onUp() {
      resizeV.classList.remove("dragging");
      document.body.style.cursor = "";
      document.body.style.userSelect = "";
      document.removeEventListener("mousemove", onMove);
      document.removeEventListener("mouseup", onUp);
      editor.refresh();
    }

    document.addEventListener("mousemove", onMove);
    document.addEventListener("mouseup", onUp);
  });

  // ── Horizontal: drag between workspace and console ──
  const resizeH = document.getElementById("resize-h");
  const workspace = document.querySelector(".workspace");
  const consoleSect = document.querySelector(".console-section");

  resizeH.addEventListener("mousedown", (e) => {
    e.preventDefault();
    const startY = e.clientY;
    const startWorkspaceH = workspace.getBoundingClientRect().height;
    const startConsoleH = consoleSect.getBoundingClientRect().height;

    resizeH.classList.add("dragging");
    document.body.style.cursor = "row-resize";
    document.body.style.userSelect = "none";

    function onMove(e) {
      const dy = e.clientY - startY;
      const newWorkH = Math.max(80, startWorkspaceH + dy);
      const newConsoleH = Math.max(50, startConsoleH - dy);
      workspace.style.flex = `0 0 ${newWorkH}px`;
      consoleSect.style.height = `${newConsoleH}px`;
      consoleSect.style.flexShrink = "0";
    }

    function onUp() {
      resizeH.classList.remove("dragging");
      document.body.style.cursor = "";
      document.body.style.userSelect = "";
      document.removeEventListener("mousemove", onMove);
      document.removeEventListener("mouseup", onUp);
      editor.refresh();
    }

    document.addEventListener("mousemove", onMove);
    document.addEventListener("mouseup", onUp);
  });
})();
