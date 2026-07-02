# Manual de Usuario — Golampi Interpreter

---

## 1. Instalación y puesta en marcha

No hay instalación de dependencias: la carpeta `vendor/` ya está incluida en el repositorio.

### Opción A — Linux / Fedora (servidor embebido de PHP)

1. Clonar o descomprimir el repositorio.
2. Abrir una terminal en la raíz del proyecto.
3. Ejecutar:
   ```bash
   cd GolampiInterpreter/
   php -S localhost:8000 -t public/
   ```
4. Abrir el navegador en `http://localhost:8000`.
5. La interfaz carga automáticamente con un programa de demostración en el editor.

[INSERTAR IMAGEN: captura de la terminal mostrando el servidor corriendo y el navegador abierto]

### Opción B — Windows 11 con XAMPP

1. Descargar e instalar [XAMPP](https://www.apachefriends.org/) (incluye PHP 8.x y Apache).
2. Copiar la carpeta `GolampiInterpreter/` dentro de `C:\xampp\htdocs\`.
3. Abrir el **Panel de Control de XAMPP** y presionar **Start** en la fila de Apache.
4. Abrir el navegador en `http://localhost/GolampiInterpreter/public/`.

[INSERTAR IMAGEN: captura del panel de XAMPP con Apache corriendo y el navegador abierto en la URL]

> Si PHP ya está en el PATH del sistema en Windows, también se puede usar el servidor embebido igual que en Linux.

---

## 2. Acceso

Luego de completar la instalación, la URL de acceso es:

- **Linux / servidor embebido:** `http://localhost:8000`
- **XAMPP / Apache:** `http://localhost/GolampiInterpreter/public/`

No se requiere login ni configuración adicional. La interfaz carga directamente con un programa de demostración ya escrito en el editor.

[INSERTAR IMAGEN: captura de la interfaz completa al cargar por primera vez]

---

## 3. Descripción de la interfaz

La pantalla se divide en tres zonas principales:

- **Barra superior:** nombre del archivo activo y botones de acción.
- **Área de trabajo:** editor de código (izquierda) y panel de reportes (derecha).
- **Consola:** panel inferior que muestra la salida del programa.

Las divisiones entre zonas se pueden arrastrar para cambiar el tamaño.

[INSERTAR IMAGEN: captura con las tres zonas marcadas — barra superior, área de trabajo (editor + panel reportes) y consola]

---

## 4. Botones de la barra superior

| Botón                   | Atajo    | Qué hace                                                                                    |
| ----------------------- | -------- | ------------------------------------------------------------------------------------------- |
| **Nuevo**               | `Ctrl+N` | Limpia el editor. Pide confirmación si hay contenido.                                       |
| **Abrir**               | `Ctrl+O` | Abre un explorador de archivos para cargar un `.golampi` o `.go` desde el disco.            |
| **Guardar**             | `Ctrl+S` | Descarga el contenido actual del editor como archivo con el nombre que aparece en la barra. |
| **Ejecutar / Analizar** | `F5`     | Envía el código al backend, ejecuta el intérprete y actualiza los cuatro reportes.          |
| **Limpiar consola**     | —        | Borra el texto de la consola sin afectar los reportes.                                      |

[INSERTAR IMAGEN: captura de la barra superior con los botones Nuevo, Abrir, Guardar y Ejecutar visibles]

---

## 5. Editor de código

- Resaltado de sintaxis estilo Go (modo **Dracula**).
- Numeración de líneas, cierre automático de llaves y paréntesis.
- Indicador de línea/columna en la esquina inferior derecha del editor.

Para ejecutar el programa, presionar `F5` o hacer clic en **Ejecutar**.

[INSERTAR IMAGEN: captura del editor con el código demo cargado — resaltado de sintaxis visible y numeración de líneas]

---

## 6. Consola de salida

Muestra la salida producida por las funciones `fmt.Println`, `fmt.Print` y `fmt.Printf` durante la ejecución.

- Si el programa no genera salida, aparece el mensaje `(Sin salida)`.
- Si hay un error de comunicación con el servidor, aparece el mensaje de error HTTP.

**Descargar salida:** botón `↓ Resultado` dentro de la pestaña de consola. Guarda el texto en `resultado.txt`.

[INSERTAR IMAGEN: captura de la consola con la salida del programa demo — idealmente algo con varias líneas de output]

---

## 7. Panel de reportes

El panel derecho tiene cuatro pestañas:

### 7.1 Pestaña Errores

Muestra una tabla con todos los errores detectados durante el análisis y la ejecución. Columnas:

| Columna         | Descripción                               |
| --------------- | ----------------------------------------- |
| **#**           | Número de error en orden de detección     |
| **Tipo**        | `Léxico`, `Sintáctico` o `Semántico`      |
| **Descripción** | Mensaje en español indicando qué está mal |
| **Línea**       | Línea del fuente donde ocurrió el error   |
| **Col**         | Columna                                   |

- Los errores **léxicos** aparecen en rojo oscuro.
- Los errores **sintácticos** en naranja.
- Los errores **semánticos** en amarillo.

Si no hay errores, aparece un ícono de verificación y el mensaje _"El código se ejecutó sin errores"_.

Cuando hay errores, el sistema cambia automáticamente a esta pestaña.

**Descargar errores:** botón `↓ Errores CSV`. Guarda la tabla en `errores.csv`.

[INSERTAR IMAGEN: captura de la pestaña Errores con al menos un error de cada tipo (Léxico, Sintáctico y Semántico) visibles en la tabla]

---

### 7.2 Pestaña Tabla de Símbolos

Muestra el estado final de todos los identificadores registrados durante la ejecución. Columnas:

| Columna           | Descripción                                                                                                                                 |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| **Identificador** | Nombre de la variable, constante o función                                                                                                  |
| **Tipo**          | Tipo de dato (`int32`, `float32`, `bool`, `string`, `rune`, `función`, `*int32`, etc.)                                                      |
| **Valor**         | Valor que tenía el identificador al final de la ejecución                                                                                   |
| **Ámbito**        | Scope donde fue declarado: `global` para funciones y constantes globales, o el nombre de la función donde se declaró (`main`, `suma`, etc.) |
| **Línea**         | Línea de la **declaración** en el código fuente (no de la asignación)                                                                       |
| **Col**           | Columna de la declaración                                                                                                                   |

**Puntos importantes:**

- Las **funciones** aparecen con `tipo = función`, `valor = (vacío)` y `ámbito = global`.
- Las **variables de parámetros** tienen como ámbito el nombre de la función a la que pertenecen.
- Si una función es recursiva (por ejemplo `fibonacci`), el parámetro `n` aparece **una sola vez** porque la tabla muestra la declaración, no cada llamada.
- El **orden** es: funciones primero (por línea de declaración), luego el resto de identificadores ordenados por línea.

**Descargar tabla:** botón `↓ Tabla CSV`. Guarda la tabla en `tabla_simbolos.csv`.

[INSERTAR IMAGEN: captura de la pestaña Tabla de Símbolos con el demo ejecutado — mostrar identificadores de distintos tipos y ámbitos]

---

### 7.3 Pestaña AST

Muestra el **árbol de sintaxis abstracta** del programa en formato visual (SVG generado con Viz.js/Graphviz a partir del DOT producido por el backend).

- Cada nodo representa una construcción del lenguaje: programa, función, bloque, sentencia, expresión, etc.
- Los nodos hoja muestran los valores literales o identificadores.

**Descargar AST:** botón `↓ AST SVG`. Guarda el árbol como imagen vectorial `ast.svg`. Se puede abrir en cualquier navegador para hacer zoom sin perder calidad.

> El botón de descarga requiere que se haya ejecutado el código al menos una vez en la sesión actual.

[INSERTAR IMAGEN: captura de la pestaña AST con el árbol del demo visible — hacer zoom para que se vean los nodos]

---

## 8. Cargar archivos de prueba

Los archivos en la carpeta `Archivos_prueba/` se pueden cargar directamente con el botón **Abrir**:

| Archivo         | Qué prueba                                                          |
| --------------- | ------------------------------------------------------------------- |
| `basicos.go`    | Variables, constantes, operadores y tipos primitivos                |
| `funciones.go`  | Declaración, llamada y múltiple retorno de funciones                |
| `arreglos.go`   | Arreglos 1D y 2D, indexación, recorrido con `for`                   |
| `embebidas.go`  | Funciones embebidas: `len`, `substr`, `toString`, `now`, etc.       |
| `intermedio.go` | Combinación de funciones recursivas, switch, for infinito con break |

---

## 9. Errores comunes y qué significan

| Mensaje                                                 | Causa probable                                                      |
| ------------------------------------------------------- | ------------------------------------------------------------------- |
| `Se encontró '=' pero se esperaba un valor o expresión` | Asignación incompleta: falta el valor después de `=`                |
| `Variable 'x' no declarada en este ámbito`              | Se usa una variable antes de declararla o fuera de su bloque        |
| `Función 'f' no declarada`                              | Se llama a una función que no existe en el fuente                   |
| `Tipos incompatibles: int32 y string`                   | Se intenta operar tipos que no son compatibles                      |
| `Índice fuera de rango`                                 | Se accede a un arreglo con un índice negativo o mayor que su tamaño |
| `Se encontró 'EOF' inesperado`                          | Falta cerrar una llave `}` al final del archivo                     |
