# Golampi Interpreter

Intérprete del lenguaje **Golampi** — un subconjunto de Go con tipos estáticos, arreglos, funciones con múltiples retornos, punteros y funciones embebidas. Implementado en PHP 8 con ANTLR4 y una interfaz web en HTML/JS.

---

## Tabla de contenidos

1. [Estructura del proyecto](#1-estructura-del-proyecto)
2. [Instalación y ejecución](#2-instalación-y-ejecución)
3. [Manual de usuario](#3-manual-de-usuario)
4. [Gramática formal de Golampi](#4-gramática-formal-de-golampi)
5. [Diagrama de clases](#5-diagrama-de-clases)
6. [Flujo de procesamiento](#6-flujo-de-procesamiento)
7. [Tabla de símbolos](#7-tabla-de-símbolos)
8. [Reporte de errores](#8-reporte-de-errores)
9. [Funciones embebidas](#9-funciones-embebidas)
10. [Semántica verificada](#10-semántica-verificada)

---

## 1. Estructura del proyecto

```
Golampi-Interpreter/
├── README.md
├── GolampiInterpreter/
│   ├── public/
│   │   ├── index.html        # Interfaz web
│   │   ├── app.js            # Lógica del frontend (CodeMirror, viz.js)
│   │   ├── styles.css        # Estilos y layout redimensionable
│   │   └── api.php           # Endpoint REST — ejecuta el intérprete
│   └── src/
│       ├── Golampi.g4        # Gramática ANTLR4
│       ├── GolampiLexer.php  # Generado por ANTLR4
│       ├── GolampiParser.php # Generado por ANTLR4
│       └── Interpreter/
│           ├── GolampiInterpreter.php  # Visitor/evaluador principal
│           ├── Environment.php         # Gestión de scopes y tabla de símbolos
│           ├── Signals.php             # Excepciones de control de flujo
│           ├── GolampiErrorListener.php# Captura de errores léxicos/sintácticos
│           └── GolampiASTBuilder.php   # Construcción del AST en DOT/Graphviz
└── Proyecto1/
    └── Proyecto 1_page-000X.jpg        # Especificación del lenguaje
```

---

## 2. Instalación y ejecución

### Requisitos

| Herramienta                   | Versión mínima |
| ----------------------------- | -------------- |
| PHP                           | 8.1            |
| Composer                      | 2.x            |
| ANTLR4                        | 4.13.2         |
| Java (para regenerar parsers) | 11+            |

### Pasos

```bash
# 1. Clonar el repositorio
git clone <url-del-repo>
cd Golampi-Interpreter/GolampiInterpreter

# 2. Instalar dependencias PHP
composer install

# 3. Iniciar el servidor de desarrollo
php -S 127.0.0.1:8000 -t public/

# 4. Abrir en el navegador
# http://127.0.0.1:8000
```

> Para regenerar los parsers después de modificar la gramática:
>
> ```bash
> java -jar antlr-4.13.2-complete.jar -Dlanguage=PHP -package Context \
>      -o src/Context src/Golampi.g4
> ```

---

## 3. Manual de usuario

### Interfaz general

La interfaz está dividida en tres paneles redimensionables mediante barras de arrastre:

```
┌─────────────────────┬─────────────────────────────┐
│                     │  Pestañas: Descargas │ Errores│ Símbolos
│   Editor de código  ├──────────────────────────────┤
│   (CodeMirror)      │  Tabla de reportes           │
│                     │                              │
├─────────────────────┴──────────────────────────────┤
│   Consola de salida                                │
└────────────────────────────────────────────────────┘
```

- **Barra vertical central**: arrastra para cambiar el ancho del editor vs. reportes.
- **Barra horizontal inferior**: arrastra para cambiar la altura del área superior vs. la consola.

### Ejecutar un programa

1. Escribir o pegar código Golampi en el editor.
2. Presionar **Ejecutar** (o `Ctrl+Enter`).
3. La consola muestra la salida estándar del programa.
4. La pestaña **Errores** muestra errores léxicos, sintácticos y semánticos.
5. La pestaña **Símbolos** muestra la tabla de símbolos final.

### Descargar el AST

1. Ejecutar cualquier programa sin errores de sintaxis.
2. Ir a la pestaña **Descargas** y presionar **Descargar SVG**.
3. Se descarga `ast.svg` con el árbol sintáctico renderizado con Graphviz.

> El DOT del AST también se imprime en la terminal donde corre el servidor PHP.

### Ejemplos de código

**Hola mundo**

```go
func main() {
    fmt.Println("Hola, mundo!")
}
```

**Variables y operaciones**

```go
func main() {
    var x int32 = 10
    var y float32 = 3.14
    const PI float32 = 3.14159
    z := x + 5
    fmt.Println(z, y, PI)
}
```

**Función con múltiples retornos**

```go
func dividir(a int32, b int32) (int32, bool) {
    if b == 0 {
        return 0, false
    }
    return a / b, true
}

func main() {
    resultado, ok := dividir(10, 2)
    if ok {
        fmt.Println(resultado)
    }
}
```

**Arreglos y bucles**

```go
func main() {
    var nums [5]int32 = [5]int32{3, 1, 4, 1, 5}
    for i := 0; i < 5; i++ {
        fmt.Println(nums[i])
    }
}
```

**Switch**

```go
func main() {
    day := 2
    switch day {
    case 1:
        fmt.Println("Lunes")
    case 2, 3:
        fmt.Println("Martes o Miércoles")
    default:
        fmt.Println("Otro día")
    }
}
```

---

## 4. Gramática formal de Golampi

La notación utilizada es:

- `<nombre>` — no-terminal (producción del lenguaje)
- `<palabra>` — palabra reservada (token literal)
- Símbolos de puntuación (`,` `;` `{` `}` `(` `)` `[` `]` `=` `:=` `:` `||` `&&` etc.) se escriben literalmente tal como aparecen en el código fuente.
- `|` — alternativa
- `...` — repetición de la misma estructura
- `ε` — producción vacía (ningún token)

---

### 4.1 Programa y nivel superior

```
<program>  ::= <topDecl> ...

<topDecl>  ::= <funcDecl>
             | <varDcl>
             | <consVarDcl>
```

---

### 4.2 Variables

```
<varDcl>  ::= <var> <id_list> <type>
            | <var> <id_list> <type> = <exp_list>
```

Ejemplos:

```go
var x int32
var x int32 = 10
var w, z int32 = 1, 2
```

---

### 4.3 Declaración corta de variables

```
<shortValDcl>  ::= <id_list> := <exp_list>
```

- Solo válida dentro de bloques.
- Al menos una variable del lado izquierdo debe ser nueva en el ámbito actual.

---

### 4.4 Constantes

```
<consVarDcl>  ::= <const> <id> <type> = <exp>
```

---

### 4.5 Arreglos

```
<arrayDcl>  ::= <var> <id> [ <exp> ] ... <type>
              | <var> <id> [ <exp> ] ... <type> = [ <exp> ] <type> { <exp>, ... }
```

Ejemplos:

```go
var a [5]int32
var b [3]int32 = [3]int32{1, 2, 3}
var m [2][3]int32
var mat [2][2]int32 = [2][2]int32{ {1, 2}, {3, 4} }
```

---

### 4.6 Asignaciones

```
<assignStmt>     ::= <lvalue_list> = <exp_list>
<augAssignStmt>  ::= <lvalue> += <exp>
                   | <lvalue> -= <exp>
                   | <lvalue> *= <exp>
                   | <lvalue> /= <exp>
<incDecStmt>     ::= <lvalue>++
                   | <lvalue>--

<lvalue_list>  ::= <lvalue> , <lvalue> , ...
<lvalue>       ::= <id>
                 | <lvalue> [ <exp> ]
                 | * <lvalue>
```

---

### 4.7 Funciones y parámetros

```
<functionDcl>  ::= <func> <id> ( <params> ) <type> { <stmts> }
                 | <func> <id> ( <params> ) ( <type>, ...) { <stmts> }
```

- Retorno simple: `<type>`
- Retorno múltiple: `( <type>, <type>, ... )`
- Sin retorno: se omite el tipo

Ejemplos:

```go
func suma(a int32, b int32) int32 {
    return a + b
}

func dividir(a int32, b int32) (int32, bool) {
    if b == 0 {
        return 0, false
    }
    return a / b, true
}
```

---

### 4.8 Sentencias de control de flujo

#### If

```
<ifStmt>  ::= <if> <cond> { <stmts> }
            | <if> <cond> { <stmts> } <else> { <stmts> }
```

- La condición debe ser de tipo `bool`. No se permiten paréntesis alrededor de la condición.
- `else if` se modela como un `<else>` que contiene otro `<ifStmt>`.

#### Switch

```
<switchStmt>  ::= <switch> <exp> {
                    <case> <exp_list>:
                      <stmts>
                    <default>:
                      <stmts>
                  }
```

- `<exp_list>` permite múltiples valores por caso: `case 2, 3:`.
- `<switch>` sin expresión actúa como if-else encadenado: `switch { case x > 0: ... }`.
- El `<default>` se ejecuta solo si ningún `<case>` coincidió, sin importar su posición.

#### For

```
<forstmt>  ::= <for> <varDcl>; <cond>; <exp> { <stmts> }
             | <for> <cond> { <stmts> }
             | <for> { <stmts> }
```

- Forma 1 (clásico): inicialización `;` condición `;` post-iteración.
- Forma 2 (while-style): solo condición booleana.
- Forma 3 (infinito): sin condición; controlado con `<break>` o `<return>`.
- No existe la palabra reservada `while`.

---

### 4.9 Sentencias de transferencia

| Sentencia    | Comportamiento                                        |
| ------------ | ----------------------------------------------------- |
| `<break>`    | Finaliza el bucle o `switch` más cercano              |
| `<continue>` | Salta a la siguiente iteración del bucle actual       |
| `<return>`   | Finaliza la función; puede retornar uno o más valores |

```
<returnStmt>  ::= <return> <exp_list>
                | <return>
```

---

### 4.10 Expresiones

Precedencia de operadores (de menor a mayor):

| Nivel         | Operadores                                    |
| ------------- | --------------------------------------------- |
| 1             | `\|\|`                                        |
| 2             | `&&`                                          |
| 3             | `==` `!=` `<` `<=` `>` `>=`                   |
| 4             | `+` `-`                                       |
| 5             | `*` `/` `%`                                   |
| 6 — unarios   | `-` `!` `&` `*`                               |
| 7 — primarios | llamadas, índices, literales, identificadores |

```
<exp>  ::= - <exp>
         | ! <exp>
         | & <exp>
         | * <exp>
         | <exp> * <exp>  |  <exp> / <exp>  |  <exp> % <exp>
         | <exp> + <exp>  |  <exp> - <exp>
         | <exp> == <exp>  |  <exp> != <exp>
         | <exp> <  <exp>  |  <exp> <= <exp>
         | <exp> >  <exp>  |  <exp> >= <exp>
         | <exp> && <exp>
         | <exp> || <exp>
         | <primary_exp>

<primary_exp>  ::= <primary_exp> . <id> ( <exp_list> )
                 | <primary_exp> ( <exp_list> )
                 | <primary_exp> [ <exp> ]
                 | <operand>

<operand>  ::= <literal>  |  <id>  |  ( <exp> )

<exp_list>  ::= <exp> , <exp> , ...
<id_list>   ::= <id> , <id> , ...
```

---

### 4.11 Tipos

```
<type>  ::= <primitive_type>
          | * <type>
          | [ <exp> ] <type>

<primitive_type>  ::= int32 | int | float32 | float64 | bool | rune | string
```

---

### 4.12 Literales

| Literal  | Forma                                           |
| -------- | ----------------------------------------------- |
| Entero   | `0`, `42`, `1000`                               |
| Flotante | `3.14`, `.5`, `1.0e10`, `2.5E-3`                |
| Booleano | `true`, `false`                                 |
| Rune     | `'a'`, `'\n'`, `'\u0041'`                       |
| Cadena   | `"Hola"`, `"Resultado:\n"`                      |
| Arreglo  | `[3]int32{1, 2, 3}`, `[2][2]int32{{1,2},{3,4}}` |
| Nulo     | `nil`                                           |

---

### 4.13 Identificadores y léxico

```
identifier  =  letter { letter | digit }
letter      =  unicode_letter | "_"
digit       =  unicode_digit
```

- Sensible a mayúsculas y minúsculas.
- No puede iniciar con un dígito ni coincidir con palabras reservadas.
- Caracteres Unicode permitidos: Latin, Griego, CJK, Árabe, y demás rangos del estándar Unicode para identificadores.

**Palabras reservadas:**

```
var  const  func  return  if  else  for  switch  case  default  break  continue
int32  int  float32  float64  bool  rune  string  true  false  nil
```

**Comentarios:**

```
// comentario de línea
/* comentario de bloque */
```

---

## 5. Diagrama de clases

```
┌──────────────────────────────────────────────────────────┐
│                       api.php                            │
│  + run(code: string): JSON                               │
│  - astToDotString(tree): string                          │
│  - astNodeVisit(node, &nodes, &edges): void              │
│  - dotEscLabel(text): string                             │
└──────────┬───────────────────────────────────────────────┘
           │ instancia y llama
           ▼
┌──────────────────────────────────────────────────────────┐
│               GolampiInterpreter                         │
│  - env: Environment                                      │
│  - output: string                                        │
│  - errors: array                                         │
│  - functions: array<string, FuncDeclContext>             │
│  ─────────────────────────────────────────────────────── │
│  + run(program, lexErrors): {salida, errores, tabla}     │
│  - callFunction(name, args, line, col): array            │
│  - execBlock(block, pushScope): void                     │
│  - execStmt(stmt): void                                  │
│  - execVarDecl(ctx): void                                │
│  - execConstDecl(ctx): void                              │
│  - execShortVarDecl(ctx): void                           │
│  - execAssign(ctx): void                                 │
│  - execAugAssign(ctx): void                              │
│  - execIncDec(ctx): void                                 │
│  - execIf(ctx): void                                     │
│  - execFor(ctx): void                                    │
│  - execSwitch(ctx): void                                 │
│  - execReturn(ctx): void                                 │
│  - evalExpr(expr): mixed                                 │
│  - evalExprMulti(expr): array                            │
│  - evalPrimary(primary): array                           │
│  - callBuiltin(name, args): mixed                        │
│  - callFmt(method, args): array                          │
│  - zeroValueFromCtx(typeCtx): mixed                      │
└──────────┬───────────────────────────────────────────────┘
           │ usa
           ▼
┌──────────────────────────────────────────────────────────┐
│                    Environment                           │
│  - scopes: array[]        -- pila de ámbitos             │
│  - scopeNames: string[]   -- nombres de scopes           │
│  - symbolTable: array[]   -- tabla de símbolos acumulada │
│  ─────────────────────────────────────────────────────── │
│  + pushScope(name): void                                 │
│  + popScope(): void                                      │
│  + define(name, type, value, isConst, line, col): void   │
│  + defineRef(name, refKey, type, line, col): void        │
│  + set(name, value, line, col): void                     │
│  + lookup(name): mixed                                   │
│  + existsInCurrentScope(name): bool                      │
│  + getSymbolTable(): array                               │
└──────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────┐
│                     Signals.php                          │
│  class ReturnSignal   extends RuntimeException           │
│    + values: array                                       │
│  class BreakSignal    extends RuntimeException           │
│  class ContinueSignal extends RuntimeException           │
│  class SemanticError  extends RuntimeException           │
│    + line: int                                           │
│    + col:  int                                           │
└──────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────┐
│               GolampiErrorListener                       │
│  + syntaxError(...): void  -- acumula en $errors[]       │
└──────────────────────────────────────────────────────────┘
```

---

## 6. Flujo de procesamiento

```
Código fuente (string)
        │
        ▼
┌───────────────────┐
│  GolampiLexer     │  Tokenización + reporte de errores léxicos
│  (ANTLR4)         │  Tokens: INT_LIT, ID, PLUS, FUNC, etc.
└────────┬──────────┘
         │ token stream
         ▼
┌───────────────────┐
│  GolampiParser    │  Análisis sintáctico + reporte de errores sintácticos
│  (ANTLR4)         │  Árbol: ProgramContext → TopDeclContext → ...
└────────┬──────────┘
         │ ProgramContext (AST)
         ▼
┌─────────────────────────────────────────────────┐
│              GolampiInterpreter                 │
│                                                 │
│  Fase 1 — Hoisting de funciones                 │
│    • Registra todos los funcDecl en $functions  │
│    • Valida: no duplicados, main sin params      │
│                                                 │
│  Fase 2 — Declaraciones globales                │
│    • Ejecuta var/const de nivel superior        │
│                                                 │
│  Fase 3 — Ejecución                             │
│    • Llama callFunction('main', ...)            │
│    • Ejecuta sentencias del cuerpo de main      │
│    • Las llamadas a otras funciones son         │
│      recursivas dentro de callFunction()        │
└────────┬────────────────────────────────────────┘
         │
         ▼
┌───────────────────────────────────────────────────────┐
│    Resultado JSON                                     │
│    {                                                  │
│      "salida":  "...",     ← output de fmt.Println    │
│      "errores": [...],     ← errores léx/sin/sem      │
│      "tabla":  [...],      ← tabla de símbolos        │
│      "dot":    "..."       ← DOT del AST (Graphviz)   │
│    }                                                  │
└───────────────────────────────────────────────────────┘
```

### Control de flujo interno

Las sentencias de transferencia se implementan mediante excepciones PHP que burbujean por la pila de llamadas y son capturadas en el nivel apropiado:

| Señal            | Lanzada por          | Capturada por                         |
| ---------------- | -------------------- | ------------------------------------- |
| `ReturnSignal`   | `execReturn()`       | `callFunction()`                      |
| `BreakSignal`    | `StmtBreak`          | `execFor()`, `execSwitch()`           |
| `ContinueSignal` | `StmtContinue`       | `execFor()`                           |
| `SemanticError`  | cualquier validación | `execStmt()` (se registra y continúa) |

---

## 7. Tabla de símbolos

Cada variable o constante declarada queda registrada en la tabla con los campos:

| Campo           | Descripción                                                             |
| --------------- | ----------------------------------------------------------------------- |
| `identificador` | Nombre de la variable/constante/función                                 |
| `tipo`          | `int32`, `float32`, `bool`, `rune`, `string`, `[]int32`, `*int32`, etc. |
| `valor`         | Valor en el momento de la declaración                                   |
| `ambito`        | `global`, nombre de la función, `block`, `for`                          |
| `linea`         | Línea en el código fuente                                               |
| `columna`       | Columna en el código fuente                                             |

La tabla se construye de forma acumulativa — cada `define()` en `Environment` agrega una entrada sin eliminar las anteriores, mostrando así el historial completo de declaraciones.

---

## 8. Reporte de errores

Los errores se clasifican en tres categorías:

| Tipo           | Ejemplos                                                                                                                      |
| -------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| **Léxico**     | Carácter no reconocido, string sin cerrar                                                                                     |
| **Sintáctico** | Estructura incompleta, token inesperado                                                                                       |
| **Semántico**  | Variable no declarada, identificador duplicado, tipo incompatible, nil en condición, división por cero, índice fuera de rango |

Cada error incluye: tipo, descripción, línea y columna.

La ejecución **no se detiene** ante errores semánticos: el intérprete registra el error y continúa con la siguiente sentencia.

---

## 9. Funciones embebidas

| Función                 | Firma                             | Descripción                                                           |
| ----------------------- | --------------------------------- | --------------------------------------------------------------------- |
| `fmt.Println(...)`      | `(args...) → void`                | Imprime valores separados por espacio + salto de línea                |
| `fmt.Print(...)`        | `(args...) → void`                | Imprime valores sin salto de línea                                    |
| `fmt.Printf(fmt, ...)`  | `(string, args...) → void`        | Formato estilo Go (`%d %s %f %v`)                                     |
| `fmt.Sprintf(fmt, ...)` | `(string, args...) → string`      | Formato como string                                                   |
| `len(x)`                | `(string\|array) → int32`         | Longitud de cadena (Unicode) o arreglo                                |
| `now()`                 | `() → string`                     | Fecha y hora actual `YYYY-MM-DD HH:MM:SS`                             |
| `substr(s, i, n)`       | `(string, int32, int32) → string` | Subcadena desde `i` de longitud `n` (error si índices inválidos)      |
| `typeOf(x)`             | `(any) → string`                  | Tipo del valor: `"int32"`, `"float32"`, `"bool"`, `"string"`, `"nil"` |

---

## 10. Semántica verificada

### Tipos y valores

| Tipo      | Valor cero   | Alias léxico |
| --------- | ------------ | ------------ |
| `int32`   | `0`          | `int`        |
| `float32` | `0.0`        | `float64`    |
| `bool`    | `false`      | —            |
| `rune`    | `0`          | —            |
| `string`  | `""`         | —            |
| `nil`     | `null` (PHP) | —            |

### Operadores

| Categoría             | Operadores                  | Reglas semánticas                                                                                                                                        |
| --------------------- | --------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Asignación compuesta  | `+=` `-=` `*=` `/=`         | Aplica la operación y reasigna; no permitido en constantes                                                                                               |
| Incremento/decremento | `++` `--`                   | Postfijo únicamente; no permitido en constantes                                                                                                          |
| Aritmético            | `+` `-`                     | `nil` lanza error; `string + string` concatena; `-` en string lanza error                                                                                |
| Aritmético            | `*` `/` `%`                 | `nil` lanza error; `string * int32` repite la cadena; `%` solo para `int32`; `/` y `%` detectan división por cero; `/` entre enteros usa división entera |
| Relacional            | `==` `!=` `<` `<=` `>` `>=` | `nil` lanza error; promoción automática `int32 → float32` antes de `===`                                                                                 |
| Lógico                | `&&` `\|\|`                 | Cortocircuito real; `nil` en cualquier operando lanza error                                                                                              |
| Lógico                | `!`                         | Negación booleana                                                                                                                                        |
| Puntero               | `&expr` `*expr`             | Obtiene dirección / desreferencia                                                                                                                        |

### Control de flujo

| Construcción        | Comportamiento                                                                                 |
| ------------------- | ---------------------------------------------------------------------------------------------- |
| `if`                | Condición debe ser bool; `nil` lanza error                                                     |
| `for` (while-style) | Condición debe ser bool; `nil` lanza error                                                     |
| `for` (clásico)     | Condición vacía = bucle infinito; `nil` en condición lanza error                               |
| `for` (infinito)    | Solo controlable con `break` o `return`                                                        |
| `switch`            | El `default` se ejecuta solo si ningún `case` coincidió, sin importar su posición en el fuente |
| `break`             | Termina el `for` o `switch` más cercano                                                        |
| `continue`          | Salta al paso `post` del `for` actual                                                          |

### Funciones

| Regla                 | Comportamiento                                                      |
| --------------------- | ------------------------------------------------------------------- |
| Hoisting              | Todas las funciones se registran antes de ejecutar cualquier código |
| Funciones duplicadas  | Error semántico en la segunda declaración                           |
| `main` sin parámetros | Validado en hoisting; error si tiene params                         |
| `main` sin retorno    | Validado en hoisting; error si tiene `returnType`                   |
| `main` no llamable    | `callFunction('main', ...)` lanza error si `line > 0`               |
| Paso por valor        | Los primitivos siempre se copian                                    |
| Paso por referencia   | Mediante `*tipo` en param y `&var` en argumento                     |
| Multi-retorno         | `x, y := f()` asigna los valores retornados directamente            |

### Arreglos

| Regla                      | Comportamiento                                                       |
| -------------------------- | -------------------------------------------------------------------- |
| Inicialización por defecto | Los elementos no provistos se llenan con el valor cero del tipo      |
| Acceso fuera de rango      | Error semántico con índice y longitud reportados                     |
| Multidimensionalidad       | `[2][3]int32` creado como array de arrays PHP                        |
| Literales `{...}`          | Tanto explícitos (`[3]int32{1,2,3}`) como anidados (`{{1,2},{3,4}}`) |

### Expresión corta `:=`

Al menos una variable del lado izquierdo debe ser nueva en el scope actual; las demás se reasignan.

---

## Tecnologías

| Componente                 | Tecnología                                  |
| -------------------------- | ------------------------------------------- |
| Lenguaje de implementación | PHP 8.4                                     |
| Generación de parser/lexer | ANTLR4 v4.13.2                              |
| Runtime PHP de ANTLR4      | `antlr/antlr4php-runtime` v0.9.1 (Composer) |
| Editor de código           | CodeMirror 5                                |
| Renderizado de AST         | `@viz-js/viz` v3.2.4 (CDN jsDelivr)         |
| Servidor de desarrollo     | `php -S` (built-in)                         |
