# Manual Técnico — Golampi Interpreter

---

## 1. Arquitectura general

El sistema es un **monolito PHP** sin frameworks. Un solo servidor HTTP expone el endpoint `public/api.php`, que recibe el código fuente, lo procesa y devuelve un JSON con cuatro campos:

| Campo     | Descripción                                                                    |
| --------- | ------------------------------------------------------------------------------ |
| `salida`  | Resultado de la ejecución (stdout de `fmt.Println`, `fmt.Print`, `fmt.Printf`) |
| `errores` | Array de errores léxicos, sintácticos y semánticos                             |
| `tabla`   | Tabla de símbolos con el estado final de cada identificador                    |
| `dot`     | Representación del AST en formato DOT (Graphviz)                               |

**Frontend:** HTML/CSS + CodeMirror + JavaScript puro. Se comunica con el backend mediante `fetch()` (POST JSON). No hay framework JS ni bundler.

```
Navegador
  └─ fetch POST /api.php  {"codigo_fuente": "..."}
       └─ api.php
            ├─ ANTLRv4 Lexer + Parser  → árbol de parseo (CST)
            ├─ GolampiASTBuilder       → AST simplificado + DOT
            ├─ GolampiInterpreter      → evaluación + tabla de símbolos
            └─ JSON response           → devuelve {salida, errores, tabla, dot}
```

---

## 2. Componentes principales

### `GolampiLexer.php` / `GolampiParser.php`

Generados automáticamente por ANTLR4 a partir de `Golampi.g4`. El lexer tokeniza la entrada; el parser construye el árbol de análisis sintáctico (CST).

### `GolampiErrorStrategy.php`

Extiende `DefaultErrorStrategy` de ANTLR. Implementa tres mecanismos para evitar que un error en una línea genere errores en cascada sobre las líneas siguientes:

- **Supresión en modo recuperación:** `sync()` retorna inmediatamente si `inErrorRecoveryMode()` es verdadero.
- **Eliminación de token único:** `singleTokenDeletion()` protege los identificadores (`ID=57`) para no eliminarlos como si fueran tokens espurios.
- **Sincronización por línea:** al recuperarse, avanza hasta encontrar un token que inicie una instrucción nueva o un salto de línea (canal `HIDDEN`).

### `GolampiErrorListener.php`

Captura los mensajes crudos de ANTLR y los traduce al español con mensajes descriptivos. Clasifica los errores en **Léxico**, **Sintáctico** o **Semántico**.

### `GolampiInterpreter.php`

Visitor PHP que recorre el AST (árbol generado por el parser) y ejecuta el código directamente. Fases de ejecución:

1. **Hoisting:** recorre todas las declaraciones `funcDecl` al nivel global y registra las funciones antes de ejecutar `main()`. Esto permite llamar funciones declaradas después de `main`.
2. **Ejecución de `main()`:** llama a `callFunction('main', ...)`, que crea un scope, vincula parámetros y ejecuta el bloque.
3. **Evaluación de expresiones:** maneja aritmética, comparaciones, operadores lógicos, indexación de arreglos y desreferencia de punteros.

### `Environment.php`

Gestiona los scopes como una pila de mapas (`$this->scopes[]`). Cada llamada a función o bloque `if`/`for` hace `pushScope(nombre)` y `popScope()` al salir.

La **tabla de símbolos** usa un mapa con clave compuesta `"nombre|ambito|lineaDecl|colDecl"`. Esto garantiza que:

- Cada identificador declarado en una posición del fuente aparezca **exactamente una vez** en el reporte.
- Las llamadas recursivas actualizan la entrada existente en lugar de acumular duplicados.

### `GolampiASTBuilder.php`

Construye una representación del árbol de análisis en formato **DOT** (Graphviz) para visualización. Se recorre por separado del intérprete para no mezclar lógica de evaluación con la de visualización.

---

## 3. Diagramas de diseño

### 3.1 Diagrama de Clases

