<?php

/*
 * Generated from Golampi.g4 by ANTLR 4.13.1
 */

namespace Context;
use Antlr\Antlr4\Runtime\Tree\ParseTreeListener;

/**
 * This interface defines a complete listener for a parse tree produced by
 * {@see GolampiParser}.
 */
interface GolampiListener extends ParseTreeListener {
	/**
	 * Enter a parse tree produced by {@see GolampiParser::program()}.
	 * @param $context The parse tree.
	 */
	public function enterProgram(Context\ProgramContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::program()}.
	 * @param $context The parse tree.
	 */
	public function exitProgram(Context\ProgramContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::topDecl()}.
	 * @param $context The parse tree.
	 */
	public function enterTopDecl(Context\TopDeclContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::topDecl()}.
	 * @param $context The parse tree.
	 */
	public function exitTopDecl(Context\TopDeclContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::funcDecl()}.
	 * @param $context The parse tree.
	 */
	public function enterFuncDecl(Context\FuncDeclContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::funcDecl()}.
	 * @param $context The parse tree.
	 */
	public function exitFuncDecl(Context\FuncDeclContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::returnType()}.
	 * @param $context The parse tree.
	 */
	public function enterReturnType(Context\ReturnTypeContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::returnType()}.
	 * @param $context The parse tree.
	 */
	public function exitReturnType(Context\ReturnTypeContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::typeList()}.
	 * @param $context The parse tree.
	 */
	public function enterTypeList(Context\TypeListContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::typeList()}.
	 * @param $context The parse tree.
	 */
	public function exitTypeList(Context\TypeListContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::paramList()}.
	 * @param $context The parse tree.
	 */
	public function enterParamList(Context\ParamListContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::paramList()}.
	 * @param $context The parse tree.
	 */
	public function exitParamList(Context\ParamListContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::param()}.
	 * @param $context The parse tree.
	 */
	public function enterParam(Context\ParamContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::param()}.
	 * @param $context The parse tree.
	 */
	public function exitParam(Context\ParamContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::block()}.
	 * @param $context The parse tree.
	 */
	public function enterBlock(Context\BlockContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::block()}.
	 * @param $context The parse tree.
	 */
	public function exitBlock(Context\BlockContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtVarDecl`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtVarDecl(Context\StmtVarDeclContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtVarDecl` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtVarDecl(Context\StmtVarDeclContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtConstDecl`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtConstDecl(Context\StmtConstDeclContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtConstDecl` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtConstDecl(Context\StmtConstDeclContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtShortVarDecl`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtShortVarDecl(Context\StmtShortVarDeclContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtShortVarDecl` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtShortVarDecl(Context\StmtShortVarDeclContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtAssign`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtAssign(Context\StmtAssignContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtAssign` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtAssign(Context\StmtAssignContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtAugAssign`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtAugAssign(Context\StmtAugAssignContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtAugAssign` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtAugAssign(Context\StmtAugAssignContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtIncDec`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtIncDec(Context\StmtIncDecContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtIncDec` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtIncDec(Context\StmtIncDecContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtIf`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtIf(Context\StmtIfContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtIf` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtIf(Context\StmtIfContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtFor`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtFor(Context\StmtForContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtFor` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtFor(Context\StmtForContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtSwitch`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtSwitch(Context\StmtSwitchContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtSwitch` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtSwitch(Context\StmtSwitchContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtReturn`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtReturn(Context\StmtReturnContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtReturn` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtReturn(Context\StmtReturnContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtBreak`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtBreak(Context\StmtBreakContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtBreak` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtBreak(Context\StmtBreakContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtContinue`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtContinue(Context\StmtContinueContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtContinue` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtContinue(Context\StmtContinueContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtExpr`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtExpr(Context\StmtExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtExpr` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtExpr(Context\StmtExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `StmtBlock`
	 * labeled alternative in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function enterStmtBlock(Context\StmtBlockContext $context): void;
	/**
	 * Exit a parse tree produced by the `StmtBlock` labeled alternative
	 * in {@see GolampiParser::stmt()}.
	 * @param $context The parse tree.
	 */
	public function exitStmtBlock(Context\StmtBlockContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::varDecl()}.
	 * @param $context The parse tree.
	 */
	public function enterVarDecl(Context\VarDeclContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::varDecl()}.
	 * @param $context The parse tree.
	 */
	public function exitVarDecl(Context\VarDeclContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::constDecl()}.
	 * @param $context The parse tree.
	 */
	public function enterConstDecl(Context\ConstDeclContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::constDecl()}.
	 * @param $context The parse tree.
	 */
	public function exitConstDecl(Context\ConstDeclContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::idList()}.
	 * @param $context The parse tree.
	 */
	public function enterIdList(Context\IdListContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::idList()}.
	 * @param $context The parse tree.
	 */
	public function exitIdList(Context\IdListContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::shortVarDecl()}.
	 * @param $context The parse tree.
	 */
	public function enterShortVarDecl(Context\ShortVarDeclContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::shortVarDecl()}.
	 * @param $context The parse tree.
	 */
	public function exitShortVarDecl(Context\ShortVarDeclContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::assignStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterAssignStmt(Context\AssignStmtContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::assignStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitAssignStmt(Context\AssignStmtContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::lvalueList()}.
	 * @param $context The parse tree.
	 */
	public function enterLvalueList(Context\LvalueListContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::lvalueList()}.
	 * @param $context The parse tree.
	 */
	public function exitLvalueList(Context\LvalueListContext $context): void;
	/**
	 * Enter a parse tree produced by the `DerefLvalue`
	 * labeled alternative in {@see GolampiParser::lvalue()}.
	 * @param $context The parse tree.
	 */
	public function enterDerefLvalue(Context\DerefLvalueContext $context): void;
	/**
	 * Exit a parse tree produced by the `DerefLvalue` labeled alternative
	 * in {@see GolampiParser::lvalue()}.
	 * @param $context The parse tree.
	 */
	public function exitDerefLvalue(Context\DerefLvalueContext $context): void;
	/**
	 * Enter a parse tree produced by the `IndexLvalue`
	 * labeled alternative in {@see GolampiParser::lvalue()}.
	 * @param $context The parse tree.
	 */
	public function enterIndexLvalue(Context\IndexLvalueContext $context): void;
	/**
	 * Exit a parse tree produced by the `IndexLvalue` labeled alternative
	 * in {@see GolampiParser::lvalue()}.
	 * @param $context The parse tree.
	 */
	public function exitIndexLvalue(Context\IndexLvalueContext $context): void;
	/**
	 * Enter a parse tree produced by the `SimpleLvalue`
	 * labeled alternative in {@see GolampiParser::lvalue()}.
	 * @param $context The parse tree.
	 */
	public function enterSimpleLvalue(Context\SimpleLvalueContext $context): void;
	/**
	 * Exit a parse tree produced by the `SimpleLvalue` labeled alternative
	 * in {@see GolampiParser::lvalue()}.
	 * @param $context The parse tree.
	 */
	public function exitSimpleLvalue(Context\SimpleLvalueContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::augAssignStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterAugAssignStmt(Context\AugAssignStmtContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::augAssignStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitAugAssignStmt(Context\AugAssignStmtContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::incDecStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterIncDecStmt(Context\IncDecStmtContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::incDecStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitIncDecStmt(Context\IncDecStmtContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::ifStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterIfStmt(Context\IfStmtContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::ifStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitIfStmt(Context\IfStmtContext $context): void;
	/**
	 * Enter a parse tree produced by the `IfInitVar`
	 * labeled alternative in {@see GolampiParser::ifInit()}.
	 * @param $context The parse tree.
	 */
	public function enterIfInitVar(Context\IfInitVarContext $context): void;
	/**
	 * Exit a parse tree produced by the `IfInitVar` labeled alternative
	 * in {@see GolampiParser::ifInit()}.
	 * @param $context The parse tree.
	 */
	public function exitIfInitVar(Context\IfInitVarContext $context): void;
	/**
	 * Enter a parse tree produced by the `IfInitShort`
	 * labeled alternative in {@see GolampiParser::ifInit()}.
	 * @param $context The parse tree.
	 */
	public function enterIfInitShort(Context\IfInitShortContext $context): void;
	/**
	 * Exit a parse tree produced by the `IfInitShort` labeled alternative
	 * in {@see GolampiParser::ifInit()}.
	 * @param $context The parse tree.
	 */
	public function exitIfInitShort(Context\IfInitShortContext $context): void;
	/**
	 * Enter a parse tree produced by the `IfInitAssign`
	 * labeled alternative in {@see GolampiParser::ifInit()}.
	 * @param $context The parse tree.
	 */
	public function enterIfInitAssign(Context\IfInitAssignContext $context): void;
	/**
	 * Exit a parse tree produced by the `IfInitAssign` labeled alternative
	 * in {@see GolampiParser::ifInit()}.
	 * @param $context The parse tree.
	 */
	public function exitIfInitAssign(Context\IfInitAssignContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForInfinite`
	 * labeled alternative in {@see GolampiParser::forStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterForInfinite(Context\ForInfiniteContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForInfinite` labeled alternative
	 * in {@see GolampiParser::forStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitForInfinite(Context\ForInfiniteContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForClassic`
	 * labeled alternative in {@see GolampiParser::forStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterForClassic(Context\ForClassicContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForClassic` labeled alternative
	 * in {@see GolampiParser::forStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitForClassic(Context\ForClassicContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForWhile`
	 * labeled alternative in {@see GolampiParser::forStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterForWhile(Context\ForWhileContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForWhile` labeled alternative
	 * in {@see GolampiParser::forStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitForWhile(Context\ForWhileContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::forClause()}.
	 * @param $context The parse tree.
	 */
	public function enterForClause(Context\ForClauseContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::forClause()}.
	 * @param $context The parse tree.
	 */
	public function exitForClause(Context\ForClauseContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForInitShort`
	 * labeled alternative in {@see GolampiParser::forInit()}.
	 * @param $context The parse tree.
	 */
	public function enterForInitShort(Context\ForInitShortContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForInitShort` labeled alternative
	 * in {@see GolampiParser::forInit()}.
	 * @param $context The parse tree.
	 */
	public function exitForInitShort(Context\ForInitShortContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForInitAssign`
	 * labeled alternative in {@see GolampiParser::forInit()}.
	 * @param $context The parse tree.
	 */
	public function enterForInitAssign(Context\ForInitAssignContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForInitAssign` labeled alternative
	 * in {@see GolampiParser::forInit()}.
	 * @param $context The parse tree.
	 */
	public function exitForInitAssign(Context\ForInitAssignContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForInitEmpty`
	 * labeled alternative in {@see GolampiParser::forInit()}.
	 * @param $context The parse tree.
	 */
	public function enterForInitEmpty(Context\ForInitEmptyContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForInitEmpty` labeled alternative
	 * in {@see GolampiParser::forInit()}.
	 * @param $context The parse tree.
	 */
	public function exitForInitEmpty(Context\ForInitEmptyContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForPostIncDec`
	 * labeled alternative in {@see GolampiParser::forPost()}.
	 * @param $context The parse tree.
	 */
	public function enterForPostIncDec(Context\ForPostIncDecContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForPostIncDec` labeled alternative
	 * in {@see GolampiParser::forPost()}.
	 * @param $context The parse tree.
	 */
	public function exitForPostIncDec(Context\ForPostIncDecContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForPostAugAssign`
	 * labeled alternative in {@see GolampiParser::forPost()}.
	 * @param $context The parse tree.
	 */
	public function enterForPostAugAssign(Context\ForPostAugAssignContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForPostAugAssign` labeled alternative
	 * in {@see GolampiParser::forPost()}.
	 * @param $context The parse tree.
	 */
	public function exitForPostAugAssign(Context\ForPostAugAssignContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForPostAssign`
	 * labeled alternative in {@see GolampiParser::forPost()}.
	 * @param $context The parse tree.
	 */
	public function enterForPostAssign(Context\ForPostAssignContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForPostAssign` labeled alternative
	 * in {@see GolampiParser::forPost()}.
	 * @param $context The parse tree.
	 */
	public function exitForPostAssign(Context\ForPostAssignContext $context): void;
	/**
	 * Enter a parse tree produced by the `ForPostEmpty`
	 * labeled alternative in {@see GolampiParser::forPost()}.
	 * @param $context The parse tree.
	 */
	public function enterForPostEmpty(Context\ForPostEmptyContext $context): void;
	/**
	 * Exit a parse tree produced by the `ForPostEmpty` labeled alternative
	 * in {@see GolampiParser::forPost()}.
	 * @param $context The parse tree.
	 */
	public function exitForPostEmpty(Context\ForPostEmptyContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::switchStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterSwitchStmt(Context\SwitchStmtContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::switchStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitSwitchStmt(Context\SwitchStmtContext $context): void;
	/**
	 * Enter a parse tree produced by the `SwitchCase`
	 * labeled alternative in {@see GolampiParser::caseClause()}.
	 * @param $context The parse tree.
	 */
	public function enterSwitchCase(Context\SwitchCaseContext $context): void;
	/**
	 * Exit a parse tree produced by the `SwitchCase` labeled alternative
	 * in {@see GolampiParser::caseClause()}.
	 * @param $context The parse tree.
	 */
	public function exitSwitchCase(Context\SwitchCaseContext $context): void;
	/**
	 * Enter a parse tree produced by the `SwitchDefault`
	 * labeled alternative in {@see GolampiParser::caseClause()}.
	 * @param $context The parse tree.
	 */
	public function enterSwitchDefault(Context\SwitchDefaultContext $context): void;
	/**
	 * Exit a parse tree produced by the `SwitchDefault` labeled alternative
	 * in {@see GolampiParser::caseClause()}.
	 * @param $context The parse tree.
	 */
	public function exitSwitchDefault(Context\SwitchDefaultContext $context): void;
	/**
	 * Enter a parse tree produced by the `ReturnWithValue`
	 * labeled alternative in {@see GolampiParser::returnStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterReturnWithValue(Context\ReturnWithValueContext $context): void;
	/**
	 * Exit a parse tree produced by the `ReturnWithValue` labeled alternative
	 * in {@see GolampiParser::returnStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitReturnWithValue(Context\ReturnWithValueContext $context): void;
	/**
	 * Enter a parse tree produced by the `ReturnVoid`
	 * labeled alternative in {@see GolampiParser::returnStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterReturnVoid(Context\ReturnVoidContext $context): void;
	/**
	 * Exit a parse tree produced by the `ReturnVoid` labeled alternative
	 * in {@see GolampiParser::returnStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitReturnVoid(Context\ReturnVoidContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::exprStmt()}.
	 * @param $context The parse tree.
	 */
	public function enterExprStmt(Context\ExprStmtContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::exprStmt()}.
	 * @param $context The parse tree.
	 */
	public function exitExprStmt(Context\ExprStmtContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::exprList()}.
	 * @param $context The parse tree.
	 */
	public function enterExprList(Context\ExprListContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::exprList()}.
	 * @param $context The parse tree.
	 */
	public function exitExprList(Context\ExprListContext $context): void;
	/**
	 * Enter a parse tree produced by the `PrimaryExprRule`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterPrimaryExprRule(Context\PrimaryExprRuleContext $context): void;
	/**
	 * Exit a parse tree produced by the `PrimaryExprRule` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitPrimaryExprRule(Context\PrimaryExprRuleContext $context): void;
	/**
	 * Enter a parse tree produced by the `AndExpr`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterAndExpr(Context\AndExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `AndExpr` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitAndExpr(Context\AndExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `MultiplicativeExpr`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterMultiplicativeExpr(Context\MultiplicativeExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `MultiplicativeExpr` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitMultiplicativeExpr(Context\MultiplicativeExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `UnaryNot`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterUnaryNot(Context\UnaryNotContext $context): void;
	/**
	 * Exit a parse tree produced by the `UnaryNot` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitUnaryNot(Context\UnaryNotContext $context): void;
	/**
	 * Enter a parse tree produced by the `AdditiveExpr`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterAdditiveExpr(Context\AdditiveExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `AdditiveExpr` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitAdditiveExpr(Context\AdditiveExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `AddressOf`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterAddressOf(Context\AddressOfContext $context): void;
	/**
	 * Exit a parse tree produced by the `AddressOf` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitAddressOf(Context\AddressOfContext $context): void;
	/**
	 * Enter a parse tree produced by the `UnaryMinus`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterUnaryMinus(Context\UnaryMinusContext $context): void;
	/**
	 * Exit a parse tree produced by the `UnaryMinus` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitUnaryMinus(Context\UnaryMinusContext $context): void;
	/**
	 * Enter a parse tree produced by the `RelationalExpr`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterRelationalExpr(Context\RelationalExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `RelationalExpr` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitRelationalExpr(Context\RelationalExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `OrExpr`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterOrExpr(Context\OrExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `OrExpr` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitOrExpr(Context\OrExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `Deref`
	 * labeled alternative in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function enterDeref(Context\DerefContext $context): void;
	/**
	 * Exit a parse tree produced by the `Deref` labeled alternative
	 * in {@see GolampiParser::expr()}.
	 * @param $context The parse tree.
	 */
	public function exitDeref(Context\DerefContext $context): void;
	/**
	 * Enter a parse tree produced by the `OperandExpr`
	 * labeled alternative in {@see GolampiParser::primaryExpr()}.
	 * @param $context The parse tree.
	 */
	public function enterOperandExpr(Context\OperandExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `OperandExpr` labeled alternative
	 * in {@see GolampiParser::primaryExpr()}.
	 * @param $context The parse tree.
	 */
	public function exitOperandExpr(Context\OperandExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `CallExpr`
	 * labeled alternative in {@see GolampiParser::primaryExpr()}.
	 * @param $context The parse tree.
	 */
	public function enterCallExpr(Context\CallExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `CallExpr` labeled alternative
	 * in {@see GolampiParser::primaryExpr()}.
	 * @param $context The parse tree.
	 */
	public function exitCallExpr(Context\CallExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `IndexExpr`
	 * labeled alternative in {@see GolampiParser::primaryExpr()}.
	 * @param $context The parse tree.
	 */
	public function enterIndexExpr(Context\IndexExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `IndexExpr` labeled alternative
	 * in {@see GolampiParser::primaryExpr()}.
	 * @param $context The parse tree.
	 */
	public function exitIndexExpr(Context\IndexExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `MethodCallExpr`
	 * labeled alternative in {@see GolampiParser::primaryExpr()}.
	 * @param $context The parse tree.
	 */
	public function enterMethodCallExpr(Context\MethodCallExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `MethodCallExpr` labeled alternative
	 * in {@see GolampiParser::primaryExpr()}.
	 * @param $context The parse tree.
	 */
	public function exitMethodCallExpr(Context\MethodCallExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `LiteralOperand`
	 * labeled alternative in {@see GolampiParser::operand()}.
	 * @param $context The parse tree.
	 */
	public function enterLiteralOperand(Context\LiteralOperandContext $context): void;
	/**
	 * Exit a parse tree produced by the `LiteralOperand` labeled alternative
	 * in {@see GolampiParser::operand()}.
	 * @param $context The parse tree.
	 */
	public function exitLiteralOperand(Context\LiteralOperandContext $context): void;
	/**
	 * Enter a parse tree produced by the `IdentOperand`
	 * labeled alternative in {@see GolampiParser::operand()}.
	 * @param $context The parse tree.
	 */
	public function enterIdentOperand(Context\IdentOperandContext $context): void;
	/**
	 * Exit a parse tree produced by the `IdentOperand` labeled alternative
	 * in {@see GolampiParser::operand()}.
	 * @param $context The parse tree.
	 */
	public function exitIdentOperand(Context\IdentOperandContext $context): void;
	/**
	 * Enter a parse tree produced by the `ParenExpr`
	 * labeled alternative in {@see GolampiParser::operand()}.
	 * @param $context The parse tree.
	 */
	public function enterParenExpr(Context\ParenExprContext $context): void;
	/**
	 * Exit a parse tree produced by the `ParenExpr` labeled alternative
	 * in {@see GolampiParser::operand()}.
	 * @param $context The parse tree.
	 */
	public function exitParenExpr(Context\ParenExprContext $context): void;
	/**
	 * Enter a parse tree produced by the `IntLit`
	 * labeled alternative in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function enterIntLit(Context\IntLitContext $context): void;
	/**
	 * Exit a parse tree produced by the `IntLit` labeled alternative
	 * in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function exitIntLit(Context\IntLitContext $context): void;
	/**
	 * Enter a parse tree produced by the `FloatLit`
	 * labeled alternative in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function enterFloatLit(Context\FloatLitContext $context): void;
	/**
	 * Exit a parse tree produced by the `FloatLit` labeled alternative
	 * in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function exitFloatLit(Context\FloatLitContext $context): void;
	/**
	 * Enter a parse tree produced by the `BoolLit`
	 * labeled alternative in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function enterBoolLit(Context\BoolLitContext $context): void;
	/**
	 * Exit a parse tree produced by the `BoolLit` labeled alternative
	 * in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function exitBoolLit(Context\BoolLitContext $context): void;
	/**
	 * Enter a parse tree produced by the `RuneLit`
	 * labeled alternative in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function enterRuneLit(Context\RuneLitContext $context): void;
	/**
	 * Exit a parse tree produced by the `RuneLit` labeled alternative
	 * in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function exitRuneLit(Context\RuneLitContext $context): void;
	/**
	 * Enter a parse tree produced by the `StringLit`
	 * labeled alternative in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function enterStringLit(Context\StringLitContext $context): void;
	/**
	 * Exit a parse tree produced by the `StringLit` labeled alternative
	 * in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function exitStringLit(Context\StringLitContext $context): void;
	/**
	 * Enter a parse tree produced by the `NilLit`
	 * labeled alternative in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function enterNilLit(Context\NilLitContext $context): void;
	/**
	 * Exit a parse tree produced by the `NilLit` labeled alternative
	 * in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function exitNilLit(Context\NilLitContext $context): void;
	/**
	 * Enter a parse tree produced by the `ArrayLiteral`
	 * labeled alternative in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function enterArrayLiteral(Context\ArrayLiteralContext $context): void;
	/**
	 * Exit a parse tree produced by the `ArrayLiteral` labeled alternative
	 * in {@see GolampiParser::literal()}.
	 * @param $context The parse tree.
	 */
	public function exitArrayLiteral(Context\ArrayLiteralContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::arrayLit()}.
	 * @param $context The parse tree.
	 */
	public function enterArrayLit(Context\ArrayLitContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::arrayLit()}.
	 * @param $context The parse tree.
	 */
	public function exitArrayLit(Context\ArrayLitContext $context): void;
	/**
	 * Enter a parse tree produced by {@see GolampiParser::arrayElements()}.
	 * @param $context The parse tree.
	 */
	public function enterArrayElements(Context\ArrayElementsContext $context): void;
	/**
	 * Exit a parse tree produced by {@see GolampiParser::arrayElements()}.
	 * @param $context The parse tree.
	 */
	public function exitArrayElements(Context\ArrayElementsContext $context): void;
	/**
	 * Enter a parse tree produced by the `ExplicitArrayElement`
	 * labeled alternative in {@see GolampiParser::arrayElement()}.
	 * @param $context The parse tree.
	 */
	public function enterExplicitArrayElement(Context\ExplicitArrayElementContext $context): void;
	/**
	 * Exit a parse tree produced by the `ExplicitArrayElement` labeled alternative
	 * in {@see GolampiParser::arrayElement()}.
	 * @param $context The parse tree.
	 */
	public function exitExplicitArrayElement(Context\ExplicitArrayElementContext $context): void;
	/**
	 * Enter a parse tree produced by the `ImplicitArrayElement`
	 * labeled alternative in {@see GolampiParser::arrayElement()}.
	 * @param $context The parse tree.
	 */
	public function enterImplicitArrayElement(Context\ImplicitArrayElementContext $context): void;
	/**
	 * Exit a parse tree produced by the `ImplicitArrayElement` labeled alternative
	 * in {@see GolampiParser::arrayElement()}.
	 * @param $context The parse tree.
	 */
	public function exitImplicitArrayElement(Context\ImplicitArrayElementContext $context): void;
	/**
	 * Enter a parse tree produced by the `ExprArrayElement`
	 * labeled alternative in {@see GolampiParser::arrayElement()}.
	 * @param $context The parse tree.
	 */
	public function enterExprArrayElement(Context\ExprArrayElementContext $context): void;
	/**
	 * Exit a parse tree produced by the `ExprArrayElement` labeled alternative
	 * in {@see GolampiParser::arrayElement()}.
	 * @param $context The parse tree.
	 */
	public function exitExprArrayElement(Context\ExprArrayElementContext $context): void;
	/**
	 * Enter a parse tree produced by the `TypePrimitive`
	 * labeled alternative in {@see GolampiParser::type_()}.
	 * @param $context The parse tree.
	 */
	public function enterTypePrimitive(Context\TypePrimitiveContext $context): void;
	/**
	 * Exit a parse tree produced by the `TypePrimitive` labeled alternative
	 * in {@see GolampiParser::type_()}.
	 * @param $context The parse tree.
	 */
	public function exitTypePrimitive(Context\TypePrimitiveContext $context): void;
	/**
	 * Enter a parse tree produced by the `TypePointer`
	 * labeled alternative in {@see GolampiParser::type_()}.
	 * @param $context The parse tree.
	 */
	public function enterTypePointer(Context\TypePointerContext $context): void;
	/**
	 * Exit a parse tree produced by the `TypePointer` labeled alternative
	 * in {@see GolampiParser::type_()}.
	 * @param $context The parse tree.
	 */
	public function exitTypePointer(Context\TypePointerContext $context): void;
	/**
	 * Enter a parse tree produced by the `TypeSlice`
	 * labeled alternative in {@see GolampiParser::type_()}.
	 * @param $context The parse tree.
	 */
	public function enterTypeSlice(Context\TypeSliceContext $context): void;
	/**
	 * Exit a parse tree produced by the `TypeSlice` labeled alternative
	 * in {@see GolampiParser::type_()}.
	 * @param $context The parse tree.
	 */
	public function exitTypeSlice(Context\TypeSliceContext $context): void;
	/**
	 * Enter a parse tree produced by the `TypeArray`
	 * labeled alternative in {@see GolampiParser::type_()}.
	 * @param $context The parse tree.
	 */
	public function enterTypeArray(Context\TypeArrayContext $context): void;
	/**
	 * Exit a parse tree produced by the `TypeArray` labeled alternative
	 * in {@see GolampiParser::type_()}.
	 * @param $context The parse tree.
	 */
	public function exitTypeArray(Context\TypeArrayContext $context): void;
	/**
	 * Enter a parse tree produced by the `MultiDimArrayType`
	 * labeled alternative in {@see GolampiParser::arrayType()}.
	 * @param $context The parse tree.
	 */
	public function enterMultiDimArrayType(Context\MultiDimArrayTypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `MultiDimArrayType` labeled alternative
	 * in {@see GolampiParser::arrayType()}.
	 * @param $context The parse tree.
	 */
	public function exitMultiDimArrayType(Context\MultiDimArrayTypeContext $context): void;
	/**
	 * Enter a parse tree produced by the `BaseDimArrayType`
	 * labeled alternative in {@see GolampiParser::arrayType()}.
	 * @param $context The parse tree.
	 */
	public function enterBaseDimArrayType(Context\BaseDimArrayTypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `BaseDimArrayType` labeled alternative
	 * in {@see GolampiParser::arrayType()}.
	 * @param $context The parse tree.
	 */
	public function exitBaseDimArrayType(Context\BaseDimArrayTypeContext $context): void;
	/**
	 * Enter a parse tree produced by the `SliceMultiDimType`
	 * labeled alternative in {@see GolampiParser::arrayType()}.
	 * @param $context The parse tree.
	 */
	public function enterSliceMultiDimType(Context\SliceMultiDimTypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `SliceMultiDimType` labeled alternative
	 * in {@see GolampiParser::arrayType()}.
	 * @param $context The parse tree.
	 */
	public function exitSliceMultiDimType(Context\SliceMultiDimTypeContext $context): void;
	/**
	 * Enter a parse tree produced by the `SliceBaseType`
	 * labeled alternative in {@see GolampiParser::arrayType()}.
	 * @param $context The parse tree.
	 */
	public function enterSliceBaseType(Context\SliceBaseTypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `SliceBaseType` labeled alternative
	 * in {@see GolampiParser::arrayType()}.
	 * @param $context The parse tree.
	 */
	public function exitSliceBaseType(Context\SliceBaseTypeContext $context): void;
	/**
	 * Enter a parse tree produced by the `Int32Type`
	 * labeled alternative in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function enterInt32Type(Context\Int32TypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `Int32Type` labeled alternative
	 * in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function exitInt32Type(Context\Int32TypeContext $context): void;
	/**
	 * Enter a parse tree produced by the `Float32Type`
	 * labeled alternative in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function enterFloat32Type(Context\Float32TypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `Float32Type` labeled alternative
	 * in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function exitFloat32Type(Context\Float32TypeContext $context): void;
	/**
	 * Enter a parse tree produced by the `BoolType`
	 * labeled alternative in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function enterBoolType(Context\BoolTypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `BoolType` labeled alternative
	 * in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function exitBoolType(Context\BoolTypeContext $context): void;
	/**
	 * Enter a parse tree produced by the `RuneType`
	 * labeled alternative in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function enterRuneType(Context\RuneTypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `RuneType` labeled alternative
	 * in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function exitRuneType(Context\RuneTypeContext $context): void;
	/**
	 * Enter a parse tree produced by the `StringType`
	 * labeled alternative in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function enterStringType(Context\StringTypeContext $context): void;
	/**
	 * Exit a parse tree produced by the `StringType` labeled alternative
	 * in {@see GolampiParser::primitiveType()}.
	 * @param $context The parse tree.
	 */
	public function exitStringType(Context\StringTypeContext $context): void;
}