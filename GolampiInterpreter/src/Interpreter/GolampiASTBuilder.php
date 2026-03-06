<?php

/**
 * GolampiASTBuilder
 *
 * Recorre el árbol de análisis concreto (CST) producido por ANTLR4
 * y construye un Árbol de Sintaxis Abstracta (AST) simplificado
 * como un array anidado serializable a JSON.
 *
 * Cada nodo tiene la forma:
 *   [ "type" => "...", "label" => "...", "children" => [...] ]
 *
 * "label" es opcional: contiene el token o el operador cuando tiene sentido.
 */

use Context\ProgramContext;
use Context\FuncDeclContext;
use Context\BlockContext;
use Context\VarDeclContext;
use Context\ConstDeclContext;
use Context\ShortVarDeclContext;
use Context\AssignStmtContext;
use Context\AugAssignStmtContext;
use Context\IncDecStmtContext;
use Context\IfStmtContext;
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
use Context\MultiDimArrayTypeContext;
use Context\BaseDimArrayTypeContext;

class GolampiASTBuilder
{
    // ──────────────────────────────────────────────────────────────────────
    // Public entry point
    // ──────────────────────────────────────────────────────────────────────

    public function build(ProgramContext $ctx): array
    {
        return $this->buildProgram($ctx);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Program
    // ──────────────────────────────────────────────────────────────────────

    private function buildProgram(ProgramContext $ctx): array
    {
        $children = [];
        foreach ($ctx->topDecl() as $td) {
            $inner = $td->getChild(0);
            if ($inner instanceof FuncDeclContext) {
                $children[] = $this->buildFuncDecl($inner);
            } elseif ($inner instanceof VarDeclContext) {
                $children[] = $this->buildVarDecl($inner);
            } elseif ($inner instanceof ConstDeclContext) {
                $children[] = $this->buildConstDecl($inner);
            }
        }
        return $this->node('Program', null, $children);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Declarations
    // ──────────────────────────────────────────────────────────────────────

    private function buildFuncDecl(FuncDeclContext $ctx): array
    {
        $name    = $ctx->ID()->getText();
        $children = [];

        // Parameters
        $paramList = $ctx->paramList();
        if ($paramList !== null) {
            $params = [];
            foreach ($paramList->param() as $p) {
                $params[] = $this->node('Param', $p->ID()->getText() . ' ' . $this->typeText($p->type_()));
            }
            $children[] = $this->node('ParamList', null, $params);
        } else {
            $children[] = $this->node('ParamList', '(vacío)');
        }

        // Return type
        $retType = $ctx->returnType();
        if ($retType !== null) {
            $children[] = $this->node('ReturnType', $retType->getText());
        }

        // Body
        $children[] = $this->buildBlock($ctx->block());

        return $this->node('FuncDecl', $name, $children);
    }

    private function buildVarDecl(VarDeclContext $ctx): array
    {
        $ids  = array_map(fn($id) => $id->getText(), $ctx->idList()->ID());
        $type = $this->typeText($ctx->type_());
        $children = [];
        if ($ctx->exprList() !== null) {
            foreach ($ctx->exprList()->expr() as $e) {
                $children[] = $this->buildExpr($e);
            }
        }
        return $this->node('VarDecl', implode(', ', $ids) . ' ' . $type, $children);
    }

    private function buildConstDecl(ConstDeclContext $ctx): array
    {
        $name = $ctx->ID()->getText();
        $type = $this->typeText($ctx->type_());
        return $this->node('ConstDecl', $name . ' ' . $type, [$this->buildExpr($ctx->expr())]);
    }

    private function buildShortVarDecl(ShortVarDeclContext $ctx): array
    {
        $ids = array_map(fn($id) => $id->getText(), $ctx->idList()->ID());
        $children = array_map(fn($e) => $this->buildExpr($e), $ctx->exprList()->expr());
        return $this->node('ShortVarDecl', implode(', ', $ids), $children);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Block
    // ──────────────────────────────────────────────────────────────────────

    private function buildBlock(BlockContext $ctx): array
    {
        $children = array_map(fn($s) => $this->buildStmt($s), $ctx->stmt());
        return $this->node('Block', null, $children);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Statements
    // ──────────────────────────────────────────────────────────────────────

    private function buildStmt($stmt): array
    {
        if ($stmt instanceof StmtVarDeclContext) {
            return $this->buildVarDecl($stmt->varDecl());
        }
        if ($stmt instanceof StmtConstDeclContext) {
            return $this->buildConstDecl($stmt->constDecl());
        }
        if ($stmt instanceof StmtShortVarDeclContext) {
            return $this->buildShortVarDecl($stmt->shortVarDecl());
        }
        if ($stmt instanceof StmtAssignContext) {
            return $this->buildAssign($stmt->assignStmt());
        }
        if ($stmt instanceof StmtAugAssignContext) {
            return $this->buildAugAssign($stmt->augAssignStmt());
        }
        if ($stmt instanceof StmtIncDecContext) {
            $id = $stmt->incDecStmt();
            $op = $id->op->getText();
            return $this->node('IncDec', $op, [$this->buildLvalue($id->lvalue())]);
        }
        if ($stmt instanceof StmtIfContext) {
            return $this->buildIf($stmt->ifStmt());
        }
        if ($stmt instanceof StmtForContext) {
            return $this->buildFor($stmt->forStmt());
        }
        if ($stmt instanceof StmtSwitchContext) {
            return $this->buildSwitch($stmt->switchStmt());
        }
        if ($stmt instanceof StmtReturnContext) {
            return $this->buildReturn($stmt->returnStmt());
        }
        if ($stmt instanceof StmtBreakContext) {
            return $this->node('Break');
        }
        if ($stmt instanceof StmtContinueContext) {
            return $this->node('Continue');
        }
        if ($stmt instanceof StmtExprContext) {
            return $this->node('ExprStmt', null, [$this->buildExpr($stmt->exprStmt()->expr())]);
        }
        if ($stmt instanceof StmtBlockContext) {
            return $this->buildBlock($stmt->block());
        }
        return $this->node('Stmt', get_class($stmt));
    }

    private function buildAssign(AssignStmtContext $ctx): array
    {
        $lvals = array_map(fn($l) => $this->buildLvalue($l), $ctx->lvalueList()->lvalue());
        $exprs = array_map(fn($e) => $this->buildExpr($e), $ctx->exprList()->expr());
        $left  = count($lvals) === 1 ? $lvals[0] : $this->node('LvalueList', null, $lvals);
        $right = count($exprs) === 1 ? $exprs[0]  : $this->node('ExprList',   null, $exprs);
        return $this->node('Assign', '=', [$left, $right]);
    }

    private function buildAugAssign(AugAssignStmtContext $ctx): array
    {
        $op = $ctx->op->getText();
        return $this->node('AugAssign', $op, [
            $this->buildLvalue($ctx->lvalue()),
            $this->buildExpr($ctx->expr()),
        ]);
    }

    private function buildReturn($ctx): array
    {
        if ($ctx instanceof ReturnVoidContext) {
            return $this->node('Return');
        }
        // ReturnWithValueContext
        $exprs = array_map(fn($e) => $this->buildExpr($e), $ctx->exprList()->expr());
        return $this->node('Return', null, $exprs);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Control flow
    // ──────────────────────────────────────────────────────────────────────

    private function buildIf(IfStmtContext $ctx): array
    {
        $children = [$this->buildExpr($ctx->expr()), $this->buildBlock($ctx->block(0))];
        if ($ctx->ifStmt() !== null) {
            $children[] = $this->buildIf($ctx->ifStmt());
        } elseif ($ctx->block(1) !== null) {
            $children[] = $this->node('Else', null, [$this->buildBlock($ctx->block(1))]);
        }
        return $this->node('If', null, $children);
    }

    private function buildFor($ctx): array
    {
        if ($ctx instanceof ForInfiniteContext) {
            return $this->node('ForInfinite', null, [$this->buildBlock($ctx->block(0) ?? $ctx->block())]);
        }
        if ($ctx instanceof ForWhileContext) {
            return $this->node('ForWhile', null, [
                $this->buildExpr($ctx->expr()),
                $this->buildBlock($ctx->block(0) ?? $ctx->block()),
            ]);
        }
        if ($ctx instanceof ForClassicContext) {
            return $this->buildForClassic($ctx->forClause(), $ctx->block(0) ?? $ctx->block());
        }
        return $this->node('For');
    }

    private function buildForClassic(ForClauseContext $clause, BlockContext $body): array
    {
        $children = [];

        // Init
        $init = $clause->forInit();
        if ($init instanceof ForInitShortContext) {
            $ids  = array_map(fn($id) => $id->getText(), $init->shortVarDecl()->idList()->ID());
            $vals = array_map(fn($e) => $this->buildExpr($e), $init->shortVarDecl()->exprList()->expr());
            $children[] = $this->node('ForInit', implode(', ', $ids), $vals);
        } elseif ($init instanceof ForInitAssignContext) {
            $children[] = $this->node('ForInit', '=', [$this->buildAssign($init->assignStmt())]);
        } else {
            $children[] = $this->node('ForInit', '—');
        }

        // Condition
        $condExpr = $clause->expr();
        $children[] = $condExpr !== null
            ? $this->node('ForCond', null, [$this->buildExpr($condExpr)])
            : $this->node('ForCond', 'true');

        // Post
        $post = $clause->forPost();
        if ($post instanceof ForPostIncDecContext) {
            $incDec = $post->incDecStmt();
            $op = $incDec->op->getText();
            $children[] = $this->node('ForPost', $op, [$this->buildLvalue($incDec->lvalue())]);
        } elseif ($post instanceof ForPostAugAssignContext) {
            $children[] = $this->node('ForPost', $post->augAssignStmt()->op->getText(), [
                $this->buildAugAssign($post->augAssignStmt()),
            ]);
        } elseif ($post instanceof ForPostAssignContext) {
            $children[] = $this->node('ForPost', '=', [$this->buildAssign($post->assignStmt())]);
        } else {
            $children[] = $this->node('ForPost', '—');
        }

        $children[] = $this->buildBlock($body);
        return $this->node('ForClassic', null, $children);
    }

    private function buildSwitch(SwitchStmtContext $ctx): array
    {
        $children = [];
        if ($ctx->expr() !== null) {
            $children[] = $this->node('SwitchExpr', null, [$this->buildExpr($ctx->expr())]);
        }
        foreach ($ctx->caseClause() as $cc) {
            if ($cc instanceof SwitchCaseContext) {
                $vals = array_map(fn($e) => $this->buildExpr($e), $cc->exprList()->expr());
                $stmts = array_map(fn($s) => $this->buildStmt($s), $cc->stmt());
                $children[] = $this->node('Case', null, array_merge(
                    [count($vals) === 1 ? $vals[0] : $this->node('CaseValues', null, $vals)],
                    $stmts
                ));
            } elseif ($cc instanceof SwitchDefaultContext) {
                $stmts = array_map(fn($s) => $this->buildStmt($s), $cc->stmt());
                $children[] = $this->node('Default', null, $stmts);
            }
        }
        return $this->node('Switch', null, $children);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Expressions
    // ──────────────────────────────────────────────────────────────────────

    private function buildExpr($expr): array
    {
        if ($expr instanceof OrExprContext) {
            return $this->node('BinaryExpr', '||', [
                $this->buildExpr($expr->expr(0)),
                $this->buildExpr($expr->expr(1)),
            ]);
        }
        if ($expr instanceof AndExprContext) {
            return $this->node('BinaryExpr', '&&', [
                $this->buildExpr($expr->expr(0)),
                $this->buildExpr($expr->expr(1)),
            ]);
        }
        if ($expr instanceof RelationalExprContext) {
            return $this->node('BinaryExpr', $expr->op->getText(), [
                $this->buildExpr($expr->expr(0)),
                $this->buildExpr($expr->expr(1)),
            ]);
        }
        if ($expr instanceof AdditiveExprContext) {
            return $this->node('BinaryExpr', $expr->op->getText(), [
                $this->buildExpr($expr->expr(0)),
                $this->buildExpr($expr->expr(1)),
            ]);
        }
        if ($expr instanceof MultiplicativeExprContext) {
            return $this->node('BinaryExpr', $expr->op->getText(), [
                $this->buildExpr($expr->expr(0)),
                $this->buildExpr($expr->expr(1)),
            ]);
        }
        if ($expr instanceof UnaryMinusContext) {
            return $this->node('UnaryExpr', '-', [$this->buildExpr($expr->expr())]);
        }
        if ($expr instanceof UnaryNotContext) {
            return $this->node('UnaryExpr', '!', [$this->buildExpr($expr->expr())]);
        }
        if ($expr instanceof AddressOfContext) {
            return $this->node('UnaryExpr', '&', [$this->buildExpr($expr->expr())]);
        }
        if ($expr instanceof DerefContext) {
            return $this->node('UnaryExpr', '*', [$this->buildExpr($expr->expr())]);
        }
        if ($expr instanceof PrimaryExprRuleContext) {
            return $this->buildPrimaryExpr($expr->primaryExpr());
        }
        return $this->node('Expr', get_class($expr));
    }

    private function buildPrimaryExpr($pe): array
    {
        if ($pe instanceof MethodCallExprContext) {
            $receiver = $pe->primaryExpr()->getText();
            $method   = $pe->ID()->getText();
            $args     = $pe->exprList() !== null
                ? array_map(fn($e) => $this->buildExpr($e), $pe->exprList()->expr())
                : [];
            return $this->node('MethodCall', $receiver . '.' . $method, $args);
        }
        if ($pe instanceof CallExprContext) {
            $callee = $pe->primaryExpr()->getText();
            $args   = $pe->exprList() !== null
                ? array_map(fn($e) => $this->buildExpr($e), $pe->exprList()->expr())
                : [];
            return $this->node('Call', $callee, $args);
        }
        if ($pe instanceof IndexExprContext) {
            return $this->node('Index', null, [
                $this->buildPrimaryExpr($pe->primaryExpr()),
                $this->buildExpr($pe->expr()),
            ]);
        }
        if ($pe instanceof OperandExprContext) {
            return $this->buildOperand($pe->operand());
        }
        return $this->node('PrimaryExpr', get_class($pe));
    }

    private function buildOperand($op): array
    {
        if ($op instanceof IdentOperandContext) {
            return $this->node('Ident', $op->ID()->getText());
        }
        if ($op instanceof LiteralOperandContext) {
            return $this->buildLiteral($op->literal());
        }
        if ($op instanceof ParenExprContext) {
            return $this->node('Paren', null, [$this->buildExpr($op->expr())]);
        }
        return $this->node('Operand', get_class($op));
    }

    private function buildLiteral($lit): array
    {
        if ($lit instanceof IntLitContext)    return $this->node('IntLit',    $lit->INT_LIT()->getText());
        if ($lit instanceof FloatLitContext)  return $this->node('FloatLit',  $lit->FLOAT_LIT()->getText());
        if ($lit instanceof BoolLitContext)   return $this->node('BoolLit',   $lit->BOOL_LIT()->getText());
        if ($lit instanceof RuneLitContext)   return $this->node('RuneLit',   $lit->RUNE_LIT()->getText());
        if ($lit instanceof StringLitContext) return $this->node('StringLit', $lit->STRING_LIT()->getText());
        if ($lit instanceof NilLitContext)    return $this->node('NilLit',    'nil');
        if ($lit instanceof ArrayLiteralContext) return $this->buildArrayLit($lit->arrayLit());
        return $this->node('Literal', get_class($lit));
    }

    private function buildArrayLit(ArrayLitContext $ctx): array
    {
        $typeText = $this->arrayTypeText($ctx->arrayType());
        $elems    = [];
        foreach (($ctx->arrayElements() !== null ? $ctx->arrayElements()->arrayElement() : []) as $ae) {
            if ($ae instanceof ExplicitArrayElementContext) {
                $inner = $ae->arrayElements();
                if ($inner !== null) {
                    $sub = [];
                    foreach ($inner->arrayElement() as $sub_ae) {
                        if ($sub_ae instanceof ExprArrayElementContext) {
                            $sub[] = $this->buildExpr($sub_ae->expr());
                        }
                    }
                    $elems[] = $this->node('NestedArray', null, $sub);
                }
            } elseif ($ae instanceof ExprArrayElementContext) {
                $elems[] = $this->buildExpr($ae->expr());
            }
        }
        return $this->node('ArrayLit', $typeText, $elems);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Lvalues
    // ──────────────────────────────────────────────────────────────────────

    private function buildLvalue($lv): array
    {
        if ($lv instanceof SimpleLvalueContext) {
            return $this->node('Ident', $lv->ID()->getText());
        }
        if ($lv instanceof IndexLvalueContext) {
            return $this->node('Index', null, [
                $this->buildLvalue($lv->lvalue()),
                $this->buildExpr($lv->expr()),
            ]);
        }
        if ($lv instanceof DerefLvalueContext) {
            return $this->node('Deref', '*', [$this->buildLvalue($lv->lvalue())]);
        }
        return $this->node('Lvalue', get_class($lv));
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────────────

    private function typeText($typeCtx): string
    {
        if ($typeCtx === null) return '';
        if ($typeCtx instanceof TypeArrayContext) {
            $size = $typeCtx->expr()->getText();
            return '[' . $size . ']' . $this->typeText($typeCtx->type_());
        }
        if ($typeCtx instanceof TypePointerContext) {
            return '*' . $this->typeText($typeCtx->type_());
        }
        // TypePrimitiveContext or fallback
        return $typeCtx->getText();
    }

    /** Convierte un contexto arrayType (MultiDim / BaseDim) a texto legible. */
    private function arrayTypeText($arrayTypeCtx): string
    {
        if ($arrayTypeCtx === null) return '';
        if ($arrayTypeCtx instanceof MultiDimArrayTypeContext) {
            $size = $arrayTypeCtx->expr()->getText();
            return '[' . $size . ']' . $this->arrayTypeText($arrayTypeCtx->arrayType());
        }
        if ($arrayTypeCtx instanceof BaseDimArrayTypeContext) {
            $size = $arrayTypeCtx->expr()->getText();
            return '[' . $size . ']' . $arrayTypeCtx->primitiveType()->getText();
        }
        return $arrayTypeCtx->getText();
    }

    /**
     * Helper to build a node array.
     * Children with 0 elements are omitted to keep the JSON compact.
     */
    private function node(string $type, ?string $label = null, array $children = []): array
    {
        $n = ['type' => $type];
        if ($label !== null && $label !== '') $n['label'] = $label;
        // Filter null children
        $children = array_values(array_filter($children));
        if (!empty($children)) $n['children'] = $children;
        return $n;
    }
}