El diagrama incluye las clases del backend (`GolampiInterpreter`, `Environment`, `GolampiASTBuilder`, `GolampiErrorStrategy`, `GolampiErrorListener`, `Signals`) con sus atributos, métodos y relaciones de dependencia/herencia.

[INSERTAR IMAGEN: Diagrama de Clases — se recomienda exportarlo desde draw.io o PlantUML en PNG/SVG]

**Relaciones clave:**

- `GolampiInterpreter` **usa** `Environment` (composición: crea la instancia en el constructor).
- `GolampiInterpreter` **usa** `Signals` (lanza instancias de `ReturnSignal`, `BreakSignal`, `ContinueSignal` como excepciones PHP).
- `GolampiErrorStrategy` **extiende** `DefaultErrorStrategy` de ANTLR (herencia).
- `GolampiErrorListener` **implementa** `ANTLRErrorListener` de ANTLR (herencia).
- `GolampiASTBuilder` **extiende** `GolampiBaseVisitor` (autogenerado por ANTLR).
- `GolampiInterpreter` **extiende** `GolampiBaseVisitor` (autogenerado por ANTLR).

---

### 3.2 Diagrama de Flujo de Procesamiento (AST y Tabla de Símbolos)

[INSERTAR IMAGEN: Diagrama de flujo que muestre el pipeline completo desde el código fuente hasta la generación del AST y la construcción de la Tabla de Símbolos]

El flujo se detalla también en texto en la **sección 5**.

---

## 4. Gramática formal (EBNF resumen)

Las reglas completas están en `src/Golampi.g4`. A continuación, el subconjunto más relevante:

```ebnf
program      ::= topDecl* EOF
topDecl      ::= funcDecl | varDecl ';'? | constDecl ';'?

(* Funciones *)
funcDecl     ::= 'func' ID '(' paramList? ')' returnType? block
paramList    ::= param (',' param)*
param        ::= ID type
returnType   ::= type | '(' typeList ')'

(* Variables y constantes *)
varDecl      ::= 'var' idList type ('=' exprList)?
constDecl    ::= 'const' ID type '=' expr
shortVarDecl ::= idList ':=' exprList

(* Bloque y sentencias *)
block        ::= '{' stmt* '}'
stmt         ::= varDecl | constDecl | shortVarDecl
               | assignStmt | augAssignStmt | incDecStmt
               | ifStmt | forStmt | switchStmt
               | returnStmt | 'break' | 'continue'
               | exprStmt | block

(* Control de flujo *)
ifStmt       ::= 'if' ifInit ';' expr block ('else' (ifStmt | block))?
               | 'if' expr block ('else' (ifStmt | block))?
ifInit       ::= varDecl | shortVarDecl | assignStmt

forStmt      ::= 'for' block                              (* infinito *)
               | 'for' forClause block                    (* clásico  *)
               | 'for' expr block                         (* while    *)
forClause    ::= forInit ';' expr? ';' forPost

switchStmt   ::= 'switch' expr? '{' caseClause* '}'
caseClause   ::= 'case' exprList ':' stmt*
               | 'default' ':' stmt*

(* Tipos *)
type         ::= 'int32' | 'float32' | 'bool' | 'rune' | 'string'
               | '[' INT_LIT ']' type       (* arreglo *)
               | '*' type                   (* puntero *)

(* Operadores — precedencia de menor a mayor *)
expr         ::= expr ('||') expr
               | expr ('&&') expr
               | expr ('==' | '!=' | '<' | '<=' | '>' | '>=') expr
               | expr ('+' | '-') expr
               | expr ('*' | '/' | '%') expr
               | unaryExpr

unaryExpr    ::= ('-' | '!' | '&' | '*') unaryExpr
               | primaryExpr

primaryExpr  ::= INT_LIT | FLOAT_LIT | STRING_LIT | BOOL_LIT | RUNE_LIT | 'nil'
               | ID | primaryExpr '[' expr ']'          (* índice *)
               | ID '(' argList? ')'                    (* llamada *)
               | 'fmt.Println' '(' argList? ')'         (* embebida *)
               | '(' expr ')'
```

---

