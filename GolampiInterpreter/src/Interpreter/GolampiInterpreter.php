<?php
// interprete de arbol de analisis para Golampi

// imports de contextos generados por ANTLR4
use Context\ProgramContext;
use Context\TopDeclContext;
use Context\FuncDeclContext;
use Context\BlockContext;
use Context\StmtVarDeclContext;
use Context\StmtConstDeclContext;
use Context\StmtShortVarDeclContext;
use Context\StmtAssignContext;
use Context\StmtAugAssignContext;
use Context\StmtIncDecContext;
use Context\StmtIfContext;
use Context\StmtForContext;
use Context\StmtSwitchContext;
use Context\StmtReturnContext;
use Context\StmtBreakContext;
use Context\StmtContinueContext;
use Context\StmtExprContext;
use Context\StmtBlockContext;
use Context\VarDeclContext;
use Context\ConstDeclContext;
use Context\ShortVarDeclContext;
use Context\AssignStmtContext;
use Context\AugAssignStmtContext;
use Context\IncDecStmtContext;
use Context\IfStmtContext;
use Context\IfInitVarContext;
use Context\IfInitShortContext;
use Context\IfInitAssignContext;
use Context\ForInfiniteContext;
use Context\ForWhileContext;
use Context\ForClassicContext;
use Context\ForClauseContext;
use Context\ForInitShortContext;
use Context\ForInitAssignContext;
use Context\ForPostIncDecContext;
use Context\ForPostAugAssignContext;
use Context\ForPostAssignContext;
use Context\SwitchStmtContext;
use Context\SwitchCaseContext;
use Context\SwitchDefaultContext;
use Context\ReturnWithValueContext;
use Context\ReturnVoidContext;
use Context\SimpleLvalueContext;
use Context\IndexLvalueContext;
use Context\DerefLvalueContext;
use Context\OrExprContext;
use Context\AndExprContext;
use Context\RelationalExprContext;
use Context\AdditiveExprContext;
use Context\MultiplicativeExprContext;
use Context\UnaryMinusContext;
use Context\UnaryNotContext;
use Context\AddressOfContext;
use Context\DerefContext;
use Context\PrimaryExprRuleContext;
use Context\MethodCallExprContext;
use Context\CallExprContext;
use Context\IndexExprContext;
use Context\OperandExprContext;
use Context\IdentOperandContext;
use Context\LiteralOperandContext;
use Context\ParenExprContext;
use Context\IntLitContext;
use Context\FloatLitContext;
use Context\BoolLitContext;
use Context\RuneLitContext;
use Context\StringLitContext;
use Context\NilLitContext;
use Context\ArrayLiteralContext;
use Context\ArrayLitContext;
use Context\ExplicitArrayElementContext;
use Context\ImplicitArrayElementContext;
use Context\ExprArrayElementContext;
use Context\TypePrimitiveContext;
use Context\TypePointerContext;
use Context\TypeArrayContext;
use Context\TypeSliceContext;
use Context\Int32TypeContext;
use Context\Float32TypeContext;
use Context\BoolTypeContext;
use Context\RuneTypeContext;
use Context\StringTypeContext;
use Context\BaseDimArrayTypeContext;
use Context\MultiDimArrayTypeContext;
use Context\SliceBaseTypeContext;
use Context\SliceMultiDimTypeContext;

class GolampiInterpreter
{
    // estado
    private Environment $env;

    private string $output = '';

    private array $errors = [];

    // funciones del usuario: nombre => FuncDeclContext
    private array $functions = [];

    // punto de entrada
    public function run($program, array $lexErrors = []): array
    {
        $this->env     = new Environment();
        $this->output  = '';
        $this->errors  = $lexErrors;
        $this->functions = [];

        // scope global
        $this->env->pushScope('global');

        try {
            // fase 1: hoisting de funciones
            foreach ($program->topDecl() as $topDecl) {
                if ($topDecl->funcDecl() !== null) {
                    $fn   = $topDecl->funcDecl();
                    $name = $fn->ID()->getText();
                    $fnLine = $fn->start->getLine();
                    $fnCol  = $fn->start->getCharPositionInLine() + 1;
                    // funciones duplicadas
                    if (isset($this->functions[$name])) {
                        $this->addError('Semántico',
                            "Función '{$name}' ya fue declarada",
                            $fnLine, $fnCol);
                    } else {
                        $this->functions[$name] = $fn;
                        // guardar en tabla de simbolos
                        $this->env->defineFunction($name, $fnLine, $fnCol);
                    }
                    // main no puede tener params ni tipo de retorno
                    if ($name === 'main') {
                        if ($fn->paramList() !== null && count($fn->paramList()->param()) > 0) {
                            $this->addError('Semántico',
                                "La función 'main' no puede recibir parámetros",
                                $fnLine, $fnCol);
                        }
                        if ($fn->returnType() !== null) {
                            $this->addError('Semántico',
                                "La función 'main' no puede tener tipo de retorno",
                                $fnLine, $fnCol);
                        }
                    }
                }
            }

            // fase 2: var/const globales
            foreach ($program->topDecl() as $topDecl) {
                if ($topDecl->funcDecl() === null) {
                    if ($topDecl->varDecl() !== null) {
                        $this->execVarDecl($topDecl->varDecl());
                    } elseif ($topDecl->constDecl() !== null) {
                        $this->execConstDecl($topDecl->constDecl());
                    }
                }
            }

            // fase 3: ejecutar main
            if (!isset($this->functions['main'])) {
                $this->addError('Semántico', "No se encontró la función 'main'", 0, 0);
            } else {
                $this->callFunction('main', [], 0, 0);
            }
        } catch (SemanticError $e) {
            $this->addError('Semántico', $e->getMessage(), $e->line, $e->col);
        } catch (\Throwable $e) {
            $this->addError('Interno', 'Error interno: ' . $e->getMessage(), 0, 0);
        }

        return [
            'salida'  => $this->output,
            'errores' => $this->errors,
            'tabla'   => $this->env->getSymbolTable(),
        ];
    }

