# MANUAL TÉCNICO

---

## 1. ARQUITECTURA DEL COMPILADOR

El compilador Golampi sigue una arquitectura de múltiples pasadas basada en el patrón de diseño Visitor, lo que permite una separación clara entre la gramática del lenguaje y la lógica de generación de código.

### 1.1 Estructura de la Carpeta src/Compiler

Esta carpeta contiene la lógica central del compilador. A continuación se detalla la función de cada archivo:

- Environment.php (Gestión de Ámbitos):
  - Implementa la tabla de símbolos mediante una estructura de árbol.
  - Maneja el "shadowing" de variables (una variable en un bloque interno puede ocultar una del bloque externo).
  - Calcula dinámicamente los offsets de la pila (stack offsets) para variables locales.
  - Diferencia entre ámbitos de función (que reinician el offset de la pila) y ámbitos de bloque (que heredan el offset del padre).

- Symbol.php (Definición de Símbolos):
  - Define el objeto Symbol, que almacena metadatos de variables y funciones.
  - Atributos clave: name (identificador), type (tipo de dato), offset (posición en la pila respecto a x29), size (tamaño en bytes) y ubicación original en el código (línea/columna) para reportes de errores.

- GolampiCompilerVisitor.php (Núcleo de Traducción):
  - Es el componente más extenso y complejo del sistema.
  - Fase de Hoisting: Realiza una primera pasada sobre el AST para registrar todas las funciones antes de generar código, permitiendo que las funciones sean llamadas antes de ser definidas.
  - Generación de Código ARM64: Implementa los métodos visit para cada regla de la gramática, traduciendo construcciones de alto nivel (if, for, switch) a etiquetas y saltos condicionales en ensamblador.
  - Gestión de Secciones: Administra buffers separados para las secciones .data (constantes y globales), .bss (memoria sin inicializar) y .text (instrucciones).

- GolampiErrorListener.php (Captura de Errores):
  - Sobrescribe el comportamiento por defecto de ANTLR para capturar errores léxicos y sintácticos.
  - Almacena los errores en una estructura compatible con la interfaz web para generar el reporte de errores HTML.

---

## 2. GESTIÓN DE MEMORIA Y BACKEND ARM64

El compilador genera código específicamente para la arquitectura AArch64 (64-bit ARM).

### 2.1 Uso de Registros

- x0 - x7: Utilizados para el paso de parámetros a funciones y valores de retorno.
- x8: Registro de sistema para llamadas a svc #0 (syscalls como write y exit).
- x19 - x28: Registros callee-saved (preservados por el llamador si se usan).
- x29 (Frame Pointer): Base para acceder a variables locales en el stack.
- x30 (Link Register): Almacena la dirección de retorno de funciones.
- s0 - s7: Registros de punto flotante (32-bit) para operaciones con float32.

### 2.2 Stack Frame (Pila)

Cada función reserva un espacio fijo (actualmente 2KB por simplicidad) para sus variables locales.

- El stack se mantiene alineado a 16 bytes siguiendo el estándar ARM64.
- Las variables locales se acceden mediante offsets negativos respecto a x29 (ej: [x29, #-16]).

### 2.3 Gestión del Heap

Los arreglos se alojan dinámicamente en una sección de memoria denominada Heap.

- Se reserva un bloque de 1MB en la sección .bss.
- La rutina interna \_malloc gestiona un puntero global (\_heap_ptr) que se incrementa linealmente con cada asignación de arreglo.

---

## 3. DIAGRAMA DE CLASES TÉCNICO

mermaid
classDiagram
class GolampiCompilerVisitor {
-array dataSection
-array bssSection
-array textSection
-Environment env
+visitProgram(ctx)
+visitFuncDecl(ctx)
+visitArrayLit(ctx)
+emit(instruction)
+emitLabel(name)
-emitPrintRoutines()
}

    class Environment {
        -Environment parent
        -array variables
        -int currentOffset
        +setVariable(name, type, size, line, col)
        +setFunction(name, type, line, col)
        +getVariable(name)
        +getLocalFrameSize()
    }

    class Symbol {
        +string name
        +string type
        +int size
        +int offset
        +int line
        +int column
        +string value
    }

    class GolampiErrorListener {
        -array errors
        +syntaxError(recognizer, symbol, line, col, msg, e)
        +getErrors()
    }

    GolampiCompilerVisitor o-- Environment : utiliza
    Environment *-- Symbol : contiene
    GolampiCompilerVisitor ..> GolampiErrorListener : consulta

---

## 4. FLUJO DE COMPILACIÓN (TOOLCHAIN)

El proceso de conversión de código Golampi a un binario ejecutable sigue estos pasos:

1.  Frontend (PHP): El GolampiCompilerVisitor genera un archivo de texto con extensión .s conteniendo el ensamblador ARM64.
2.  Ensamblado (as): Se utiliza aarch64-linux-gnu-as para convertir el .s en un objeto binario .o.
3.  Enlazado (ld): Se utiliza aarch64-linux-gnu-ld para crear el ejecutable final .bin.
4.  Emulación (QEMU): Debido a que la mayoría de servidores son x86, el binario se ejecuta mediante qemu-aarch64, emulando el entorno de CPU ARM.

---

## 5. OPTIMIZACIONES IMPLEMENTADAS

- Hoisting de Funciones: Permite la recursividad y el orden arbitrario de declaraciones de funciones.
- Short-circuit Evaluation: Los operadores && y || generan saltos condicionales para evitar evaluar la segunda expresión si el resultado ya está definido.
- Precisión Flotante: Implementación de redondeo manual para la impresión de números float32 sin depender de librerías externas de C.
