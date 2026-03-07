# Golampi Interpreter — Proyecto 1

Intérprete del lenguaje **Golampi** desarrollado como trabajo final del curso _Organización de Lenguajes y Compiladores 2_. Golampi es un subconjunto simplificado de Go con tipado estático, funciones, arreglos multidimensionales y punteros.

El backend está en PHP usando ANTLRv4 para el análisis léxico/sintáctico. El frontend es HTML/CSS/JS puro (CodeMirror como editor). Se comunican por HTTP con un único endpoint (`api.php`).

---

## Requisitos previos

| Herramienta | Versión mínima                            |
| ----------- | ----------------------------------------- |
| PHP         | 8.1                                       |
| Composer    | 2.x                                       |
| Java        | 11 _(solo para regenerar la gramática)_   |
| Navegador   | Cualquier moderno (Chrome, Firefox, Edge) |

> Las dependencias PHP (`antlr/antlr4-php-runtime`, `psr/log`) ya están en `GolampiInterpreter/vendor/`. No es necesario ejecutar `composer install` a menos que se borre esa carpeta.

---

## Cómo ejecutarlo

### Windows 11 — XAMPP / Apache

1. Copiar la carpeta `GolampiInterpreter/` dentro de `C:\xampp\htdocs\`.
2. Iniciar **Apache** desde el panel de XAMPP.
3. Abrir el navegador en `http://localhost/GolampiInterpreter/public/`.

> Si PHP no está en el PATH, usar el servidor embebido igual que en Linux desde la carpeta `GolampiInterpreter/`.

### Linux / Fedora — servidor embebido de PHP

```bash
cd GolampiInterpreter/
php -S localhost:8000 -t public/
```

Abrir el navegador en `http://localhost:8000`.

---

## Estructura del proyecto

```
Golampi-Interpreter/
│
├── README.md
├── Docs/
│   ├── ManualTecnico.md
│   └── ManualUsuario.md
│
├── Archivos_prueba/          # Archivos .golampi de ejemplo
│   ├── basicos.go
│   ├── funciones.go
│   ├── arreglos.go
│   ├── embebidas.go
│   └── intermedio.go
│
└── GolampiInterpreter/       # Aplicación principal
    ├── composer.json
    ├── public/               # Frontend (punto de entrada del servidor)
    │   ├── index.html
    │   ├── app.js
    │   ├── styles.css
    │   └── api.php           # Único endpoint HTTP (POST JSON)
    │
    ├── src/                  # Backend PHP
    │   ├── Golampi.g4        # Gramática fuente ANTLR4
    │   ├── GolampiLexer.php  # Generado por ANTLR
    │   ├── GolampiParser.php # Generado por ANTLR
    │   ├── GolampiBaseVisitor.php / GolampiBaseListener.php
    │   ├── ContextAliases.php
    │   └── Interpreter/
    │       ├── GolampiInterpreter.php   # Visitor principal — evalúa el AST
    │       ├── GolampiASTBuilder.php    # Construye el AST en formato DOT/JSON
    │       ├── GolampiErrorStrategy.php # Recuperación de errores sin detener análisis
    │       ├── GolampiErrorListener.php # Traduce mensajes de error al español
    │       ├── Environment.php          # Tabla de símbolos y gestión de scopes
    │       └── Signals.php              # Señales de control (return / break / continue)
    │
    └── vendor/               # Dependencias Composer (no editar)
```

---

## Módulos del sistema

El intérprete está dividido en cuatro módulos:

### Módulo Léxico

- Implementado por `GolampiLexer.php` (generado por ANTLR4 desde `Golampi.g4`).
- Tokeniza el código fuente en: identificadores, literales (`INT_LIT`, `FLOAT_LIT`, `STRING_LIT`, `RUNE_LIT`, `BOOL_LIT`), palabras reservadas y operadores.
- Los saltos de línea se mandan al canal `HIDDEN` (no participan en el parser pero el `ErrorStrategy` los usa para sincronización).

### Módulo Sintáctico

- Implementado por `GolampiParser.php` (generado por ANTLR4) + `GolampiErrorStrategy.php`.
- Construye el árbol de análisis concreto (CST) a partir de los tokens.
- `GolampiErrorStrategy` evita que un error en una línea genere errores en cascada: sincroniza al inicio de la siguiente instrucción sin abortar el análisis completo.
- `GolampiErrorListener` traduce los mensajes crudos de ANTLR al español.

### Módulo Semántico

- Implementado por `GolampiInterpreter.php` (Visitor) + `Environment.php`.
- Ejecuta el AST directamente: hoisting de funciones, gestión de scopes en pila, evaluación de expresiones, manejo de arreglos multidimensionales y punteros.
- Los errores semánticos (tipos incompatibles, variable no declarada, etc.) se acumulan en `$this->errors[]` y la ejecución continúa con la siguiente instrucción.
- La tabla de símbolos vive en `Environment.php` con clave compuesta `"nombre|ambito|lineaDecl|colDecl"` para evitar duplicados en funciones recursivas.

### Interfaz Gráfica (Frontend)

- `public/index.html` + `public/app.js` + `public/styles.css`.
- Editor CodeMirror con resaltado estilo Go (tema Dracula).
- Comunicación con el backend por `fetch()` POST JSON a `api.php`.
- Cuatro pestañas de reporte: **Errores**, **Tabla de Símbolos**, **AST** (SVG via Viz.js) y **DOT** (texto plano).
- Visualización del AST renderizada con **Viz.js** (Graphviz en WASM) directo en el navegador, sin dependencias externas.

---

## Evidencia de Pruebas Funcionales

Cada sección corresponde a uno de los archivos de prueba en `Archivos_prueba/`.

### Básicos — variables, constantes, tipos, operadores

[INSERTAR GIF/IMAGEN: cargar `basicos.go`, ejecutar y mostrar consola + tabla de símbolos]

### Funciones — declaración, llamada, retorno múltiple

[INSERTAR GIF/IMAGEN: cargar `funciones.go`, ejecutar y mostrar la consola con la salida]

### Arreglos — 1D, 2D, indexación y recorrido

[INSERTAR GIF/IMAGEN: cargar `arreglos.go`, ejecutar y mostrar la consola]

### Funciones embebidas — `len`, `substr`, `toString`, `now`, etc.

[INSERTAR GIF/IMAGEN: cargar `embebidas.go`, ejecutar y mostrar la consola]

### Intermedio — recursión, switch, for infinito con break

[INSERTAR GIF/IMAGEN: cargar `intermedio.go`, ejecutar y mostrar la consola]

### Detección de errores — léxico, sintáctico y semántico

[INSERTAR GIF/IMAGEN: escribir código con errores intencionales y mostrar la pestaña Errores con los tres tipos]

---

## Acceso al repositorio

> **Nota para el auxiliar:** el repositorio Git de este proyecto es privado. Se ha otorgado acceso a `@DiegoCali` / `@rubenralda` / `@AllVides` (según sección asignada). Si hay un problema de acceso, contactar directamente al autor.

---

## Regenerar la gramática (opcional)

Solo necesario si se modifica `Golampi.g4`:

```bash
cd GolampiInterpreter/src/
java -jar /ruta/al/antlr4-complete.jar \
     -Dlanguage=PHP -visitor -listener -package Context \
     -o . Golampi.g4
```

Sustituir `/ruta/al/antlr4-complete.jar` con la ruta real del jar de ANTLR 4.13.x.