    // invocacion de funciones del usuario
    private function callFunction(string $name, array $args, int $line, int $col): array
    {
        // no se puede llamar a main explicitamente
        if ($name === 'main' && ($line !== 0 || $col !== 0)) {
            throw new SemanticError("La función 'main' no puede ser invocada explícitamente", $line, $col);
        }
        if (!isset($this->functions[$name])) {
            throw new SemanticError("Función '{$name}' no declarada", $line, $col);
        }
        $fn = $this->functions[$name];

        // scope local
        $this->env->pushScope($name);
        $retVals = [];
        try {
            // vincular parametros
            $params = $fn->paramList() ? $fn->paramList()->param() : [];
            if (count($params) !== count($args)) {
                throw new SemanticError(
                    "Función '{$name}': se esperaban " . count($params) .
                    " argumento(s), se recibieron " . count($args),
                    $line, $col
                );
            }
            foreach ($params as $i => $param) {
                $pName = $param->ID()->getText();
                $pType = $this->resolveTypeName($param->type_());
                $arg   = $args[$i];
                $pLine = $param->ID()->getSymbol()->getLine();
                $pCol  = $param->ID()->getSymbol()->getCharPositionInLine() + 1;
                // si el argumento es una referencia y el param es puntero, usar defineRef
                if (is_array($arg) && isset($arg['__ref__']) && str_starts_with($pType, '*')) {
                    $this->env->defineRef($pName, $arg['__ref__'], substr($pType, 1), $pLine, $pCol);
                } else {
                    $this->env->define($pName, $pType, $arg, false, $pLine, $pCol);
                }
            }

            // ejecutar cuerpo
            $this->execBlock($fn->block());

        } catch (ReturnSignal $sig) {
            $retVals = $sig->values;
        } finally {
            $this->env->popScope();
        }
        return $retVals;
    }

    // ejecucion de bloques

    private function execBlock(BlockContext $block, bool $pushScope = false): void
    {
        if ($pushScope) {
            $this->env->pushScope('block');
        }
        try {
            foreach ($block->stmt() as $stmt) {
                $this->execStmt($stmt);
            }
        } finally {
            if ($pushScope) {
                $this->env->popScope();
            }
        }
    }

    // Dispatch de sentencias

    private function execStmt($stmt): void
    {
        // Las señales de control de flujo (return/break/continue) siempre burbujean.
        // Los SemanticError se registran y la ejecución continúa con la siguiente sentencia.
        try {
            $this->execStmtInner($stmt);
        } catch (ReturnSignal | BreakSignal | ContinueSignal $sig) {
            throw $sig;  // re-lanzar señales de control
        } catch (SemanticError $e) {
            $this->addError('Semántico', $e->getMessage(), $e->line, $e->col);
        } catch (\Throwable $e) {
            $this->addError('Interno', 'Error interno: ' . $e->getMessage(), 0, 0);
        }
    }

    private function execStmtInner($stmt): void
    {
        if ($stmt instanceof StmtVarDeclContext) {
            $this->execVarDecl($stmt->varDecl());
        } elseif ($stmt instanceof StmtConstDeclContext) {
            $this->execConstDecl($stmt->constDecl());
        } elseif ($stmt instanceof StmtShortVarDeclContext) {
            $this->execShortVarDecl($stmt->shortVarDecl());
        } elseif ($stmt instanceof StmtAssignContext) {
            $this->execAssign($stmt->assignStmt());
        } elseif ($stmt instanceof StmtAugAssignContext) {
            $this->execAugAssign($stmt->augAssignStmt());
        } elseif ($stmt instanceof StmtIncDecContext) {
            $this->execIncDec($stmt->incDecStmt());
        } elseif ($stmt instanceof StmtIfContext) {
            $this->execIf($stmt->ifStmt());
        } elseif ($stmt instanceof StmtForContext) {
            $this->execFor($stmt->forStmt());
        } elseif ($stmt instanceof StmtSwitchContext) {
            $this->execSwitch($stmt->switchStmt());
        } elseif ($stmt instanceof StmtReturnContext) {
            $this->execReturn($stmt->returnStmt());
        } elseif ($stmt instanceof StmtBreakContext) {
            throw new BreakSignal();
        } elseif ($stmt instanceof StmtContinueContext) {
            throw new ContinueSignal();
        } elseif ($stmt instanceof StmtExprContext) {
            $this->evalExpr($stmt->exprStmt()->expr());
        } elseif ($stmt instanceof StmtBlockContext) {
            $this->execBlock($stmt->block(), true);
        }
    }

    // Declaraciones de variables

    private function execVarDecl(VarDeclContext $ctx): void
    {
        $ids    = array_map(fn($t) => $t->getText(), $ctx->idList()->ID());
        $type   = $this->resolveTypeName($ctx->type_());
        $exprs  = $ctx->exprList() ? $ctx->exprList()->expr() : [];
        $line   = $ctx->start->getLine();
        $col    = $ctx->start->getCharPositionInLine() + 1;

        foreach ($ids as $i => $name) {
            if (isset($exprs[$i])) {
                $val = $this->evalExpr($exprs[$i]);
                // si el valor es ref y el tipo es puntero, usar defineRef
                if (is_array($val) && isset($val['__ref__']) && str_starts_with($type, '*')) {
                    $this->env->defineRef($name, $val['__ref__'], substr($type, 1), $line, $col);
                } else {
                    $this->env->define($name, $type, $val, false, $line, $col);
                }
            } elseif (count($ids) > 1 && count($exprs) === 1) {
                // multi-retorno en var
                $vals = $this->evalExprMulti($exprs[0]);
                foreach ($ids as $j => $n) {
                    $this->env->define($n, $type, $vals[$j] ?? $this->zeroValueFromCtx($ctx->type_()), false, $line, $col);
                }
                break; // ya procesamos todos
            } else {
                $this->env->define($name, $type, $this->zeroValueFromCtx($ctx->type_()), false, $line, $col);
            }
        }
    }

    private function execConstDecl(ConstDeclContext $ctx): void
    {
        $name = $ctx->ID()->getText();
        $type = $this->resolveTypeName($ctx->type_());
        $val  = $this->evalExpr($ctx->expr());
        $line = $ctx->start->getLine();
        $col  = $ctx->start->getCharPositionInLine() + 1;
        $this->env->define($name, $type, $val, true, $line, $col);
    }

