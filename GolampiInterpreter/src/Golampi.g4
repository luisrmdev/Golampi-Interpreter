/**
 * Golampi.g4  —  Gramática formal del lenguaje Golampi
 *
 * Organización de Lenguajes y Compiladores 2
 * Universidad San Carlos de Guatemala
 *
 * Basada en la especificación formal del Proyecto 1.
 * Target: ANTLR4 (PHP runtime / cualquier runtime)
 *
 * Características del lenguaje:
 *   - Tipos estáticos: int32, float32, bool, rune, string
 *   - Variables, constantes, nil
 *   - Operadores aritméticos, relacionales, lógicos, de asignación
 *   - Control de flujo: if/else, for (3 formas), switch/case
 *   - Funciones con múltiples retornos y hoisting
 *   - Arreglos de una y múltiples dimensiones
 *   - Punteros (paso por referencia)
 *   - Funciones embebidas: fmt.Println, len, now, substr, typeof
 *   - Comentarios de linea y bloque
 */

grammar Golampi;

// ================================================================
//  REGLAS DEL PARSER
// ================================================================

// ─────────────────────────────────────────────────────────────────
// Programa: secuencia de declaraciones de nivel superior
// ─────────────────────────────────────────────────────────────────

program
    : topDecl* EOF
    ;

topDecl
    : funcDecl          // func f(...) { }
    | varDecl   SEMI?   // var x int32 = 5
    | constDecl SEMI?   // const PI float32 = 3.14
    ;

// ─────────────────────────────────────────────────────────────────
// Funciones
//   func nombre(params) tipoRetorno { cuerpo }
//   func nombre(params) (tipo1, tipo2) { cuerpo }  <- multi-retorno
// ─────────────────────────────────────────────────────────────────

funcDecl
    : FUNC ID LPAREN paramList? RPAREN returnType? block
    ;

// Tipo de retorno: simple o múltiple
returnType
    : type_                             // func f() int32
    | LPAREN typeList RPAREN            // func f() (int32, bool)
    ;

typeList
    : type_ (COMMA type_)*
    ;

// Parámetros: a int32, b int32
paramList
    : param (COMMA param)*
    ;

param
    : ID type_                          // a int32
    ;

// ─────────────────────────────────────────────────────────────────
// Bloque y sentencias
// ─────────────────────────────────────────────────────────────────

block
    : LBRACE stmt* RBRACE
    ;

stmt
    : varDecl           SEMI?   # StmtVarDecl
    | constDecl         SEMI?   # StmtConstDecl
    | shortVarDecl      SEMI?   # StmtShortVarDecl
    | assignStmt        SEMI?   # StmtAssign
    | augAssignStmt     SEMI?   # StmtAugAssign
    | incDecStmt        SEMI?   # StmtIncDec
    | ifStmt                    # StmtIf
    | forStmt                   # StmtFor
    | switchStmt                # StmtSwitch
    | returnStmt        SEMI?   # StmtReturn
    | BREAK             SEMI?   # StmtBreak
    | CONTINUE          SEMI?   # StmtContinue
    | exprStmt          SEMI?   # StmtExpr
    | block                     # StmtBlock
    ;

// ─────────────────────────────────────────────────────────────────
// Declaración de variables
//   var x int32
//   var x int32 = 10
//   var x, y int32 = 1, 2
// ─────────────────────────────────────────────────────────────────

varDecl
    : VAR idList type_ (ASSIGN exprList)?
    ;

// ─────────────────────────────────────────────────────────────────
// Declaración de constantes
//   const PI float32 = 3.14
// ─────────────────────────────────────────────────────────────────

constDecl
    : CONST ID type_ ASSIGN expr
    ;

// Lista de identificadores: a, b, c
idList
    : ID (COMMA ID)*
    ;

// ─────────────────────────────────────────────────────────────────
// Declaración corta de variables (solo en bloques)
//   x := 10
//   x, y := 1, 2
// ─────────────────────────────────────────────────────────────────

shortVarDecl
    : idList DEFINE exprList
    ;

// ─────────────────────────────────────────────────────────────────
// Asignación simple
//   x = 10
//   a[0], b = 5, 6
// ─────────────────────────────────────────────────────────────────

assignStmt
    : lvalueList ASSIGN exprList
    ;

lvalueList
    : lvalue (COMMA lvalue)*
    ;

// Lado izquierdo de asignación: variable, índice de arreglo, o dereference
lvalue
    : ID                                        # SimpleLvalue
    | lvalue LBRACK expr RBRACK                 # IndexLvalue
    | STAR lvalue                               # DerefLvalue
    ;