## 5. Flujo de procesamiento

```
Código fuente (string)
       │
       ▼
 InputStream (ANTLR)
       │
       ▼
 GolampiLexer  ──► tokens (canal DEFAULT + canal HIDDEN para NEWLINEs)
       │
       ▼
 GolampiParser + GolampiErrorStrategy
   • Construye el CST
   • Si hay errores: GolampiErrorListener los captura y traduce
   • La recuperación continúa — no se aborta el análisis completo
       │
       ▼
 GolampiASTBuilder (Visitor)
   • Recorre el CST y produce el árbol AST simplificado
   • Genera la cadena DOT para Graphviz
       │
       ▼
 GolampiInterpreter (Visitor)
   • Fase 1 — Hoisting: registra todas las funciones
   • Fase 2 — Ejecución de main()
   • Por cada scope: Environment::pushScope / popScope
   • Por cada declaración: Environment::define → entrada en tabla de símbolos
   • Errores semánticos (tipos, variables no declaradas, etc.) se acumulan
       │
       ▼
 JSON response
   { salida, errores, tabla, dot }
```

[INSERTAR IMAGEN: Diagrama de Flujo de Procesamiento — captura del diagrama generado o exportado desde la herramienta de diagramación. Debe mostrar las etapas: Código Fuente → Lexer → Parser → ASTBuilder (DOT) → Interpreter → Tabla de Símbolos → JSON response]

---

## 6. Tabla de símbolos

Cada entrada contiene los campos:

| Campo           | Descripción                                                             |
| --------------- | ----------------------------------------------------------------------- |
| `identificador` | Nombre del símbolo                                                      |
| `tipo`          | Tipo de dato (`int32`, `función`, `*int32`, etc.)                       |
| `valor`         | Valor final tras la ejecución                                           |
| `ambito`        | Nombre del scope donde se declaró (`global`, `main`, nombre de función) |
| `linea`         | Línea de la declaración en el fuente                                    |
| `columna`       | Columna de la declaración en el fuente                                  |

Las funciones aparecen con `tipo = función` y `ambito = global`.

[INSERTAR IMAGEN: captura de la pestaña Tabla de Símbolos con el demo ejecutado — mostrar al menos 5-6 identificadores para que se vean todas las columnas]

---

## 7. Manejo de errores sin detención

El intérprete distingue tres clases de error:

- **Léxico:** token no reconocido por el lexer.
- **Sintáctico:** secuencia de tokens que no encaja con ninguna regla del parser.
- **Semántico:** error de tipo, variable no declarada, función no existente, etc.

Los errores léxicos y sintácticos los detecta ANTLR durante el parsing. El `GolampiErrorStrategy` recupera el estado del parser usando eliminación o inserción de un token único, luego sincroniza al inicio de la siguiente instrucción. Esto permite reportar múltiples errores en una sola pasada en lugar de abortar al primer fallo.

Los errores semánticos se capturan dentro de `execStmt()` con un bloque `try/catch(SemanticError)` que los acumula en `$this->errors[]` y continúa la ejecución con la siguiente instrucción.

---

## 8. Funciones embebidas disponibles

| Función                  | Descripción                                               |
| ------------------------ | --------------------------------------------------------- |
| `fmt.Println(...)`       | Imprime argumentos separados por espacio + salto de línea |
| `fmt.Print(...)`         | Igual pero sin salto de línea final                       |
| `fmt.Printf(fmt, ...)`   | Formato con `%s`, `%d`, `%f`, `%b`, `%c`, `%%`            |
| `len(s)`                 | Longitud de string o arreglo                              |
| `substr(s, inicio, fin)` | Subcadena                                                 |
| `toString(v)`            | Convierte cualquier valor a string                        |
| `toInt(s)`               | Parsea string a int32                                     |
| `toFloat(s)`             | Parsea string a float32                                   |
| `typeOf(v)`              | Devuelve el nombre del tipo como string                   |
| `now()`                  | Fecha/hora actual como string                             |
| `append(arr, v)`         | Agrega elemento al final de un arreglo                    |