    private function execShortVarDecl(ShortVarDeclContext $ctx): void
    {
        $ids   = array_map(fn($t) => $t->getText(), $ctx->idList()->ID());
        $exprs = $ctx->exprList()->expr();
        $line  = $ctx->start->getLine();
        $col   = $ctx->start->getCharPositionInLine() + 1;

        // evaluar todos antes de asignar; si hay un solo expr con multi-retorno, expandir
        if (count($ids) > 1 && count($exprs) === 1) {
            $vals = $this->evalExprMulti($exprs[0]);
        } else {
            $vals = array_map(fn($e) => $this->evalExpr($e), $exprs);
        }

        // al menos una variable debe ser nueva en el scope actual
        $hasNew = false;
        foreach ($ids as $name) {
            if (!$this->env->existsInCurrentScope($name)) {
                $hasNew = true;
                break;
            }
        }
        if (!$hasNew) {
            throw new SemanticError(
                'En una declaración corta (:=) al menos una variable debe ser nueva en el ámbito actual',
                $line, $col
            );
        }

        $isMultiRet = (count($ids) > 1 && count($exprs) === 1);
        foreach ($ids as $i => $name) {
            $val     = $vals[$i] ?? null;
            $srcExpr = $isMultiRet ? null : ($exprs[$i] ?? null);
            $type    = ($srcExpr !== null ? $this->inferLiteralType($srcExpr) : null)
                       ?? $this->inferType($val);
            if ($this->env->existsInCurrentScope($name)) {
                // reasignar si ya existe en scope
                $this->env->set($name, $val, $line, $col);
            } elseif (is_array($val) && isset($val['__ref__']) && str_starts_with($type, '*')) {
                // Declaración corta de puntero: p := &x
                $this->env->defineRef($name, $val['__ref__'], substr($type, 1), $line, $col);
            } else {
                $this->env->define($name, $type, $val, false, $line, $col);
            }
        }
    }

    // Asignación

    private function execAssign(AssignStmtContext $ctx): void
    {
        $lvalues = $ctx->lvalueList()->lvalue();
        $exprs   = $ctx->exprList()->expr();
        $line    = $ctx->start->getLine();
        $col     = $ctx->start->getCharPositionInLine() + 1;

        // Si el lado derecho es una sola llamada a función con múltiple retorno
        if (count($exprs) === 1 && count($lvalues) > 1) {
            $results = $this->evalExprMulti($exprs[0]);
            foreach ($lvalues as $i => $lval) {
                $this->setLvalue($lval, $results[$i] ?? null, $line, $col);
            }
        } else {
            $vals = array_map(fn($e) => $this->evalExpr($e), $exprs);
            foreach ($lvalues as $i => $lval) {
                $this->setLvalue($lval, $vals[$i] ?? null, $line, $col);
            }
        }
    }

    private function execAugAssign(AugAssignStmtContext $ctx): void
    {
        $op   = $ctx->op->getText();
        $line = $ctx->start->getLine();
        $col  = $ctx->start->getCharPositionInLine() + 1;
        $cur  = $this->getLvalue($ctx->lvalue(), $line, $col);
        $rhs  = $this->evalExpr($ctx->expr());

        $result = match ($op) {
            '+='  => $cur + $rhs,
            '-='  => $cur - $rhs,
            '*='  => $cur * $rhs,
            '/='  => $rhs == 0 ? throw new SemanticError("División por cero", $line, $col) : $cur / $rhs,
            default => throw new SemanticError("Operador compuesto desconocido: {$op}", $line, $col),
        };

        $this->setLvalue($ctx->lvalue(), $result, $line, $col);
    }

    private function execIncDec(IncDecStmtContext $ctx): void
    {
        $op   = $ctx->op->getText();
        $line = $ctx->start->getLine();
        $col  = $ctx->start->getCharPositionInLine() + 1;
        $cur  = $this->getLvalue($ctx->lvalue(), $line, $col);
        $this->setLvalue($ctx->lvalue(), $op === '++' ? $cur + 1 : $cur - 1, $line, $col);
    }

    // Lvalue helpers

    private function getLvalue($lval, int $line, int $col): mixed
    {
        if ($lval instanceof SimpleLvalueContext) {
            return $this->env->get($lval->ID()->getText(), $line, $col);
        } elseif ($lval instanceof IndexLvalueContext) {
            $arr = $this->getLvalue($lval->lvalue(), $line, $col);
            $idx = (int) $this->evalExpr($lval->expr());
            if (!is_array($arr)) {
                throw new SemanticError("Acceso de índice en variable que no es arreglo", $line, $col);
            }
            if ($idx < 0 || !array_key_exists($idx, $arr)) {
                throw new SemanticError("Índice {$idx} fuera de rango (longitud " . count($arr) . ")", $line, $col);
            }
            return $arr[$idx];
        } elseif ($lval instanceof DerefLvalueContext) {
            $name  = $this->getBaseName($lval->lvalue());
            $entry = $this->env->getEntry($name, $line, $col);
            if (!str_starts_with($entry['type'], '*')) {
                throw new SemanticError(
                    "Dereferencia inválida: '{$name}' es de tipo '{$entry['type']}', no es un puntero",
                    $line, $col
                );
            }
            if (!isset($entry['refKey'])) {
                throw new SemanticError(
                    "Dereferencia de puntero nulo: '{$name}' es nil",
                    $line, $col
                );
            }
            return $this->env->get($entry['refKey'], $line, $col);
        }
        throw new SemanticError("Lvalue no reconocido", $line, $col);
    }

    private function setLvalue($lval, mixed $value, int $line, int $col): void
    {
        if ($lval instanceof SimpleLvalueContext) {
            $this->env->set($lval->ID()->getText(), $value, $line, $col);
        } elseif ($lval instanceof IndexLvalueContext) {
            $indices = [];
            $curr    = $lval;
            while ($curr instanceof IndexLvalueContext) {
                array_unshift($indices, (int) $this->evalExpr($curr->expr()));
                $curr = $curr->lvalue();
            }
            if (!($curr instanceof SimpleLvalueContext)) {
                throw new SemanticError("Lvalue de arreglo no válido", $line, $col);
            }
            $baseName = $curr->ID()->getText();
            $base     = $this->env->get($baseName, $line, $col);
            if (!is_array($base)) {
                throw new SemanticError("Acceso de índice en variable que no es arreglo", $line, $col);
            }
            $base = $this->deepSetArray($base, $indices, $value, $line, $col);
            $this->env->set($baseName, $base, $line, $col);
        } elseif ($lval instanceof DerefLvalueContext) {
            $name  = $this->getBaseName($lval->lvalue());
            $entry = $this->env->getEntry($name, $line, $col);
            if (!str_starts_with($entry['type'], '*')) {
                throw new SemanticError(
                    "Dereferencia inválida: '{$name}' es de tipo '{$entry['type']}', no es un puntero",
                    $line, $col
                );
            }
            if (!$entry['isRef'] || !isset($entry['refKey'])) {
                throw new SemanticError(
                    "Dereferencia de puntero nulo: '{$name}' es nil",
                    $line, $col
                );
            }
            $this->env->set($entry['refKey'], $value, $line, $col);
        }
    }