// ─────────────────────────────────────────────────────────────────
// Asignación compuesta
//   x += 2   x -= 1   x *= 3   x /= 2
// ─────────────────────────────────────────────────────────────────

augAssignStmt
    : lvalue op=(PLUS_ASSIGN | MINUS_ASSIGN | STAR_ASSIGN | DIV_ASSIGN) expr
    ;

// ─────────────────────────────────────────────────────────────────
// Incremento / decremento postfijo
//   i++   i--
// ─────────────────────────────────────────────────────────────────

incDecStmt
    : lvalue op=(INC | DEC)
    ;

// ─────────────────────────────────────────────────────────────────
// Sentencia IF
//   if condición { }
//   if condición { } else { }
//   if condición { } else if ... { }
// ─────────────────────────────────────────────────────────────────

ifStmt
    : IF expr block (ELSE (ifStmt | block))?
    ;

// ─────────────────────────────────────────────────────────────────
// Sentencia FOR  (tres formas)
//
//   Forma 1 — clásica:  for i := 0; i < 5; i++ { }
//   Forma 2 — while:    for x > 0 { }
//   Forma 3 — infinita: for { }
//
// ANTLR4 resuelve la ambigüedad via LL(*):
//   - FOR LBRACE              → infinita
//   - FOR expr LBRACE         → while
//   - FOR forInit SEMI ...    → clásica (forInit puede ser vacío → FOR SEMI...)
// ─────────────────────────────────────────────────────────────────

forStmt
    : FOR block                                         # ForInfinite
    | FOR forClause block                               # ForClassic
    | FOR expr block                                    # ForWhile
    ;

// Cláusula del for clásico: init ; cond ; post
forClause
    : forInit SEMI expr? SEMI forPost
    ;

// Inicialización: declaración corta, asignación, o vacío
forInit
    : shortVarDecl          # ForInitShort
    | assignStmt            # ForInitAssign
    |                       # ForInitEmpty
    ;

// Post-iteración: i++, i--, i += 1, asignación, o vacío
forPost
    : incDecStmt            # ForPostIncDec
    | augAssignStmt         # ForPostAugAssign
    | assignStmt            # ForPostAssign
    |                       # ForPostEmpty
    ;

// ─────────────────────────────────────────────────────────────────
// Sentencia SWITCH
//   switch expr { case v1: ... case v2, v3: ... default: ... }
//   switch { case x > 0: ... }   ← sin expresión de control
// ─────────────────────────────────────────────────────────────────

switchStmt
    : SWITCH expr? LBRACE caseClause* RBRACE
    ;

caseClause
    : CASE exprList COLON stmt*     # SwitchCase
    | DEFAULT COLON stmt*           # SwitchDefault
    ;

// ─────────────────────────────────────────────────────────────────
// Sentencia RETURN
//   return
//   return x
//   return x, y
//
// Se usa una regla explícita para evitar la ambigüedad de exprList?:
// si el siguiente token puede iniciar una expresión, consumimos exprList.
// ─────────────────────────────────────────────────────────────────

returnStmt
    : RETURN exprList   # ReturnWithValue
    | RETURN            # ReturnVoid
    ;

// ─────────────────────────────────────────────────────────────────
// Sentencia de expresión (llamada a función)
//   fmt.Println("hola")
//   suma(a, b)
// ─────────────────────────────────────────────────────────────────

exprStmt
    : expr
    ;

// ─────────────────────────────────────────────────────────────────
// EXPRESIONES
//
// Precedencia (menor a mayor, ANTLR4 usa orden de alternativas):
//   1. ||
//   2. &&
//   3. == != < <= > >=
//   4. + -
//   5. * / %
//   6. Unarios: - ! & *
//   7. Primarios: llamadas, índices, literales, identificadores
// ─────────────────────────────────────────────────────────────────

exprList
    : expr (COMMA expr)*
    ;

expr
    : expr OR  expr                                             # OrExpr
    | expr AND expr                                             # AndExpr
    | expr op=(EQ | NEQ | LT | LE | GT | GE) expr              # RelationalExpr
    | expr op=(PLUS | MINUS) expr                               # AdditiveExpr
    | expr op=(STAR | SLASH | PERCENT) expr                     # MultiplicativeExpr
    | MINUS expr                                                # UnaryMinus
    | BANG  expr                                                # UnaryNot
    | AMP   expr                                                # AddressOf
    | STAR  expr                                                # Deref
    | primaryExpr                                               # PrimaryExprRule
    ;

