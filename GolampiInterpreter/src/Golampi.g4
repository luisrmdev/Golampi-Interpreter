
grammar Golampi;
program
    : topDecl* EOF
    ;
topDecl
    : funcDecl          
    | varDecl   SEMI?   
    | constDecl SEMI?   
    ;
funcDecl
    : FUNC ID LPAREN paramList? RPAREN returnType? block
    ;
returnType
    : type_                             
    | LPAREN typeList RPAREN            
    ;
typeList
    : type_ (COMMA type_)*
    ;
paramList
    : param (COMMA param)*
    ;
param
    : ID type_                          
    ;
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
varDecl
    : VAR idList type_ (ASSIGN exprList)?
    ;
constDecl
    : CONST ID type_ ASSIGN expr
    ;
idList
    : ID (COMMA ID)*
    ;
shortVarDecl
    : idList DEFINE exprList
    ;
assignStmt
    : lvalueList ASSIGN exprList
    ;
lvalueList
    : lvalue (COMMA lvalue)*
    ;
lvalue
    : ID                                        # SimpleLvalue
    | lvalue LBRACK expr RBRACK                 # IndexLvalue
    | STAR lvalue                               # DerefLvalue
    ;
augAssignStmt
    : lvalue op=(PLUS_ASSIGN | MINUS_ASSIGN | STAR_ASSIGN | DIV_ASSIGN) expr
    ;
incDecStmt
    : lvalue op=(INC | DEC)
    ;
ifStmt
    : IF ifInit SEMI expr block (ELSE (ifStmt | block))?   
    | IF expr block (ELSE (ifStmt | block))?               
    ;
ifInit
    : varDecl        # IfInitVar
    | shortVarDecl   # IfInitShort
    | assignStmt     # IfInitAssign
    ;
forStmt
    : FOR block                                         # ForInfinite
    | FOR forClause block                               # ForClassic
    | FOR expr block                                    # ForWhile
    ;
forClause
    : forInit SEMI expr? SEMI forPost
    ;
forInit
    : shortVarDecl          # ForInitShort
    | assignStmt            # ForInitAssign
    |                       # ForInitEmpty
    ;
forPost
    : incDecStmt            # ForPostIncDec
    | augAssignStmt         # ForPostAugAssign
    | assignStmt            # ForPostAssign
    |                       # ForPostEmpty
    ;
switchStmt
    : SWITCH expr? LBRACE caseClause* RBRACE
    ;
caseClause
    : CASE exprList COLON stmt*     # SwitchCase
    | DEFAULT COLON stmt*           # SwitchDefault
    ;
returnStmt
    : RETURN exprList   # ReturnWithValue
    | RETURN            # ReturnVoid
    ;
exprStmt
    : expr
    ;
exprList
    : expr (COMMA expr)*
    ;
expr
    : MINUS expr                                                # UnaryMinus
    | BANG  expr                                                # UnaryNot
    | AMP   expr                                                # AddressOf
    | STAR  expr                                                # Deref
    | expr op=(STAR | SLASH | PERCENT) expr                     # MultiplicativeExpr
    | expr op=(PLUS | MINUS) expr                               # AdditiveExpr
    | expr op=(EQ | NEQ | LT | LE | GT | GE) expr              # RelationalExpr
    | expr AND expr                                             # AndExpr
    | expr OR  expr                                             # OrExpr
    | primaryExpr                                               # PrimaryExprRule
    ;
primaryExpr
    : primaryExpr DOT ID LPAREN exprList? RPAREN        # MethodCallExpr
    | primaryExpr LPAREN exprList? RPAREN               # CallExpr
    | primaryExpr LBRACK expr RBRACK                    # IndexExpr
    | operand                                           # OperandExpr
    ;
operand
    : literal                   # LiteralOperand
    | ID                        # IdentOperand
    | LPAREN expr RPAREN        # ParenExpr
    ;
literal
    : INT_LIT        # IntLit
    | FLOAT_LIT      # FloatLit
    | BOOL_LIT       # BoolLit
    | RUNE_LIT       # RuneLit
    | STRING_LIT     # StringLit
    | NIL            # NilLit
    | arrayLit       # ArrayLiteral
    ;
arrayLit
    : arrayType LBRACE arrayElements? RBRACE
    ;
arrayElements
    : arrayElement (COMMA arrayElement)* COMMA?
    ;
arrayElement
    : arrayLit                              # ExplicitArrayElement
    | LBRACE arrayElements? RBRACE          # ImplicitArrayElement
    | expr                                  # ExprArrayElement
    ;
type_
    : primitiveType                         # TypePrimitive
    | STAR type_                            # TypePointer
    | LBRACK RBRACK type_                   # TypeSlice
    | LBRACK expr RBRACK type_              # TypeArray
    ;
arrayType
    : LBRACK expr RBRACK arrayType          # MultiDimArrayType
    | LBRACK expr RBRACK primitiveType      # BaseDimArrayType
    | LBRACK RBRACK arrayType               # SliceMultiDimType
    | LBRACK RBRACK primitiveType           # SliceBaseType
    ;
primitiveType
    : INT32         # Int32Type
    | FLOAT32       # Float32Type
    | BOOL_TYPE     # BoolType
    | RUNE_TYPE     # RuneType
    | STRING_TYPE   # StringType
    ;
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
INT32       : 'int32' | 'int'            ;
FLOAT32     : 'float32' | 'float64'      ;
BOOL_TYPE   : 'bool'                     ;
RUNE_TYPE   : 'rune'                     ;
STRING_TYPE : 'string'                   ;
BOOL_LIT : 'true' | 'false' ;
NIL      : 'nil'            ;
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
RUNE_LIT
    : '\'' ( ~['\\\r\n] | ESC_SEQ ) '\''
    ;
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
WS
    : [ \t\f]+ -> skip
    ;
NEWLINE
    : ('\r' '\n'? | '\n') -> channel(HIDDEN)
    ;
LINE_COMMENT
    : '//' ~[\r\n]* -> skip
    ;
BLOCK_COMMENT
    : '/*' .*? '*/' -> skip
    ;