    // asignacion recursiva en arreglos multidimensionales
    private function deepSetArray(array $arr, array $indices, mixed $value, int $line, int $col): array
    {
        $idx = array_shift($indices);
        // verificar limites
        if ($idx < 0 || !array_key_exists($idx, $arr)) {
            throw new SemanticError(
                "Índice {$idx} fuera de rango (longitud " . count($arr) . ")",
                $line, $col
            );
        }
        if (empty($indices)) {
            $arr[$idx] = $value;
        } else {
            if (!is_array($arr[$idx])) {
                throw new SemanticError(
                    "Acceso de índice en valor que no es arreglo (dimensión interna)",
                    $line, $col
                );
            }
            $arr[$idx] = $this->deepSetArray($arr[$idx], $indices, $value, $line, $col);
        }
        return $arr;
    }

    // nombre base de un lvalue (para punteros)
    private function getBaseName($lval): string
    {
        if ($lval instanceof SimpleLvalueContext) {
            return $lval->ID()->getText();
        } elseif ($lval instanceof IndexLvalueContext) {
            return $this->getBaseName($lval->lvalue());
        } elseif ($lval instanceof DerefLvalueContext) {
            return $this->getBaseName($lval->lvalue());
        }
        return '';
    }

    // Control de flujo

    private function execIf(IfStmtContext $ctx): void
    {
        $hasInit = $ctx->ifInit() !== null;
        if ($hasInit) {
            $this->env->pushScope('if-init');
        }

        try {
            if ($hasInit) {
                $init = $ctx->ifInit();
                if ($init instanceof IfInitVarContext) {
                    $this->execVarDecl($init->varDecl());
                } elseif ($init instanceof IfInitShortContext) {
                    $this->execShortVarDecl($init->shortVarDecl());
                } elseif ($init instanceof IfInitAssignContext) {
                    $this->execAssign($init->assignStmt());
                }
            }

            $condVal = $this->evalExpr($ctx->expr());
            if ($condVal === null) {
                $line = $ctx->start->getLine();
                $col  = $ctx->start->getCharPositionInLine() + 1;
                throw new SemanticError("La condición del if no puede ser nil", $line, $col);
            }

            if ((bool) $condVal) {
                $this->execBlock($ctx->block(0), true);
            } else {
                if ($ctx->ifStmt() !== null) {        // else if
                    $this->execIf($ctx->ifStmt());
                } elseif ($ctx->ELSE() !== null && $ctx->block(1) !== null) { // else
                    $this->execBlock($ctx->block(1), true);
                }
            }
        } finally {
            if ($hasInit) {
                $this->env->popScope();
            }
        }
    }

    private function execFor($forStmt): void
    {
        if ($forStmt instanceof ForInfiniteContext) {
            $this->env->pushScope('for');
            try {
                while (true) {
                    try {
                        $this->execBlock($forStmt->block(), true);  // scope nuevo por iteración
                    } catch (BreakSignal) {
                        break;
                    } catch (ContinueSignal) {
                    }
                }
            } finally {
                $this->env->popScope();
            }
        } elseif ($forStmt instanceof ForWhileContext) {
            $this->env->pushScope('for');
            $broken = false;
            try {
                while (!$broken) {
                    $condVal = $this->evalExpr($forStmt->expr());
                    if ($condVal === null) {
                        $line = $forStmt->start->getLine();
                        $col  = $forStmt->start->getCharPositionInLine() + 1;
                        throw new SemanticError("La condición del for no puede ser nil", $line, $col);
                    }
                    if (!(bool) $condVal) break;
                    try {
                        $this->execBlock($forStmt->block(), true);  // scope nuevo por iteración
                    } catch (BreakSignal) {
                        $broken = true;
                    } catch (ContinueSignal) {
                        // continúa
                    }
                }
            } finally {
                $this->env->popScope();
            }
        } elseif ($forStmt instanceof ForClassicContext) {
            $this->env->pushScope('for');
            try {
                $clause = $forStmt->forClause();

                // Init
                $init = $clause->forInit();
                if ($init instanceof ForInitShortContext) {
                    $this->execShortVarDecl($init->shortVarDecl());
                } elseif ($init instanceof ForInitAssignContext) {
                    $this->execAssign($init->assignStmt());
                }

                // Condition + body + post
                $broken = false;
                while (!$broken) {
                    // Condición (puede ser vacía → true)
                    if ($clause->expr() !== null) {
                        $condVal = $this->evalExpr($clause->expr());
                        if ($condVal === null) {
                            $line = $forStmt->start->getLine();
                            $col  = $forStmt->start->getCharPositionInLine() + 1;
                            throw new SemanticError("La condición del for no puede ser nil", $line, $col);
                        }
                        if (!(bool) $condVal) break;
                    }

                    try {
                        $this->execBlock($forStmt->block(), true);  // scope nuevo por iteración
                    } catch (BreakSignal) {
                        $broken = true;
                        break;
                    } catch (ContinueSignal) {
                        // Post
                    }

                    // Post
                    $post = $clause->forPost();
                    if ($post instanceof ForPostIncDecContext) {
                        $this->execIncDec($post->incDecStmt());
                    } elseif ($post instanceof ForPostAugAssignContext) {
                        $this->execAugAssign($post->augAssignStmt());
                    } elseif ($post instanceof ForPostAssignContext) {
                        $this->execAssign($post->assignStmt());
                    }
                }
            } finally {
                $this->env->popScope();
            }
        }
    }

    private function execSwitch(SwitchStmtContext $ctx): void
    {
        $control        = $ctx->expr() !== null ? $this->evalExpr($ctx->expr()) : null;
        $matched        = false;
        $defaultClause  = null;   // guardamos el default para el final

        foreach ($ctx->caseClause() as $clause) {
            if ($clause instanceof SwitchDefaultContext) {
                $defaultClause = $clause;   // no lo ejecutamos aún
                continue;
            }
            // SwitchCaseContext
            if ($control === null) {
                // switch { case expr: ... }  — evaluar la expr como booleano
                foreach ($clause->exprList()->expr() as $e) {
                    if ((bool) $this->evalExpr($e)) {
                        $matched = true;
                        break;
                    }
                }
            } else {
                foreach ($clause->exprList()->expr() as $e) {
                    if ($control === $this->evalExpr($e)) {
                        $matched = true;
                        break;
                    }
                }
            }
            if ($matched) {
                try {
                    foreach ($clause->stmt() as $s) {
                        $this->execStmt($s);
                    }
                } catch (BreakSignal) {
                    // salida explícita del switch
                }
                return;   // ya encontramos la rama, salimos
            }
        }

        // Ningún case coincidió → ejecutar default (sin importar su posición en el fuente)
        if ($defaultClause !== null) {
            try {
                foreach ($defaultClause->stmt() as $s) {
                    $this->execStmt($s);
                }
            } catch (BreakSignal) {
                // salida
            }
        }
    }

