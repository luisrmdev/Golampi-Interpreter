/* ============================================
   GOLAMPI INTERPRETER — Frontend Logic
   ============================================ */

// ─── State ───────────────────────────────────
let lastResult = "";
let lastErrors = [];
let lastSymbols = [];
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
const DEMO_CODE = `// ============================================================
//  Golampi Interpreter — Demo completo
//  Prueba: variables · constantes · arreglos · funciones
//          flujo de control · operadores · strings · recursión
// ============================================================

const LIMITE int32  = 50
const BANNER string = "Golampi"

// Hoisting: main llama estas funciones definidas después
func cuadrado(n int32) int32 {
    return n * n
}

func divMod(a int32, b int32) (int32, int32) {
    return a / b, a % b
}

func fibonacci(n int32) int32 {
    if n <= 1 {
        return n
    }
    return fibonacci(n - 1) + fibonacci(n - 2)
}

func esPar(n int32) bool {
    return n % 2 == 0
}

func main() {
    // ── Primitivos y constantes ───────────────────────────
    fmt.Println("=== Intérprete", BANNER, "===")

    var entero   int32   = 42
    var flotante float64 = 3.14159
    var texto    string  = "hola mundo"
    var bandera  bool    = true
    var letra    rune    = 'G'
    fmt.Println("int32:", entero, "| float64:", flotante)
    fmt.Println("string:", texto, "| bool:", bandera, "| rune:", letra)

    // ── Declaración corta ─────────────────────────────────
    x := 20
    y := 6
    fmt.Println("x =", x, "| y =", y)

    // ── Operadores de asignación ──────────────────────────
    x += 10
    y *= 3
    x--
    fmt.Println("x+=10, y*=3, x--  →  x=", x, "y=", y)

    // ── Función simple ────────────────────────────────────
    fmt.Println("cuadrado(7) =", cuadrado(7))

    // ── Función con múltiple retorno ──────────────────────
    cociente, resto := divMod(x, y)
    fmt.Println(x, "/", y, "= cociente:", cociente, "resto:", resto)

    // ── Recursión: Fibonacci ──────────────────────────────
    fmt.Print("Fibonacci(0..7):")
    for i := 0; i < 8; i++ {
        fmt.Print(" ", fibonacci(i))
    }
    fmt.Println("")

    // ── Arreglo 1D: declaración, lectura e indexación en 0 ──
    var notas [5]int32 = [5]int32{90, 75, 88, 95, 60}
    var sumaNotas int32 = 0
    for i := 0; i < 5; i++ {
        sumaNotas += notas[i]
    }
    fmt.Println("Promedio notas:", sumaNotas / 5)
    notas[0] = 100                       // re-asignación, índice 0
    fmt.Println("notas[0] tras modificar:", notas[0])

    // ── Arreglo 2D: escritura y lectura multidimensional ──
    var mat [2][3]int32
    mat[0][0] = 1
    mat[0][1] = 2
    mat[0][2] = 3
    mat[1][0] = 4
    mat[1][1] = 5
    mat[1][2] = 6
    fmt.Println("mat[0][1] =", mat[0][1])
    fmt.Println("mat[1][2] =", mat[1][2])
    var sumaFila0 int32 = 0
    for jj := 0; jj < 3; jj++ {
        sumaFila0 += mat[0][jj]
    }
    fmt.Println("Suma fila 0:", sumaFila0)

    // ── Switch con default no último y multi-valor ─────────
    var dia int32 = 6
    switch dia {
    default:
        fmt.Println("Día desconocido")
    case 1, 2, 3, 4, 5:
        fmt.Println("Día hábil:", dia)
    case 6, 7:
        fmt.Println("Fin de semana, día:", dia)
    }

    // ── Switch sin expresión (if-else encadenado) ──────────
    var puntaje int32 = 78
    switch {
    case puntaje >= 90:
        fmt.Println("Nota: A")
    case puntaje >= 70:
        fmt.Println("Nota: B")
    default:
        fmt.Println("Nota: C")
    }

    // ── For while-style ───────────────────────────────────
    var potencia int32 = 1
    for potencia < 100 {
        potencia *= 2
    }
    fmt.Println("Primera potencia de 2 >= 100:", potencia)

    // ── For infinito con break ────────────────────────────
    var acum int32 = 0
    var j int32 = 0
    for {
        j++
        acum += j
        if acum >= LIMITE {
            break
        }
    }
    fmt.Println("Suma 1+2+... hasta >=" , LIMITE, ":", acum, "(j =", j, ")")

    // ── Continue ──────────────────────────────────────────
    fmt.Print("Impares del 1 al 15:")
    for k := 1; k <= 15; k++ {
        if esPar(k) {
            continue
        }
        fmt.Print(" ", k)
    }
    fmt.Println("")

    // ── Strings y funciones embebidas ─────────────────────
    fmt.Println("len(texto):",       len(texto))
    fmt.Println("substr(0,4):",      substr(texto, 0, 4))
    fmt.Println("toString(42):",     toString(42))
    fmt.Println("toInt(\"2025\"):",  toInt("2025"))
    fmt.Println("typeOf(entero):",   typeOf(entero))
    fmt.Println("typeOf(flotante):", typeOf(flotante))
    fmt.Println("now():",            now())

    // ── Printf con formato ────────────────────────────────
    fmt.Printf("%s + %s = %s\n", toString(x), toString(y), toString(x + y))

    fmt.Println("=== Fin ===")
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

  // DOT (for SVG download — generated by PHP)
  lastDot = datos.dot ?? null;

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

// ─── Viz.js (for SVG download) ─────────────────────
let _vizPromise = null;
function getViz() {
  if (!_vizPromise) _vizPromise = Viz.instance();
  return _vizPromise;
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
  lastDot = null;
  errorBadge.style.display = "none";
  renderTablaErrores([]);
  renderTablaSimbolos([]);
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

document
  .getElementById("btn_descargar_ast")
  .addEventListener("click", async () => {
    if (!lastDot) {
      alert("No hay AST para descargar. Ejecuta el código primero.");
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