// ─────────────────────────────────────────────────────────────────
// Expresiones primarias (mayor precedencia)
//
// El orden importa para resolver la ambigüedad entre:
//   f(x)  →  CallExpr  (más específico, se evalúa primero)
//   f.m() →  MethodCallExpr
//   a[i]  →  IndexExpr
//   expr  →  OperandExpr (más general, al final)
// ─────────────────────────────────────────────────────────────────

primaryExpr
    : primaryExpr DOT ID LPAREN exprList? RPAREN        # MethodCallExpr
    | primaryExpr LPAREN exprList? RPAREN               # CallExpr
    | primaryExpr LBRACK expr RBRACK                    # IndexExpr
    | operand                                           # OperandExpr
    ;

// Operandos: literals, identificadores, expresión entre paréntesis
operand
    : literal                   # LiteralOperand
    | ID                        # IdentOperand
    | LPAREN expr RPAREN        # ParenExpr
    ;

// ─────────────────────────────────────────────────────────────────
// Literales
// ─────────────────────────────────────────────────────────────────

literal
    : INT_LIT        # IntLit
    | FLOAT_LIT      # FloatLit
    | BOOL_LIT       # BoolLit
    | RUNE_LIT       # RuneLit
    | STRING_LIT     # StringLit
    | NIL            # NilLit
    | arrayLit       # ArrayLiteral
    ;

// ─────────────────────────────────────────────────────────────────
// Literales de arreglo
//   [3]int32{1, 2, 3}
//   [2][3]int32{{1,2,3},{4,5,6}}
// ─────────────────────────────────────────────────────────────────

arrayLit
    : arrayType LBRACE arrayElements? RBRACE
    ;

arrayElements
    : arrayElement (COMMA arrayElement)* COMMA?
    ;

// Elemento puede ser un literal explícito, un literal implícito {…}, o una expresión
arrayElement
    : arrayLit                              # ExplicitArrayElement
    | LBRACE arrayElements? RBRACE          # ImplicitArrayElement
    | expr                                  # ExprArrayElement
    ;

// ─────────────────────────────────────────────────────────────────
// Tipos
//   int32   float32   bool   rune   string
//   *int32           ← puntero
//   [5]int32         ← arreglo
//   [2][3]int32      ← arreglo multidimensional
// ─────────────────────────────────────────────────────────────────

type_
    : primitiveType                         # TypePrimitive
    | STAR type_                            # TypePointer
    | LBRACK expr RBRACK type_              # TypeArray
    ;

// Tipo del arreglo cuando se usa en literales (permite [2][3]int32)
arrayType
    : LBRACK expr RBRACK arrayType          # MultiDimArrayType
    | LBRACK expr RBRACK primitiveType      # BaseDimArrayType
    ;

primitiveType
    : INT32         # Int32Type
    | FLOAT32       # Float32Type
    | BOOL_TYPE     # BoolType
    | RUNE_TYPE     # RuneType
    | STRING_TYPE   # StringType
    ;

// ================================================================
//  REGLAS DEL LEXER
// ================================================================

// ─────────────────────────────────────────────────────────────────
// Palabras reservadas de control
// ─────────────────────────────────────────────────────────────────

VAR      : 'var'      ;
CONST    : 'const'    ;
FUNC     : 'func'     ;
RETURN   : 'return'   ;
IF       : 'if'       ;
ELSE     : 'else'     ;
FOR      : 'for'      ;
SWITCH   : 'switch'   ;
CASE     : 'case'     ;
DEFAULT  : 'default'  ;
BREAK    : 'break'    ;
CONTINUE : 'continue' ;

// ─────────────────────────────────────────────────────────────────
// Tipos (palabras reservadas)
// 'int' es alias de 'int32', 'float64' alias de 'float32'
// ─────────────────────────────────────────────────────────────────

INT32       : 'int32' | 'int'            ;
FLOAT32     : 'float32' | 'float64'      ;
BOOL_TYPE   : 'bool'                     ;
RUNE_TYPE   : 'rune'                     ;
STRING_TYPE : 'string'                   ;

// ─────────────────────────────────────────────────────────────────
// Literales booleanos y nil
// ─────────────────────────────────────────────────────────────────

BOOL_LIT : 'true' | 'false' ;
NIL      : 'nil'            ;

// ─────────────────────────────────────────────────────────────────
// Operadores compuestos (deben ir ANTES que los simples)
// ─────────────────────────────────────────────────────────────────