    private function execReturn($returnStmt): void
    {
        if ($returnStmt instanceof ReturnWithValueContext) {
            $exprs  = $returnStmt->exprList()->expr();
            // Si es un solo expr y es llamada → puede ser multi-retorno
            if (count($exprs) === 1) {
                $vals = $this->evalExprMulti($exprs[0]);
            } else {
                $vals = array_map(fn($e) => $this->evalExpr($e), $exprs);
            }
            throw new ReturnSignal($vals);
        } else {
            // ReturnVoidContext
            throw new ReturnSignal([]);
        }
    }

    // Evaluación de expresiones

    private function evalExpr($expr): mixed
    {
        $vals = $this->evalExprMulti($expr);
        return $vals[0] ?? null;
    }

    private function evalExprMulti($expr): array
    {
        // cortocircuito en booleanos
        if ($expr instanceof OrExprContext) {
            $line = $expr->start->getLine();
            $col  = $expr->start->getCharPositionInLine() + 1;
            $left = $this->evalExpr($expr->expr(0));
            if ($left === null) {
                throw new SemanticError("Operador '||' no aplicable a nil", $line, $col);
            }
            // cortocircuito: izquierdo true -> no evaluar derecho
            if ((bool) $left) return [true];
            $right = $this->evalExpr($expr->expr(1));
            if ($right === null) {
                throw new SemanticError("Operador '||' no aplicable a nil", $line, $col);
            }
            return [(bool) $right];
        }
        if ($expr instanceof AndExprContext) {
            $line = $expr->start->getLine();
            $col  = $expr->start->getCharPositionInLine() + 1;
            $left = $this->evalExpr($expr->expr(0));
            if ($left === null) {
                throw new SemanticError("Operador '&&' no aplicable a nil", $line, $col);
            }
            // cortocircuito: izquierdo false -> no evaluar derecho
            if (!(bool) $left) return [false];
            $right = $this->evalExpr($expr->expr(1));
            if ($right === null) {
                throw new SemanticError("Operador '&&' no aplicable a nil", $line, $col);
            }
            return [(bool) $right];
        }

        // Relacional
        if ($expr instanceof RelationalExprContext) {
            $left  = $this->evalExpr($expr->expr(0));
            $right = $this->evalExpr($expr->expr(1));
            $op    = $expr->op->getText();
            $line  = $expr->start->getLine();
            $col   = $expr->start->getCharPositionInLine() + 1;
            if ($left === null || $right === null) {
                // nil sólo se puede comparar con == y !=
                if ($op === '==' || $op === '!=') {
                    $result = $op === '==' ? ($left === $right) : ($left !== $right);
                    return [$result];
                }
                throw new SemanticError("Operador relacional '{$op}' no aplicable a nil", $line, $col);
            }
            // Promoción int32 → float32 para comparación numérica
            if (is_int($left) && is_float($right)) $left  = (float) $left;
            if (is_float($left) && is_int($right)) $right = (float) $right;
            $result = match ($op) {
                '=='  => $left === $right,
                '!='  => $left !== $right,
                '<'   => $left < $right,
                '<='  => $left <= $right,
                '>'   => $left > $right,
                '>='  => $left >= $right,
                default => false,
            };
            return [$result];
        }

        // Aritmética
        if ($expr instanceof AdditiveExprContext) {
            $left  = $this->evalExpr($expr->expr(0));
            $right = $this->evalExpr($expr->expr(1));
            $op    = $expr->op->getText();
            $line  = $expr->start->getLine();
            $col   = $expr->start->getCharPositionInLine() + 1;
            if ($left === null || $right === null) {
                throw new SemanticError("Operador '{$op}' no aplicable a nil", $line, $col);
            }
            // Operaciones con strings
            if (is_string($left) || is_string($right)) {
                if ($op === '+') {
                    // Solo string + string es válido en Golampi
                    if (!is_string($left) || !is_string($right)) {
                        $leftType  = $this->inferType($left);
                        $rightType = $this->inferType($right);
                        throw new SemanticError(
                            "Incompatibilidad de tipos en '+': no se puede operar '{$leftType}' con '{$rightType}'",
                            $line, $col
                        );
                    }
                    return [$left . $right];
                }
                throw new SemanticError("Operador '{$op}' no es aplicable a string", $line, $col);
            }
            return [$op === '+' ? $left + $right : $left - $right];
        }

        if ($expr instanceof MultiplicativeExprContext) {
            $left  = $this->evalExpr($expr->expr(0));
            $right = $this->evalExpr($expr->expr(1));
            $op    = $expr->op->getText();
            $line  = $expr->start->getLine();
            $col   = $expr->start->getCharPositionInLine() + 1;
            if ($left === null || $right === null) {
                throw new SemanticError("Operador '{$op}' no aplicable a nil", $line, $col);
            }
            if ($op === '*') {
                // string * int32 -> repeticion de cadena
                if (is_string($left) && is_int($right))   return [str_repeat($left,  max(0, $right))];
                if (is_int($left)    && is_string($right)) return [str_repeat($right, max(0, $left))];
                return [$left * $right];
            }
            if ($op === '/') {
                if ($right == 0) throw new SemanticError("División por cero", $line, $col);
                return [is_int($left) && is_int($right) ? intdiv($left, $right) : $left / $right];
            }
            // % solo valido para int32
            if (!is_int($left) || !is_int($right)) {
                throw new SemanticError("Operador '%' solo es válido para int32", $line, $col);
            }
            if ($right === 0) throw new SemanticError("Módulo por cero", $line, $col);
            return [$left % $right];
        }

        // Unarios
        if ($expr instanceof UnaryMinusContext) {
            return [-$this->evalExpr($expr->expr(0))];
        }
        if ($expr instanceof UnaryNotContext) {
            return [!(bool) $this->evalExpr($expr->expr(0))];
        }
        if ($expr instanceof AddressOfContext) {
            // & ID  — devolvemos un objeto 'ref'
            $inner = $expr->expr(0);
            $name  = $this->extractIdentName($inner);
            $line  = $expr->start->getLine();
            $col   = $expr->start->getCharPositionInLine() + 1;
            if ($name === null) {
                throw new SemanticError("& solo puede aplicarse a variables", $line, $col);
            }
            return [['__ref__' => $name]];
        }
        if ($expr instanceof DerefContext) {
            $inner   = $expr->expr(0);
            $line    = $expr->start->getLine();
            $col     = $expr->start->getCharPositionInLine() + 1;

            $varName = $this->extractIdentName($inner);
            if ($varName !== null && $this->env->exists($varName)) {
                try {
                    $entry = $this->env->getEntry($varName, $line, $col);
                    if (!str_starts_with($entry['type'], '*')) {
                        throw new SemanticError(
                            "Dereferencia inválida: '{$varName}' es de tipo '{$entry['type']}', no es un puntero",
                            $line, $col
                        );
                    }

                    // Estrategia 1: almacenado con defineRef (isRef=true, refKey='x')
                    // env->get() ya seguiría la referencia automáticamente, así que
                    // accedemos directamente al refKey para el valor apuntado.
                    if ($entry['isRef'] && $entry['refKey'] !== null) {
                        return [$this->env->get($entry['refKey'], $line, $col)];
                    }

                    // Estrategia 2: valor almacenado como ['__ref__' => 'x']
                    if (is_array($entry['value']) && isset($entry['value']['__ref__'])) {
                        return [$this->env->get($entry['value']['__ref__'], $line, $col)];
                    }

                    // nil
                    throw new SemanticError(
                        "Dereferencia de puntero nulo: '{$varName}' es nil",
                        $line, $col
                    );
                } catch (SemanticError $sErr) {
                    throw $sErr;
                } catch (\Throwable) { /* caer al fallback de abajo */ }
            }

            // Fallback para expresiones que no son identificadores simples
            $val = $this->evalExpr($inner);
            if ($val === null) {
                throw new SemanticError("Dereferencia de puntero nulo", $line, $col);
            }
            if (!is_array($val) || !isset($val['__ref__'])) {
                throw new SemanticError(
                    "Dereferencia aplicada a valor que no es puntero",
                    $line, $col
                );
            }
            return [$this->env->get($val['__ref__'], $line, $col)];
        }

        // PrimaryExprRule
        if ($expr instanceof PrimaryExprRuleContext) {
            return $this->evalPrimary($expr->primaryExpr());
        }

        // Fallback: evaluar como primary directo
        // Antes de intentarlo, verificar que el nodo no sea un artefacto de
        // recuperación de errores del parser (sin hijos → no hay nada que evaluar).
        if (method_exists($expr, 'getChildCount') && $expr->getChildCount() === 0) {
            return [null];   // nodo vacío de recuperación: silencioso, el error de parse ya fue reportado
        }
        return $this->evalPrimary($expr);
    }

    // Expresiones primarias

    private function evalPrimary($primary): array
    {
        // Método (fmt.Println, etc.)
        if ($primary instanceof MethodCallExprContext) {
            $obj    = $primary->primaryExpr();
            $method = $primary->ID()->getText();
            $args   = $primary->exprList() ? array_map(fn($e) => $this->evalExpr($e), $primary->exprList()->expr()) : [];
            $line   = $primary->start->getLine();
            $col    = $primary->start->getCharPositionInLine() + 1;
            return $this->callMethod($obj, $method, $args, $line, $col);
        }

        // Llamada de función
        if ($primary instanceof CallExprContext) {
            $callee = $primary->primaryExpr();
            $line   = $primary->start->getLine();
            $col    = $primary->start->getCharPositionInLine() + 1;
            $name   = $this->extractPrimaryName($callee);

            // typeOf: interceptar antes de evaluar args para devolver tipo declarado
            if ($name !== null && ($name === 'typeOf' || $name === 'typeof')) {
                return [$this->callTypeOf($primary, $line, $col)];
            }

            $args = $primary->exprList() ? array_map(fn($e) => $this->evalExpr($e), $primary->exprList()->expr()) : [];
            // Funciones embebidas
            if ($name !== null && $this->isBuiltin($name)) {
                return [$this->callBuiltin($name, $args, $line, $col)];
            }
            if ($name !== null) {
                return $this->callFunction($name, $args, $line, $col);
            }
            throw new SemanticError("Expresión no es una función invocable", $line, $col);
        }

        // Índice de arreglo
        if ($primary instanceof IndexExprContext) {
            $arr  = $this->evalExpr($primary->primaryExpr());
            $idx  = (int) $this->evalExpr($primary->expr());
            $line = $primary->start->getLine();
            $col  = $primary->start->getCharPositionInLine() + 1;
            if (!is_array($arr)) {
                throw new SemanticError("Acceso de índice en valor que no es arreglo", $line, $col);
            }
            if ($idx < 0 || !array_key_exists($idx, $arr)) {
                throw new SemanticError("Índice {$idx} fuera de rango (longitud " . count($arr) . ")", $line, $col);
            }
            return [$arr[$idx]];
        }

        // Operand
        if ($primary instanceof OperandExprContext) {
            return $this->evalOperand($primary->operand());
        }

        throw new SemanticError(
            "Expresión no reconocida (posible construcción incompleta)",
            $primary->start ? $primary->start->getLine() : 0,
            $primary->start ? $primary->start->getCharPositionInLine() + 1 : 0
        );
    }

    // Operandos

    private function evalOperand($operand): array
    {
        if ($operand instanceof IdentOperandContext) {
            $name = $operand->ID()->getText();
            $line = $operand->start->getLine();
            $col  = $operand->start->getCharPositionInLine() + 1;
            return [$this->env->get($name, $line, $col)];
        }
        if ($operand instanceof LiteralOperandContext) {
            return [$this->evalLiteral($operand->literal())];
        }
        if ($operand instanceof ParenExprContext) {
            return [$this->evalExpr($operand->expr())];
        }
        throw new SemanticError("Operando no reconocido: " . get_class($operand), 0, 0);
    }

    // Literales

    private function evalLiteral($lit): mixed
    {
        if ($lit instanceof IntLitContext) {
            $text = $lit->getText();
            // Soporte hex (0x), octal (0o), binario (0b)
            if (str_starts_with($text, '0x') || str_starts_with($text, '0X')) {
                return hexdec($text);
            }
            if (str_starts_with($text, '0o') || str_starts_with($text, '0O')) {
                return octdec(substr($text, 2));
            }
            if (str_starts_with($text, '0b') || str_starts_with($text, '0B')) {
                return bindec(substr($text, 2));
            }
            return (int) $text;
        }
        if ($lit instanceof FloatLitContext) {
            return (float) $lit->getText();
        }
        if ($lit instanceof BoolLitContext) {
            return $lit->getText() === 'true';
        }
        if ($lit instanceof RuneLitContext) {
            // 'a' → ordinal del carácter
            $raw = $lit->getText(); // 'a'
            $raw = stripcslashes(substr($raw, 1, -1)); // quitar comillas simples
            return mb_ord($raw[0] ?? ' ');
        }
        if ($lit instanceof StringLitContext) {
            $raw = $lit->getText();
            // Comillas dobles (interpretadas)
            if ($raw[0] === '"') {
                return stripcslashes(substr($raw, 1, -1));
            }
            // Backtick (raw string literal)
            return substr($raw, 1, -1);
        }
        if ($lit instanceof NilLitContext) {
            return null;
        }
        if ($lit instanceof ArrayLiteralContext) {
            return $this->evalArrayLit($lit->arrayLit());
        }
        return null;
    }