PLUS_ASSIGN  : '+=' ;
MINUS_ASSIGN : '-=' ;
STAR_ASSIGN  : '*=' ;
DIV_ASSIGN   : '/=' ;
DEFINE       : ':=' ;
INC          : '++' ;
DEC          : '--' ;
AND          : '&&' ;
OR           : '||' ;
EQ           : '==' ;
NEQ          : '!=' ;
LE           : '<=' ;
GE           : '>=' ;

// ─────────────────────────────────────────────────────────────────
// Operadores simples
// ─────────────────────────────────────────────────────────────────

ASSIGN  : '='  ;
PLUS    : '+'  ;
MINUS   : '-'  ;
STAR    : '*'  ;
SLASH   : '/'  ;
PERCENT : '%'  ;
BANG    : '!'  ;
LT      : '<'  ;
GT      : '>'  ;
AMP     : '&'  ;

// ─────────────────────────────────────────────────────────────────
// Delimitadores y puntuación
// ─────────────────────────────────────────────────────────────────

LPAREN : '(' ;
RPAREN : ')' ;
LBRACE : '{' ;
RBRACE : '}' ;
LBRACK : '[' ;
RBRACK : ']' ;
COMMA  : ',' ;
SEMI   : ';' ;
COLON  : ':' ;
DOT    : '.' ;

// ─────────────────────────────────────────────────────────────────
// Literales numéricos
//   Enteros:  0  42  1000
//   Flotantes: 3.14  .5  2.  1.0e10  2.5E-3
// ─────────────────────────────────────────────────────────────────

FLOAT_LIT
    : [0-9]+ '.' [0-9]* EXPONENT?
    | [0-9]* '.' [0-9]+ EXPONENT?
    | [0-9]+             EXPONENT
    ;

INT_LIT
    : '0'
    | [1-9][0-9]*
    ;

fragment EXPONENT
    : [eE] [+\-]? [0-9]+
    ;

// ─────────────────────────────────────────────────────────────────
// Literal rune (carácter)
//   'a'   '\n'   '\u0041'
// ─────────────────────────────────────────────────────────────────

RUNE_LIT
    : '\'' ( ~['\\\r\n] | ESC_SEQ ) '\''
    ;

// ─────────────────────────────────────────────────────────────────
// Literal string
//   "Hola Mundo"   "Resultado: \n"
// ─────────────────────────────────────────────────────────────────

STRING_LIT
    : '"' ( ~["\\\r\n] | ESC_SEQ )* '"'
    ;

fragment ESC_SEQ
    : '\\' ( [tnr\\'"0abfv]
           | 'u' HEX_DIGIT HEX_DIGIT HEX_DIGIT HEX_DIGIT
           | 'U' HEX_DIGIT HEX_DIGIT HEX_DIGIT HEX_DIGIT
                 HEX_DIGIT HEX_DIGIT HEX_DIGIT HEX_DIGIT
           )
    ;

fragment HEX_DIGIT : [0-9a-fA-F] ;

// ─────────────────────────────────────────────────────────────────
// Identificadores
//   Letras Unicode, dígitos y guión bajo
//   Debe comenzar con letra o _
// ─────────────────────────────────────────────────────────────────

ID
    : ID_START ID_CONTINUE*
    ;

fragment ID_START
    : [a-zA-Z_]
    | [\u00C0-\u00D6]
    | [\u00D8-\u00F6]
    | [\u00F8-\u02FF]
    | [\u0370-\u037D]
    | [\u037F-\u1FFF]
    | [\u200C-\u200D]
    | [\u2070-\u218F]
    | [\u2C00-\u2FEF]
    | [\u3001-\uD7FF]
    | [\uF900-\uFDCF]
    | [\uFDF0-\uFFFD]
    ;

fragment ID_CONTINUE
    : ID_START
    | [0-9]
    | [\u00B7]
    | [\u0300-\u036F]
    | [\u203F-\u2040]
    ;

// ─────────────────────────────────────────────────────────────────
// Espacios en blanco (ignorados)
// ─────────────────────────────────────────────────────────────────

WS
    : [ \t\r\n\f]+ -> skip
    ;

// ─────────────────────────────────────────────────────────────────
// Comentarios (ignorados)
//   // comentario de línea
//   /* comentario de bloque */
// ─────────────────────────────────────────────────────────────────

LINE_COMMENT
    : '//' ~[\r\n]* -> skip
    ;

BLOCK_COMMENT
    : '/*' .*? '*/' -> skip
    ;