    private function evalArrayLit(ArrayLitContext $ctx): array
    {
        $result = [];
        if ($ctx->arrayElements() !== null) {
            foreach ($ctx->arrayElements()->arrayElement() as $elem) {
                if ($elem instanceof ExplicitArrayElementContext) {
                    $result[] = $this->evalArrayLit($elem->arrayLit());
                } elseif ($elem instanceof ImplicitArrayElementContext) {
                    // { elem, elem, ... } sin tipo explícito — array anidado
                    $nested = [];
                    if ($elem->arrayElements() !== null) {
                        foreach ($elem->arrayElements()->arrayElement() as $e) {
                            if ($e instanceof ExprArrayElementContext) {
                                $nested[] = $this->evalExpr($e->expr());
                            } elseif ($e instanceof ExplicitArrayElementContext) {
                                $nested[] = $this->evalArrayLit($e->arrayLit());
                            }
                        }
                    }
                    $result[] = $nested;
                } elseif ($elem instanceof ExprArrayElementContext) {
                    $result[] = $this->evalExpr($elem->expr());
                }
            }
        }
        return $result;
    }

    // Métodos embebidos (fmt.*)

    private function callMethod($objPrimary, string $method, array $args, int $line, int $col): array
    {
        $objName = $this->extractPrimaryName($objPrimary);

        if ($objName === 'fmt') {
            return $this->callFmt($method, $args, $line, $col);
        }

        throw new SemanticError("Método '{$objName}.{$method}' no reconocido", $line, $col);
    }

    private function callFmt(string $method, array $args, int $line, int $col): array
    {
        switch ($method) {
            case 'Println':
                $parts = array_map([$this, 'valueToString'], $args);
                $this->output .= implode(' ', $parts) . "\n";
                return [null];
            case 'Print':
                $parts = array_map([$this, 'valueToString'], $args);
                $this->output .= implode('', $parts);
                return [null];
            case 'Printf':
                if (count($args) > 0) {
                    $fmt  = (string) array_shift($args);
                    $text = $this->goSprintf($fmt, $args);
                    $this->output .= $text;
                }
                return [null];
            case 'Sprintf':
                if (count($args) > 0) {
                    $fmt = (string) array_shift($args);
                    return [$this->goSprintf($fmt, $args)];
                }
                return [''];
            default:
                throw new SemanticError("Método 'fmt.{$method}' no reconocido", $line, $col);
        }
    }

    // Funciones embebidas

    private function isBuiltin(string $name): bool
    {
        return in_array($name, [
            'len', 'now', 'substr',
            'typeof', 'typeOf',       // spec usa typeOf (con capítulas mixtas)
            'toInt', 'toFloat', 'toString',
        ]);
    }

    private function callBuiltin(string $name, array $args, int $line, int $col): mixed
    {
        switch ($name) {
            case 'len':
                $v = $args[0] ?? null;
                if (is_string($v)) {
                    return mb_strlen($v);
                }
                if (is_array($v)) {
                    return count($v);
                }
                throw new SemanticError("len() requiere string o arreglo", $line, $col);

            case 'now':
                // Devuelve la fecha y hora actual en formato YYYY-MM-DD HH:MM:SS
                return date('Y-m-d H:i:s');

            case 'substr':
                // substr(cadena, inicio, longitud)
                $str    = (string) ($args[0] ?? '');
                $start  = (int)   ($args[1] ?? 0);
                $lenArg = isset($args[2]) ? (int) $args[2] : null;
                $strLen = mb_strlen($str);
                if ($start < 0 || $start > $strLen) {
                    throw new SemanticError(
                        "substr: índice inicial {$start} fuera de rango (longitud {$strLen})",
                        $line, $col);
                }
                if ($lenArg !== null) {
                    if ($lenArg < 0) {
                        throw new SemanticError(
                            "substr: longitud {$lenArg} no puede ser negativa",
                            $line, $col);
                    }
                    if ($start + $lenArg > $strLen) {
                        throw new SemanticError(
                            "substr: rango [{$start}, " . ($start + $lenArg) . ") fuera de rango (longitud {$strLen})",
                            $line, $col);
                    }
                    return mb_substr($str, $start, $lenArg);
                }
                return mb_substr($str, $start);

            case 'typeof':
            case 'typeOf':
                return $this->inferType($args[0] ?? null);

            case 'toInt':
                return (int) ($args[0] ?? 0);

            case 'toFloat':
                return (float) ($args[0] ?? 0.0);

            case 'toString':
                return (string) ($args[0] ?? '');

            default:
                throw new SemanticError("Función embebida '{$name}' no implementada", $line, $col);
        }
    }

    // Helpers de nombres

    private function extractPrimaryName($primary): ?string
    {
        if ($primary instanceof OperandExprContext) {
            $op = $primary->operand();
            if ($op instanceof IdentOperandContext) {
                return $op->ID()->getText();
            }
        }
        return null;
    }

    private function extractIdentName($expr): ?string
    {
        if ($expr instanceof PrimaryExprRuleContext) {
            return $this->extractPrimaryName($expr->primaryExpr());
        }
        return $this->extractPrimaryName($expr);
    }

    // Tipos

    private function resolveTypeName($typeCtx): string
    {
        if ($typeCtx instanceof TypePrimitiveContext) {
            $p = $typeCtx->primitiveType();
            if ($p instanceof Int32TypeContext)   return 'int32';
            if ($p instanceof Float32TypeContext) return 'float32';
            if ($p instanceof BoolTypeContext)    return 'bool';
            if ($p instanceof RuneTypeContext)    return 'rune';
            if ($p instanceof StringTypeContext)  return 'string';
        }
        if ($typeCtx instanceof TypePointerContext) {
            return '*' . $this->resolveTypeName($typeCtx->type_());
        }
        if ($typeCtx instanceof TypeSliceContext) {
            return '[]' . $this->resolveTypeName($typeCtx->type_());
        }
        if ($typeCtx instanceof TypeArrayContext) {
            return '[]' . $this->resolveTypeName($typeCtx->type_());
        }
        return 'unknown';
    }

    private function zeroValue(string $type): mixed
    {
        return match ($type) {
            'int32', 'int'     => 0,
            'float32', 'float64' => 0.0,
            'bool'    => false,
            'rune'    => 0,
            'string'  => '',
            default   => null,
        };
    }

    private function zeroValueFromCtx($typeCtx): mixed
    {
        if ($typeCtx instanceof TypeArrayContext) {
            $size  = $typeCtx->expr() !== null ? (int) $this->evalExpr($typeCtx->expr()) : 0;
            $inner = $typeCtx->type_();
            $zero  = $this->zeroValueFromCtx($inner);
            return array_fill(0, max(0, $size), $zero);
        }
        if ($typeCtx instanceof TypePrimitiveContext) {
            return $this->zeroValue($this->resolveTypeName($typeCtx));
        }
        if ($typeCtx instanceof TypePointerContext) {
            return null;
        }
        return null;
    }

    private function inferType(mixed $value): string
    {
        // nota: PHP no distingue bool de int, chequear bool primero
        if (is_bool($value))   return 'bool';
        if (is_int($value))    return 'int32';
        if (is_float($value))  return 'float32';
        if (is_string($value)) return 'string';
        if (is_null($value))   return 'nil';
        if (is_array($value)) {
            // Referencia de puntero (['__ref__' => 'nombreVar'])
            if (isset($value['__ref__']) && count($value) === 1) {
                $refName = $value['__ref__'];
                if ($this->env->exists($refName)) {
                    try {
                        $entry = $this->env->getEntry($refName);
                        return '*' . $entry['type'];
                    } catch (\Throwable) {}
                }
                return '*unknown';
            }
            $n = count($value);
            if ($n === 0) return '[0]auto';
            $first = reset($value);
            if (is_array($first)) return "[{$n}]array";
            return "[{$n}]" . $this->inferType($first);
        }
        return 'unknown';
    }

    private function callTypeOf($callCtx, int $line, int $col): string
    {
        $exprs   = $callCtx->exprList() ? $callCtx->exprList()->expr() : [];
        $argExpr = $exprs[0] ?? null;
        if ($argExpr === null) return 'nil';

        // 1. Identificador simple → tipo declarado en el entorno
        $varName = $this->extractIdentName($argExpr);
        if ($varName !== null && $this->env->exists($varName)) {
            try { return $this->env->getEntry($varName)['type']; } catch (\Throwable $e) { }
        }

        // 2. Literal directo → tipo desde el nodo AST
        $litType = $this->inferLiteralType($argExpr);
        if ($litType !== null) return $litType;

        // 3. Fallback: inferir del valor evaluado
        return $this->inferType($this->evalExpr($argExpr));
    }

    private function inferLiteralType($expr): ?string
    {
        if ($expr === null) return null;
        if ($expr instanceof PrimaryExprRuleContext) {
            return $this->inferLiteralType($expr->primaryExpr());
        }
        if ($expr instanceof OperandExprContext) {
            $op = $expr->operand();
            if ($op instanceof LiteralOperandContext) {
                $lit = $op->literal();
                if ($lit instanceof IntLitContext)      return 'int';
                if ($lit instanceof FloatLitContext)    return 'float64';
                if ($lit instanceof RuneLitContext)     return 'int32';
                if ($lit instanceof StringLitContext)   return 'string';
                if ($lit instanceof BoolLitContext)     return 'bool';
                if ($lit instanceof NilLitContext)      return 'nil';
                if ($lit instanceof ArrayLiteralContext) {
                    $aLit = $lit->arrayLit();
                    $n    = $aLit->arrayElements() !== null
                            ? count($aLit->arrayElements()->arrayElement()) : 0;
                    return $this->arrayTypeNodeStr($aLit->arrayType(), $n);
                }
            }
        }
        return null;
    }

    private function arrayTypeNodeStr($arrayTypeCtx, int $inferSize = 0): string
    {
        if ($arrayTypeCtx === null) return '[]auto';
        if ($arrayTypeCtx instanceof BaseDimArrayTypeContext) {
            $size = (int) $this->evalExpr($arrayTypeCtx->expr());
            return "[{$size}]" . $arrayTypeCtx->primitiveType()->getText();
        }
        if ($arrayTypeCtx instanceof MultiDimArrayTypeContext) {
            $size = (int) $this->evalExpr($arrayTypeCtx->expr());
            return "[{$size}]" . $this->arrayTypeNodeStr($arrayTypeCtx->arrayType(), 0);
        }
        if ($arrayTypeCtx instanceof SliceBaseTypeContext) {
            return "[{$inferSize}]" . $arrayTypeCtx->primitiveType()->getText();
        }
        if ($arrayTypeCtx instanceof SliceMultiDimTypeContext) {
            return "[{$inferSize}]" . $this->arrayTypeNodeStr($arrayTypeCtx->arrayType(), 0);
        }
        return '[]auto';
    }

    // Utilidades de salida

    private function valueToString(mixed $value): string
    {
        if (is_bool($value))  return $value ? 'true' : 'false';
        if (is_null($value))  return '<nil>';
        if (is_array($value)) return $this->arrayToString($value);
        // Para float: si el valor es entero, mostrar sin decimales (ej. 30 no 30.0)
        if (is_float($value)) {
            if ($value == floor($value) && !is_infinite($value)) {
                return number_format($value, 0, '.', '');
            }
            // Eliminar ceros finales innecesarios
            return rtrim(rtrim(number_format($value, 10, '.', ''), '0'), '.');
        }
        return (string) $value;
    }

    private function arrayToString(array $arr): string
    {
        $parts = array_map([$this, 'valueToString'], $arr);
        return '[' . implode(' ', $parts) . ']';
    }

    private function goSprintf(string $fmt, array $args): string
    {
        $idx = 0;
        return preg_replace_callback('/%([+\-]?\d*\.?\d*)([dcfsvtb])/', function ($m) use (&$args, &$idx) {
            $arg = $args[$idx++] ?? '';
            return match ($m[2]) {
                'd'  => (string)(int)$arg,
                'f'  => number_format((float)$arg, 6, '.', ''),
                'e'  => sprintf('%e', (float)$arg),
                'b'  => decbin((int)$arg),
                'c'  => mb_chr((int)$arg) ?: '',
                's'  => (string)$arg,
                'v'  => $this->valueToString($arg),
                't'  => $arg ? 'true' : 'false',
                default => $this->valueToString($arg),
            };
        }, $fmt);
    }

    // Error helper

    private function addError(string $tipo, string $desc, int $line, int $col): void
    {
        $this->errors[] = [
            'tipo'        => $tipo,
            'descripcion' => $desc,
            'linea'       => $line,
            'columna'     => $col,
        ];
    }
}
