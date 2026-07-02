<?php

namespace Compiler;

require_once __DIR__ . '/../GolampiBaseVisitor.php';
require_once __DIR__ . '/Environment.php';

use ContenxtAliases; 
use GolampiBaseVisitor;

class GolampiCompilerVisitor extends GolampiBaseVisitor
{
    private array $dataSection = ["_heap_ptr: .quad _heap_start"]; 
    private array $bssSection = [
        ".section .bss",
        ".align 4",
        "_heap_start: .skip 1000000"
    ];
    private array $textSection = []; 
    private int $labelCounter = 0;
    private Environment $env;
    private array $environments = []; 
    private array $errors = [];       
    private array $globalVarLabels = []; 
    private array $globalVarTypes = []; 
    private string $currentFuncName = 'global'; 
    private bool $silentMode = false;


    
    private array $output = [];
    

    public function __construct()
    {
        $this->env = new Environment(null, "global"); 
        $this->environments[] = $this->env;
    }

    public function newLabel(string $prefix = "L"): string
    {
        return $prefix . "_" . $this->labelCounter++;
    }

    public function emit(string $instruction): void
    {
        if ($this->silentMode) return;
        $this->textSection[] = "\t" . $instruction;
    }


    public function emitLabel(string $label): void
    {
        if ($this->silentMode) return;
        $this->textSection[] = $label . ":";
    }


    public function emitData(string $instruction): void
    {
        if ($this->silentMode) return;
        $this->dataSection[] = $instruction;
    }


    public function getOutput(): string
    {
        $out = "";

        
        if (!empty($this->dataSection)) {
            $out .= ".section .data\n";
            foreach ($this->dataSection as $line) {
                $cleanLine = preg_replace('/\/\/.*$/', '', $line);
                $out .= trim($cleanLine) . "\n";
            }
            $out .= "\n";
        }

        
        foreach ($this->bssSection as $line) {
            $cleanLine = preg_replace('/\/\/.*$/', '', $line);
            $out .= trim($cleanLine) . "\n";
        }
        $out .= "\n";

        
        $out .= ".section .text\n";
        $out .= ".align 2\n";
        $out .= ".global _start\n\n";

        
        foreach ($this->textSection as $line) {
            $cleanLine = preg_replace('/\/\/.*$/', '', $line);
            $cleanLine = rtrim($cleanLine);
            if (trim($cleanLine) !== "") {
                $out .= $cleanLine . "\n";
            }
        }


        return $out;
    }


    
    
    

    public function visitProgram(\Context\ProgramContext $ctx)
    {
        
        $this->emitLabel("_start");
        $this->emit("bl _init_globals");
        $this->emit("bl main");
        $this->emit("mov x0, #0");
        $this->emit("mov x8, #93");
        $this->emit("svc #0");
        $this->emit("");

        $this->emitPrintRoutines();

        
        if ($ctx->topDecl()) {
            foreach ($ctx->topDecl() as $decl) {
                if ($decl->funcDecl()) {
                    $funcCtx = $decl->funcDecl();
                    $funcName = $funcCtx->ID()->getText();
                    $line = $funcCtx->ID()->getSymbol()->getLine();
                    $col = $funcCtx->ID()->getSymbol()->getCharPositionInLine();

                    $retType = 'int32'; 
                    if ($funcCtx->returnType()) {
                        $retType = $funcCtx->returnType()->getText();
                    }
                    $this->env->setFunction($funcName, "func:" . $retType, $line, $col);
                }
            }
        }

        
        if ($ctx->topDecl()) {
            foreach ($ctx->topDecl() as $decl) {
                $this->visit($decl);
            }
        }

        
        $this->emitLabel("_init_globals");
        $this->emit("stp x29, x30, [sp, #-16]!");
        $this->emit("mov x29, sp");
        foreach ($this->globalVarLabels as $varName => $label) {
            $type = $this->globalVarTypes[$varName] ?? 'int32';
            
            
        }
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        $this->emit("");

        return 'int32';
    }

    private function emitPrintRoutines()
    {
        $this->emitPrintIntRoutine();
        $this->emitPrintStringRoutine();
        $this->emitPrintBoolRoutine();
        $this->emitPrintFloatRoutine();
        $this->emitPrintStringNoline();
        $this->emitPrintBoolNoline();
        $this->emitPrintFloatNoline();
        $this->emitPrintNilNoline();
        $this->emitPrintSpace();
        $this->emitPrintNewline();
        $this->emitMallocRoutine();
    }

    private function emitMallocRoutine()
    {
        
        
        $this->emitLabel("_malloc");
        $this->emit("adrp x1, _heap_ptr");
        $this->emit("add x1, x1, :lo12:_heap_ptr");
        $this->emit("ldr x2, [x1]");
        $this->emit("mov x3, x2");
        $this->emit("add x2, x2, x0");

        
        $this->emit("add x2, x2, #15");
        $this->emit("and x2, x2, #~15");

        $this->emit("str x2, [x1]");
        $this->emit("mov x0, x3");
        $this->emit("ret");
    }

    private function emitPrintIntNoNlRoutine()
    {
        $this->emitLabel("_print_int_no_nl");
        $this->emit("stp x29, x30, [sp, #-48]!");
        $this->emit("mov x29, sp");
        $this->emit("cbnz x0, .L_print_int_nonzero_no_nl");
        $this->emit("mov w1, #'0'");
        $this->emit("strb w1, [sp, #31]");
        $this->emit("mov x1, sp");
        $this->emit("add x1, x1, #31");
        $this->emit("mov x2, #1");
        $this->emit("b .L_print_int_do_sys_no_nl");
        $this->emitLabel(".L_print_int_nonzero_no_nl");
        $this->emit("mov x10, #0");
        $this->emit("cmp x0, #0");
        $this->emit("b.ge .L_print_int_pos_no_nl");
        $this->emit("mov x10, #1");
        $this->emit("neg x0, x0");
        $this->emitLabel(".L_print_int_pos_no_nl");
        $this->emit("mov x1, sp");
        $this->emit("add x1, x1, #32");
        $this->emit("mov x2, #10");
        $this->emitLabel(".L_print_int_loop_no_nl");
        $this->emit("udiv x3, x0, x2");
        $this->emit("msub x4, x3, x2, x0");
        $this->emit("add x4, x4, #'0'");
        $this->emit("sub x1, x1, #1");
        $this->emit("strb w4, [x1]");
        $this->emit("mov x0, x3");
        $this->emit("cbnz x0, .L_print_int_loop_no_nl");
        $this->emit("cbz x10, .L_print_int_calc_len_no_nl");
        $this->emit("sub x1, x1, #1");
        $this->emit("mov w4, #'-'");
        $this->emit("strb w4, [x1]");
        $this->emitLabel(".L_print_int_calc_len_no_nl");
        $this->emit("mov x2, sp");
        $this->emit("add x2, x2, #32");
        $this->emit("sub x2, x2, x1");
        $this->emitLabel(".L_print_int_do_sys_no_nl");
        $this->emit("mov x0, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");
        $this->emit("ldp x29, x30, [sp], #48");
        $this->emit("ret");
    }

    private function emitPrintFloatRoutine()
    {
        $this->emitPrintIntNoNlRoutine();
        $this->emitLabel("_print_float");
        $this->emit("stp x29, x30, [sp, #-32]!");
        $this->emit("mov x29, sp");

        
        $this->emit("fcvtzs w0, s0");
        $this->emit("str s0, [sp, #-16]!");
        $this->emit("bl _print_int_no_nl");

        
        $this->emit("mov w1, #'.'");
        $this->emit("strb w1, [sp, #31]");
        $this->emit("mov x0, #1");
        $this->emit("add x1, sp, #31");
        $this->emit("mov x2, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");

        
        $this->emit("ldr s0, [sp], #16");
        $this->emit("fcvtzs w1, s0");
        $this->emit("scvtf s1, w1");
        $this->emit("fsub s0, s0, s1");
        $this->emit("mov w1, #100");
        $this->emit("scvtf s1, w1");
        $this->emit("fmul s0, s0, s1");
        $this->emit("fcvtzs w0, s0");
        $this->emit("cmp w0, #0");
        $this->emit("b.ge .L_print_float_pos");
        $this->emit("neg w0, w0");
        $this->emitLabel(".L_print_float_pos");
        $this->emit("bl _print_int"); 

        $this->emit("ldp x29, x30, [sp], #32");
        $this->emit("ret");
    }

    private function emitPrintIntRoutine()
    {
        
        
        
        $this->emitLabel("_print_int");
        $this->emit("stp x29, x30, [sp, #-48]!");
        $this->emit("mov x29, sp");

        
        $this->emit("cbnz x0, .L_print_int_nonzero");
        $this->emit("mov w1, #'0'");
        $this->emit("strb w1, [sp, #31]"); 
        $this->emit("mov x1, sp");
        $this->emit("add x1, x1, #31");
        $this->emit("mov x2, #1");
        $this->emit("b .L_print_int_do_sys");

        $this->emitLabel(".L_print_int_nonzero");
        
        $this->emit("mov x10, #0");
        $this->emit("cmp x0, #0");
        $this->emit("b.ge .L_print_int_pos");
        $this->emit("mov x10, #1");
        $this->emit("neg x0, x0"); 

        $this->emitLabel(".L_print_int_pos");
        $this->emit("mov x1, sp");
        $this->emit("add x1, x1, #32");
        $this->emit("mov x2, #10");

        $this->emitLabel(".L_print_int_loop");
        $this->emit("udiv x3, x0, x2");
        $this->emit("msub x4, x3, x2, x0"); 
        $this->emit("add x4, x4, #'0'");
        $this->emit("sub x1, x1, #1");
        $this->emit("strb w4, [x1]");
        $this->emit("mov x0, x3");
        $this->emit("cbnz x0, .L_print_int_loop");

        
        $this->emit("cbz x10, .L_print_int_calc_len");
        $this->emit("sub x1, x1, #1");
        $this->emit("mov w4, #'-'");
        $this->emit("strb w4, [x1]");

        $this->emitLabel(".L_print_int_calc_len");
        $this->emit("mov x2, sp");
        $this->emit("add x2, x2, #32");
        $this->emit("sub x2, x2, x1");

        $this->emitLabel(".L_print_int_do_sys");
        
        $this->emit("mov x0, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");

        
        $this->emit("mov w1, #10");
        $this->emit("strb w1, [sp, #32]");
        $this->emit("mov x0, #1");
        $this->emit("mov x1, sp");
        $this->emit("add x1, x1, #32");
        $this->emit("mov x2, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");

        $this->emit("ldp x29, x30, [sp], #48");
        $this->emit("ret");
        $this->emit("");
    }

    private function emitPrintStringRoutine()
    {
        
        $this->emitLabel("_print_string");
        $this->emit("stp x29, x30, [sp, #-32]!");
        $this->emit("str x19, [sp, #16]");
        $this->emit("mov x29, sp");
        $this->emit("mov x19, x0");

        
        $this->emit("mov x1, x19");
        $this->emitLabel(".L_strlen_loop");
        $this->emit("ldrb w2, [x1], #1");
        $this->emit("cbnz w2, .L_strlen_loop");
        $this->emit("sub x2, x1, x19");
        $this->emit("sub x2, x2, #1");

        
        $this->emit("mov x0, #1");
        $this->emit("mov x1, x19");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");

        
        $this->emit("mov w1, #10");
        $this->emit("strb w1, [sp, #31]");
        $this->emit("mov x0, #1");
        $this->emit("add x1, sp, #31");
        $this->emit("mov x2, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");

        $this->emit("ldr x19, [sp, #16]");
        $this->emit("ldp x29, x30, [sp], #32");
        $this->emit("ret");
        $this->emit("");
    }

    private function emitPrintBoolRoutine()
    {
        $this->emitLabel("_print_bool");
        $this->emit("stp x29, x30, [sp, #-16]!");
        $this->emit("mov x29, sp");

        $labelFalse = $this->newLabel(".L_pbool_false");
        $labelEnd = $this->newLabel(".L_pbool_end");

        $this->emit("cbz x0, $labelFalse");

        
        $lTrue = $this->newLabel("S_true");
        $this->emitData("$lTrue: .asciz \"true\"");
        $this->emit("adrp x0, $lTrue");
        $this->emit("add x0, x0, :lo12:$lTrue");
        $this->emit("bl _print_string");
        $this->emit("b $labelEnd");

        $this->emitLabel($labelFalse);
        
        $lFalse = $this->newLabel("S_false");
        $this->emitData("$lFalse: .asciz \"false\"");
        $this->emit("adrp x0, $lFalse");
        $this->emit("add x0, x0, :lo12:$lFalse");
        $this->emit("bl _print_string");

        $this->emitLabel($labelEnd);
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        $this->emit("");
    }

    
    private function emitPrintStringNoline()
    {
        $this->emitLabel("_print_str_noline");
        $this->emit("stp x29, x30, [sp, #-32]!");
        $this->emit("str x19, [sp, #16]");
        $this->emit("mov x29, sp");
        
        $this->emit("cbz x0, .L_pstr_nl_end");
        $this->emit("mov x19, x0");
        $this->emit("mov x1, x19");
        $this->emitLabel(".L_pstr_nl_loop");
        $this->emit("ldrb w2, [x1], #1");
        $this->emit("cbnz w2, .L_pstr_nl_loop");
        $this->emit("sub x2, x1, x19");
        $this->emit("sub x2, x2, #1");
        $this->emit("cbz x2, .L_pstr_nl_end");
        $this->emit("mov x0, #1");
        $this->emit("mov x1, x19");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");
        $this->emitLabel(".L_pstr_nl_end");
        $this->emit("ldr x19, [sp, #16]");
        $this->emit("ldp x29, x30, [sp], #32");
        $this->emit("ret");
        $this->emit("");
    }

    
    private function emitPrintBoolNoline()
    {
        $lFalse = $this->newLabel(".L_pbn_false");
        $lEnd = $this->newLabel(".L_pbn_end");
        $lTrue = $this->newLabel("S_bn_true");
        $lFalseS = $this->newLabel("S_bn_false");
        $this->emitData("$lTrue: .asciz \"true\"");
        $this->emitData("$lFalseS: .asciz \"false\"");
        $this->emitLabel("_print_bool_noline");
        $this->emit("stp x29, x30, [sp, #-16]!");
        $this->emit("mov x29, sp");
        $this->emit("cbz x0, $lFalse");
        $this->emit("adrp x0, $lTrue");
        $this->emit("add x0, x0, :lo12:$lTrue");
        $this->emit("bl _print_str_noline");
        $this->emit("b $lEnd");
        $this->emitLabel($lFalse);
        $this->emit("adrp x0, $lFalseS");
        $this->emit("add x0, x0, :lo12:$lFalseS");
        $this->emit("bl _print_str_noline");
        $this->emitLabel($lEnd);
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        $this->emit("");
    }

    private function emitPrintNilNoline()
    {
        $lNil = $this->newLabel("S_nil_str");
        $this->emitData("$lNil: .asciz \"<nil>\"");
        $this->emitLabel("_print_nil_noline");
        $this->emit("stp x29, x30, [sp, #-16]!");
        $this->emit("mov x29, sp");
        $this->emit("adrp x0, $lNil");
        $this->emit("add x0, x0, :lo12:$lNil");
        $this->emit("bl _print_str_noline");
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        $this->emit("");
    }

    
    private function emitPrintFloatNoline()
    {
        $this->emitLabel("_print_float_noline");
        $this->emit("stp x29, x30, [sp, #-32]!");
        $this->emit("mov x29, sp");

        $this->emit("fcvtzs w0, s0");
        $this->emit("fmov w6, s0");
        $this->emit("stp x6, xzr, [sp, #-16]!"); 
        $this->emit("bl _print_int_no_nl"); 

        $this->emit("ldp x6, xzr, [sp], #16"); 
        $this->emit("fmov s0, w6"); 
        $this->emit("fcvtzs w1, s0");
        $this->emit("scvtf s1, w1");
        $this->emit("fsub s0, s0, s1"); 

        $this->emit("fabs s0, s0"); 

        $lConst = $this->newLabel("F_const100k");
        $this->emitData("$lConst: .float 100000.0");

        $this->emit("adrp x1, $lConst");
        $this->emit("add x1, x1, :lo12:$lConst");
        $this->emit("ldr s1, [x1]");
        $this->emit("fmul s0, s0, s1");
        $lConstHalf = $this->newLabel("F_half");
        $this->emitData("$lConstHalf: .float 0.5");

        $this->emit("adrp x1, $lConstHalf");
        $this->emit("add x1, x1, :lo12:$lConstHalf");
        $this->emit("ldr s1, [x1]");
        $this->emit("fadd s0, s0, s1"); 

        $this->emit("fcvtzs w2, s0"); 

        $lFracLoop = $this->newLabel(".L_frac_loop");
        $lFracPrintLoop = $this->newLabel(".L_frac_print_loop");
        $lFracEnd = $this->newLabel(".L_frac_end");
        $lNoDot = $this->newLabel(".L_no_dot");
        $lSkipPush = $this->newLabel(".L_skip_push");
        $lPush = $this->newLabel(".L_push");
        $lLoopCont = $this->newLabel(".L_loop_cont");

        $this->emit("mov w3, #5"); 
        $this->emit("mov w4, #0"); 
        $this->emit("mov w5, #0"); 
        $this->emit("mov w6, #10"); 

        $this->emitLabel($lFracLoop);
        $this->emit("cbz w3, " . $lFracPrintLoop); 

        $this->emit("udiv w7, w2, w6"); 
        $this->emit("msub w8, w7, w6, w2"); 
        $this->emit("mov w2, w7"); 

        $this->emit("cbnz w8, " . $lPush); 
        $this->emit("cbz w5, " . $lSkipPush); 

        $this->emitLabel($lPush);
        $this->emit("mov w5, #1"); 
        $this->emit("add w8, w8, #'0'"); 
        $this->emit("str w8, [sp, #-16]!"); 
        $this->emit("add w4, w4, #1"); 

        $this->emitLabel($lSkipPush);
        $this->emit("sub w3, w3, #1");
        $this->emit("b " . $lFracLoop);

        $this->emitLabel($lFracPrintLoop);
        $this->emit("cbz w4, " . $lNoDot); 

        
        $this->emit("mov w1, #'.'");
        $this->emit("strb w1, [sp, #31]"); 
        $this->emit("mov x0, #1");
        $this->emit("add x1, sp, #31");
        $this->emit("mov x2, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");

        $this->emitLabel($lLoopCont);
        $this->emit("cbz w4, " . $lFracEnd);
        $this->emit("ldr w1, [sp], #16"); 
        $this->emit("strb w1, [sp, #31]"); 
        $this->emit("mov x0, #1");
        $this->emit("add x1, sp, #31");
        $this->emit("mov x2, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");

        $this->emit("sub w4, w4, #1");
        $this->emit("b " . $lLoopCont);

        $this->emitLabel($lNoDot);
        $this->emitLabel($lFracEnd);
        $this->emit("ldp x29, x30, [sp], #32");
        $this->emit("ret");
        $this->emit("");
    }

    
    private function emitPrintSpace()
    {
        $this->emitLabel("_print_space");
        $this->emit("stp x29, x30, [sp, #-16]!");
        $this->emit("mov x29, sp");
        $this->emit("mov w1, #32");
        $this->emit("strb w1, [sp, #15]");
        $this->emit("mov x0, #1");
        $this->emit("add x1, sp, #15");
        $this->emit("mov x2, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        $this->emit("");
    }

    
    private function emitPrintNewline()
    {
        $this->emitLabel("_print_newline");
        $this->emit("stp x29, x30, [sp, #-16]!");
        $this->emit("mov x29, sp");
        $this->emit("mov w1, #10");
        $this->emit("strb w1, [sp, #15]");
        $this->emit("mov x0, #1");
        $this->emit("add x1, sp, #15");
        $this->emit("mov x2, #1");
        $this->emit("mov x8, #64");
        $this->emit("svc #0");
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        $this->emit("");
    }

    
    
    
    private function initArrayFromExpr($exprCtx, int $byteOffset): int
    {
        
        $arrayLit = $this->findArrayLit($exprCtx);
        if ($arrayLit === null) {
            
            $this->emit("stp x19, xzr, [sp, #-16]!");
            $this->visit($exprCtx);
            $this->emit("ldp x19, xzr, [sp], #16");
            $this->emit("str x0, [x19, #$byteOffset]");
            return $byteOffset + 8;
        }

        $elements = $arrayLit->arrayElements();
        if ($elements === null)
            return $byteOffset;

        foreach ($elements->arrayElement() as $elem) {
            if ($elem instanceof \Context\ImplicitArrayElementContext) {
                
                $innerElements = $elem->arrayElements();
                if ($innerElements) {
                    foreach ($innerElements->arrayElement() as $inner) {
                        if ($inner instanceof \Context\ExprArrayElementContext) {
                            $this->emit("stp x19, xzr, [sp, #-16]!");
                            $this->visit($inner->expr());
                            $this->emit("ldp x19, xzr, [sp], #16");
                            $this->emit("str x0, [x19, #$byteOffset]");
                            $byteOffset += 8;
                        }
                    }
                }
            } elseif ($elem instanceof \Context\ExprArrayElementContext) {
                $this->emit("stp x19, xzr, [sp, #-16]!");
                $this->visit($elem->expr());
                $this->emit("ldp x19, xzr, [sp], #16");
                $this->emit("str x0, [x19, #$byteOffset]");
                $byteOffset += 8;
            } elseif ($elem instanceof \Context\ExplicitArrayElementContext) {
                
                $byteOffset = $this->initArrayFromExpr($elem->arrayLit(), $byteOffset);
            }
        }
        return $byteOffset;
    }

    public function visitArrayLiteral(\Context\ArrayLiteralContext $ctx)
    {
        return $this->visit($ctx->arrayLit());
    }

    public function visitBlock(\Context\BlockContext $ctx)
    {
        $oldEnv = $this->env;
        $this->env = new Environment($oldEnv, "bloque", false);
        $this->environments[] = $this->env;
        $res = $this->visitChildren($ctx);
        $this->env = $oldEnv;
        return $res;
    }

    public function visitArrayLit(\Context\ArrayLitContext $ctx)
    {
        $fullType = $ctx->arrayType()->getText();

        
        preg_match_all('/\[(\d+)\]/', $fullType, $allDims);
        $dims = array_map('intval', $allDims[1]);
        $totalElems = !empty($dims) ? array_product($dims) : 1;
        $totalSize = $totalElems * 8;

        
        $this->emit("mov x0, #$totalSize");
        $this->emit("bl _malloc");

        
        $this->emit("stp x0, xzr, [sp, #-16]!");
        $this->emit("stp x19, xzr, [sp, #-16]!");
        $this->emit("mov x19, x0");
        $this->initArrayFromExpr($ctx, 0);
        $this->emit("ldp x19, xzr, [sp], #16");
        $this->emit("ldp x0, xzr, [sp], #16");

        
        return $fullType;
    }

    
    private function findArrayLit($ctx)
    {
        if ($ctx instanceof \Context\ArrayLitContext)
            return $ctx;
        if ($ctx instanceof \Context\ArrayLiteralContext)
            return $ctx->arrayLit();

        
        if (property_exists($ctx, 'children') && $ctx->children !== null) {
            foreach ($ctx->children as $child) {
                if (is_object($child)) {
                    $result = $this->findArrayLit($child);
                    if ($result !== null)
                        return $result;
                }
            }
        }
        return null;
    }

    public function visitFuncDecl(\Context\FuncDeclContext $ctx)
    {
        $funcName = $ctx->ID()->getText();

        
        $line = $ctx->ID()->getSymbol()->getLine();
        $col = $ctx->ID()->getSymbol()->getCharPositionInLine();

        $retType = 'int32';
        if ($ctx->returnType()) {
            $retType = $ctx->returnType()->getText();
        }
        $this->env->setFunction($funcName, "func:" . $retType, $line, $col);

        $this->emitLabel($funcName);

        
        $this->emit("stp x29, x30, [sp, #-16]!");
        $this->emit("mov x29, sp");
        $this->emit("sub sp, sp, #2048");

        
        $oldEnv = $this->env;
        $oldFuncName = $this->currentFuncName;
        $this->env = new Environment($oldEnv, $funcName, true);
        $this->environments[] = $this->env;

        $this->currentFuncName = $funcName;

        
        
        if ($ctx->paramList()) {
            foreach ($ctx->paramList()->param() as $i => $paramNode) {
                if ($i > 7)
                    break; 
                $pName = $paramNode->ID()->getText();
                $pType = $paramNode->type_()->getText();
                $pLine = $paramNode->ID()->getSymbol()->getLine();
                $pCol = $paramNode->ID()->getSymbol()->getCharPositionInLine();
                $sym = $this->env->setVariable($pName, $pType, 8, $pLine, $pCol);
                
                $this->emit("str x$i, [x29, #" . $sym->offset . "]");
            }
        }

        
        if ($ctx->block()) {
            $this->visit($ctx->block());
        }

        $this->emitLabel(".L_func_end_" . $funcName);
        
        $this->emit("mov sp, x29");
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        $this->emit("");

        
        $this->env = $oldEnv;
        $this->currentFuncName = $oldFuncName;

        return 'int32';
    }

    public function visitStmtReturn(\Context\StmtReturnContext $ctx)
    {
        $this->visit($ctx->returnStmt());
        return 'int32';
    }

    public function visitReturnWithValue(\Context\ReturnWithValueContext $ctx)
    {
        if ($ctx->exprList()) {
            $exprs = $ctx->exprList()->expr();
            $total = count($exprs);
            
            foreach ($exprs as $i => $expr) {
                $this->visit($expr);
                $this->emit("stp x0, xzr, [sp, #-16]!");
            }
            
            for ($i = $total - 1; $i >= 0; $i--) {
                $this->emit("ldp x$i, xzr, [sp], #16");
            }
        }
        $this->emit("mov sp, x29");
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        return 'int32';
    }

    public function visitReturnVoid(\Context\ReturnVoidContext $ctx)
    {
        $this->emit("mov sp, x29");
        $this->emit("ldp x29, x30, [sp], #16");
        $this->emit("ret");
        return 'int32';
    }

    public function visitCallExpr(\Context\CallExprContext $ctx)
    {
        $funcName = $ctx->primaryExpr()->getText();

        $exprs = [];
        if ($ctx->exprList()) {
            $exprs = $ctx->exprList()->expr();
        }

        
        if ($funcName === 'len') {
            if (count($exprs) === 1) {
                $argText = $exprs[0]->getText();
                $sym = $this->env->getVariable($argText);
                if ($sym !== null && strpos($sym->type, '[') !== false) {
                    
                    preg_match_all('/\[(\d+)\]/', $sym->type, $m);
                    $dims = array_map('intval', $m[1]);
                    $size = $dims[0]; 
                    $this->emit("mov x0, #$size");
                } else {
                    
                    $type = $this->visit($exprs[0]);
                    $lLoop = $this->newLabel(".L_len_loop");
                    $this->emit("mov x1, x0");
                    $this->emitLabel($lLoop);
                    $this->emit("ldrb w2, [x1], #1");
                    $this->emit("cbnz w2, $lLoop");
                    $this->emit("sub x0, x1, x0");
                    $this->emit("sub x0, x0, #1");
                }
            }
            return 'int32';
        }

        
        if ($funcName === 'typeOf') {
            if (count($exprs) === 1) {
                
                $this->silentMode = true;
                $typeName = $this->visit($exprs[0]);
                $this->silentMode = false;

                if ($typeName === null) $typeName = 'unknown';
                
                
                $typeName = preg_replace('/[\[\]\*]/', '', $typeName);
                $typeName = preg_replace('/\d+(?=\b)/', '', $typeName); 
                
                if (strpos($typeName, 'int') !== false) $typeName = 'int32';
                if (strpos($typeName, 'float') !== false) $typeName = 'float32';
                if (strpos($typeName, 'string') !== false) $typeName = 'string';
                if (strpos($typeName, 'bool') !== false) $typeName = 'bool';
                
                $label = $this->newLabel("S_typeof");

                $this->emitData("$label: .asciz \"$typeName\"");
                $this->emit("adrp x0, $label");
                $this->emit("add x0, x0, :lo12:$label");
            }
            return 'string';
        }


        
        if ($funcName === 'substr') {
            if (count($exprs) >= 3) {
                
                $this->visit($exprs[2]); 
                $this->emit("stp x0, xzr, [sp, #-16]!");
                $this->visit($exprs[1]); 
                $this->emit("stp x0, xzr, [sp, #-16]!");
                $this->visit($exprs[0]); 
                $this->emit("ldp x1, xzr, [sp], #16");
                $this->emit("ldp x2, xzr, [sp], #16");
                $this->emit("add x0, x0, x1");
                
                $this->emit("stp x0, x2, [sp, #-16]!");
                $this->emit("add x0, x2, #1");
                $this->emit("bl _malloc");
                $this->emit("ldp x1, x2, [sp], #16");
                
                $this->emit("stp x0, xzr, [sp, #-16]!");
                $lCopy = $this->newLabel(".L_substr_copy");
                $lDone = $this->newLabel(".L_substr_done");
                $this->emit("mov x3, x0");
                $this->emitLabel($lCopy);
                $this->emit("cbz x2, $lDone");
                $this->emit("ldrb w4, [x1], #1");
                $this->emit("strb w4, [x3], #1");
                $this->emit("sub x2, x2, #1");
                $this->emit("b $lCopy");
                $this->emitLabel($lDone);
                $this->emit("strb wzr, [x3]");
                $this->emit("ldp x0, xzr, [sp], #16");
            }
            return 'string';
        }

        
        if ($funcName === 'now') {
            
            $ts = date('Y-m-d H:i:s');
            $label = $this->newLabel("S_now");
            $this->emitData("$label: .asciz \"$ts\"");
            $this->emit("adrp x0, $label");
            $this->emit("add x0, x0, :lo12:$label");
            return 'string';
        }

        
        foreach ($exprs as $i => $expr) {
            $type = $this->visit($expr);
            $this->emit("stp x0, xzr, [sp, #-16]!");
        }

        $total = count($exprs);
        for ($i = $total - 1; $i >= 0; $i--) {
            $this->emit("ldp x$i, xzr, [sp], #16");
        }

        $this->emit("bl " . $funcName . " // call");

        $funcSym = $this->env->getVariable($funcName);
        if ($funcSym && strpos($funcSym->type, 'func:') === 0) {
            return substr($funcSym->type, 5); 
        }
        return null; 
    }

    public function visitVarDecl(\Context\VarDeclContext $ctx)
    {
        $idList = $ctx->idList()->ID();
        $type = $ctx->type_()->getText();
        $hasAssign = $ctx->ASSIGN() !== null;

        foreach ($idList as $i => $idNode) {
            $varName = $idNode->getText();
            $line = $idNode->getSymbol()->getLine();
            $col = $idNode->getSymbol()->getCharPositionInLine();

            if ($this->env->existsInCurrentScope($varName)) {
                $this->addError("La variable '$varName' ya ha sido declarada en este ámbito", $idNode);
                continue;
            }

            
            if ($this->env->getScopeName() === 'global' && strpos($type, '[') === false) {
                $gLabel = "G_" . $varName;
                $this->globalVarLabels[$varName] = $gLabel;
                $this->globalVarTypes[$varName] = $type;
                $sym = $this->env->setVariable($varName, $type, 8, $line, $col);
                $sym->value = '0';

                if ($hasAssign && $ctx->exprList() && $ctx->exprList()->expr($i)) {
                    $valText = $ctx->exprList()->expr($i)->getText();
                    if (is_numeric($valText)) {
                        $this->emitData("$gLabel: .quad $valText");
                        $sym->value = $valText;
                    } else {
                        $this->emitData("$gLabel: .quad 0");
                    }
                } else {
                    $this->emitData("$gLabel: .quad 0");
                }
                continue; 
            }

            $sym = $this->env->setVariable($varName, $type, 8, $line, $col);
            

            
            if (strpos($type, '[') !== false) {
                
                preg_match_all('/\[(\d+)\]/', $type, $allDims);
                $dims = array_map('intval', $allDims[1]);
                $totalElems = !empty($dims) ? array_product($dims) : 1;

                $defaultArr = array_fill(0, $totalElems, 0);
                $sym->value = "{" . implode(", ", $defaultArr) . "}";
                $sym->arrayValues = $defaultArr;
                $sym->arrayDims = $dims;

                if ($hasAssign && $ctx->exprList() && $ctx->exprList()->expr($i)) {
                    $expr = $ctx->exprList()->expr($i);
                    $this->visit($expr); 
                    $this->emit("str x0, [x29, #" . $sym->offset . "] // Guardar puntero HEAP: $varName");
                    $sym->value = $expr->getText(); 
                } else {
                    $totalSize = $totalElems * 8;
                    $this->emit("mov x0, #$totalSize");
                    $this->emit("bl _malloc");
                    $this->emit("str x0, [x29, #" . $sym->offset . "] // Guardar puntero HEAP: $varName");
                }
            } else if ($hasAssign && $ctx->exprList()) {
                if ($ctx->exprList()->expr($i)) {
                    $expr = $ctx->exprList()->expr($i);
                    $exprType = $this->visit($expr);
                } else {
                    $this->emit("mov x0, x$i");
                }
                $this->emit("str x0, [x29, #" . $sym->offset . "] // Asignar a $varName");

                $valText = $expr->getText();
                if (is_numeric($valText) || preg_match('/^".*"$/', $valText) || $valText === 'true' || $valText === 'false') {
                    $sym->value = $valText;
                }
            } else {
                
                if ($type === "string") {
                    $emptyLabel = $this->newLabel("S_empty");
                    $this->emitData("$emptyLabel: .asciz \"\"");
                    $this->emit("adrp x0, $emptyLabel");
                    $this->emit("add x0, x0, :lo12:$emptyLabel");
                    $sym->value = '""';
                } else {
                    $this->emit("mov x0, #0");
                    $sym->value = ($type === "bool") ? "false" : "0";
                }
                $this->emit("str x0, [x29, #" . $sym->offset . "] // Init $varName");
            }
        }

        return 'int32';
    }

    public function visitConstDecl(\Context\ConstDeclContext $ctx)
    {
        $id = $ctx->ID()->getText();
        $type = $ctx->type_()->getText();
        $line = $ctx->ID()->getSymbol()->getLine();
        $col = $ctx->ID()->getSymbol()->getCharPositionInLine();
        $sym = $this->env->setVariable($id, $type, 8, $line, $col);

        
        $this->visit($ctx->expr());
        $this->emit("str x0, [x29, #" . $sym->offset . "] // Init const $id");

        return $type;
    }

    
    public function visitIntLit(\Context\IntLitContext $ctx)
    {
        $val = $ctx->getText();
        $this->emit("mov x0, #$val");
        return 'int32';
    }

    public function visitRuneLit(\Context\RuneLitContext $ctx)
    {
        $char = trim($ctx->getText(), "'");
        $val = ord($char);
        $this->emit("mov x0, #$val");
        return 'rune';
    }

    public function visitFloatLit(\Context\FloatLitContext $ctx)
    {
        $val = $ctx->getText();
        $label = $this->newLabel("F_LIT");
        $this->dataSection[] = "$label: .float $val";

        $this->emit("adrp x0, $label");
        $this->emit("add x0, x0, :lo12:$label");
        $this->emit("ldr s0, [x0]");
        $this->emit("fmov w0, s0");
        return 'float32';
    }

    public function visitStringLit(\Context\StringLitContext $ctx)
    {
        $val = $ctx->getText();
        $val = trim($val, '"');
        $label = $this->newLabel("S");
        $this->emitData("$label: .asciz \"$val\"");

        $this->emit("adrp x0, $label");
        $this->emit("add x0, x0, :lo12:$label");
        return 'string';
    }

    public function visitBoolLit(\Context\BoolLitContext $ctx)
    {
        $val = $ctx->getText() === 'true' ? '#1' : '#0';
        $this->emit("mov x0, $val");
        return 'bool';
    }

    public function visitNilLit(\Context\NilLitContext $ctx)
    {
        $this->emit("mov x0, #0");
        return 'nil';
    }

    public function visitIdentOperand(\Context\IdentOperandContext $ctx)
    {
        $varName = $ctx->getText();

        
        if (isset($this->globalVarLabels[$varName])) {
            $label = $this->globalVarLabels[$varName];
            $this->emit("adrp x0, $label");
            $this->emit("add x0, x0, :lo12:$label");
            $this->emit("ldr x0, [x0]");
            return $this->globalVarTypes[$varName] ?? 'int32';
        }

        $sym = $this->env->getVariable($varName);
        if ($sym !== null) {
            $this->emit("ldr x0, [x29, #" . $sym->offset . "] // Cargar variable $varName");
            if (strpos($sym->type, '[') !== false) {
                $this->emit("// Es arreglo (HEAP), x0 ya tiene la dirección base");
            }
            return $sym->type;
        } else {
            $this->addError("Variable '$varName' no definida", $ctx);
            return 'int32';
        }
    }

    
    
    

    public function visitUnaryMinus(\Context\UnaryMinusContext $ctx)
    {
        $type = $this->visit($ctx->expr());
        $this->emit("neg x0, x0");
        return $type;
    }

    public function visitUnaryNot(\Context\UnaryNotContext $ctx)
    {
        $this->visit($ctx->expr());
        $this->emit("cmp x0, #0");
        $this->emit("cset x0, eq");
        return 'bool';
    }

    public function visitIndexExpr(\Context\IndexExprContext $ctx)
    {
        $type = $this->visit($ctx->primaryExpr()); 
        
        
        if (strpos($type, '*') !== false && strpos($type, '[') !== false) {
            $this->emit("ldr x0, [x0]");
            $type = ltrim($type, '*');
        }

        $this->emit("mov x1, x0");
        $this->emit("stp x1, xzr, [sp, #-16]!");
        $this->visit($ctx->expr()); 
        $this->emit("ldp x1, xzr, [sp], #16");

        $elemSize = 8;
        if (strpos($type, '[') !== false) {
            preg_match_all('/\[(\d+)\]/', $type, $dims);
            if (isset($dims[1]) && count($dims[1]) > 1) {
                
                array_shift($dims[1]);
                $elemSize = array_product($dims[1]) * 8;
                $newType = preg_replace('/^\[\d+\]/', '', $type);
                $this->emit("mov x2, #$elemSize");
                $this->emit("mul x0, x0, x2");
                $this->emit("add x0, x1, x0");
                return $newType;
            }
        }

        $this->emit("mov x2, #$elemSize");
        $this->emit("mul x0, x0, x2");
        $this->emit("ldr x0, [x1, x0]");
        return 'int32';
    }

    public function visitAddressOf(\Context\AddressOfContext $ctx)
    {
        $varName = $ctx->expr()->getText();
        $sym = $this->env->getVariable($varName);
        if ($sym) {
            $this->emit("mov x0, x29");
            $this->emit("add x0, x0, #" . $sym->offset . " // Load address of $varName");
        }
        return 'pointer';
    }

    public function visitDeref(\Context\DerefContext $ctx)
    {
        $this->visit($ctx->expr()); 
        $this->emit("ldr x0, [x0]");
        return 'int32';
    }

    public function visitMultiplicativeExpr(\Context\MultiplicativeExprContext $ctx)
    {
        $typeL = $this->visit($ctx->expr(0));
        $this->emit("stp x0, xzr, [sp, #-16]!");

        $typeR = $this->visit($ctx->expr(1));
        $this->emit("ldp x1, xzr, [sp], #16");

        $op = $ctx->op->getText();

        if ($typeL === 'float32' || $typeR === 'float32') {
            $this->emit("fmov s1, w1");
            $this->emit("fmov s0, w0");
            if ($op === '*')
                $this->emit("fmul s0, s1, s0");
            elseif ($op === '/')
                $this->emit("fdiv s0, s1, s0");
            $this->emit("fmov w0, s0");
            return 'float32';
        }

        if ($op === '*') {
            $this->emit("mul x0, x1, x0");
        } elseif ($op === '/') {
            $this->emit("sdiv x0, x1, x0");
        } elseif ($op === '%') {
            $this->emit("sdiv x2, x1, x0");
            $this->emit("msub x0, x2, x0, x1");
        }
        return 'int32';
    }

    public function visitStmtAugAssign(\Context\StmtAugAssignContext $ctx)
    {
        return $this->visit($ctx->augAssignStmt());
    }

    public function visitForPostAugAssign(\Context\ForPostAugAssignContext $ctx)
    {
        return $this->visit($ctx->augAssignStmt());
    }

    public function visitAugAssignStmt(\Context\AugAssignStmtContext $ctx)
    {
        $varName = $ctx->lvalue()->getText();
        $sym = $this->env->getVariable($varName);
        if ($sym !== null) {
            $this->visit($ctx->expr());
            $this->emit("ldr x1, [x29, #" . $sym->offset . "] // Load LHS ($varName)");

            $op = $ctx->op->getText();
            if ($op === '+=') {
                $this->emit("add x0, x1, x0");
            } elseif ($op === '-=') {
                $this->emit("sub x0, x1, x0");
            } elseif ($op === '*=') {
                $this->emit("mul x0, x1, x0");
            } elseif ($op === '/=') {
                $this->emit("sdiv x0, x1, x0");
            }

            $this->emit("str x0, [x29, #" . $sym->offset . "]");
        }
        return 'int32';
    }

    
    public function visitAdditiveExpr(\Context\AdditiveExprContext $ctx)
    {
        $typeL = $this->visit($ctx->expr(0));
        $this->emit("stp x0, xzr, [sp, #-16]!");

        $typeR = $this->visit($ctx->expr(1));
        $this->emit("ldp x1, xzr, [sp], #16");

        $op = $ctx->op->getText();

        if ($typeL === 'float32' || $typeR === 'float32') {
            $this->emit("fmov s1, w1");
            $this->emit("fmov s0, w0");
            if ($op === '+')
                $this->emit("fadd s0, s1, s0");
            else
                $this->emit("fsub s0, s1, s0");
            $this->emit("fmov w0, s0");
            return 'float32';
        }

        if ($op === '+') {
            $this->emit("add x0, x1, x0");
        } elseif ($op === '-') {
            $this->emit("sub x0, x1, x0");
        }

        return 'int32';
    }

    public function visitMethodCallExpr(\Context\MethodCallExprContext $ctx)
    {
        $left = $ctx->primaryExpr()->getText();
        $method = $ctx->ID()->getText();

        if ($left === 'fmt' && $method === 'Println') {
            if ($ctx->exprList()) {
                $exprs = $ctx->exprList()->expr();
                $count = count($exprs);
                foreach ($exprs as $idx => $expr) {
                    $type = $this->visit($expr);
                    if ($type === 'string') {
                        $this->emit("bl _print_str_noline");
                    } elseif ($type === 'bool') {
                        $this->emit("bl _print_bool_noline");
                    } elseif ($type === 'float32') {
                        $this->emit("fmov s0, w0");
                        $this->emit("bl _print_float_noline");
                    } elseif ($type === 'nil' || $type === 'nil_bool') {
                        $this->emit("bl _print_nil_noline");
                    } else {
                        $this->emit("bl _print_int_no_nl");
                    }
                    
                    if ($idx < $count - 1) {
                        $this->emit("bl _print_space");
                    }
                }
            }
            
            $this->emit("bl _print_newline");
        }
        return 'int32';
    }

    public function visitPrimaryExprRule(\Context\PrimaryExprRuleContext $ctx)
    {
        return $this->visit($ctx->primaryExpr());
    }

    public function visitOperandExpr(\Context\OperandExprContext $ctx)
    {
        return $this->visit($ctx->operand());
    }

    public function visitLiteralOperand(\Context\LiteralOperandContext $ctx)
    {
        return $this->visit($ctx->literal());
    }

    public function visitParenExpr(\Context\ParenExprContext $ctx)
    {
        return $this->visit($ctx->expr());
    }

    
    
    

    public function visitSimpleLvalue(\Context\SimpleLvalueContext $ctx)
    {
        $varName = $ctx->getText();
        $sym = $this->env->getVariable($varName);
        if ($sym) {
            $this->emit("ldr x0, [x29, #" . $sym->offset . "] // Cargar variable $varName (simple lvalue)");
            return $sym->type;
        }
        return 'int32';
    }

    private function visitLvalueAddress($ctx)
    {
        if ($ctx instanceof \Context\SimpleLvalueContext) {
            $varName = $ctx->getText();
            $sym = $this->env->getVariable($varName);
            if ($sym === null) {
                $this->addError("Variable '$varName' no definida", $ctx);
                return 'int32';
            }
            if (strpos($sym->type, '*') !== false && strpos($sym->type, '[') !== false) {
                $this->emit("ldr x0, [x29, #" . $sym->offset . "] // Load pointer to array");
                
                $this->emit("ldr x0, [x0]");
                return ltrim($sym->type, '*');
            } elseif (strpos($sym->type, '[') !== false) {
                $this->emit("ldr x0, [x29, #" . $sym->offset . "] // Load heap ptr for $varName");
            } elseif (strpos($sym->type, '*') !== false) {
                
                $this->emit("ldr x0, [x29, #" . $sym->offset . "] // Load pointer for $varName");
                return ltrim($sym->type, '*');
            } else {
                $this->emit("add x0, x29, #" . $sym->offset . " // Load stack addr for $varName");
            }
            return $sym->type;
        } elseif ($ctx instanceof \Context\IndexLvalueContext) {
            $type = $this->visitLvalueAddress($ctx->lvalue());
            $this->emit("stp x0, xzr, [sp, #-16]!");
            $this->visit($ctx->expr());
            $this->emit("ldp x1, xzr, [sp], #16");
            $elemSize = 8;
            if (strpos($type, '[') !== false) {
                preg_match_all('/\[(\d+)\]/', $type, $dims);
                if (isset($dims[1]) && count($dims[1]) > 1) {
                    array_shift($dims[1]);
                    $elemSize = array_product($dims[1]) * 8;
                    $type = preg_replace('/^\[\d+\]/', '', $type);
                }
            }
            $this->emit("mov x2, #$elemSize");
            $this->emit("mul x0, x0, x2");
            $this->emit("add x0, x1, x0");
            return $type;
        } elseif ($ctx instanceof \Context\DerefLvalueContext) {
            $this->visit($ctx->lvalue());
            return 'int32';
        }
        return 'int32';
    }

    public function visitAssignStmt(\Context\AssignStmtContext $ctx)
    {
        $lvalues = $ctx->lvalueList()->lvalue();
        $exprs = $ctx->exprList()->expr();

        foreach ($lvalues as $i => $lval) {
            $expr = $exprs[$i] ?? end($exprs);
            $rhsType = null;
            if (isset($exprs[$i])) {
                $rhsType = $this->visit($exprs[$i]); 
            } else {
                $this->emit("mov x0, x$i");
                $rhsType = "int32";
            }


            if ($lval instanceof \Context\IndexLvalueContext) {
                $this->emit("stp x0, xzr, [sp, #-16]!");
                $this->visitLvalueAddress($lval);
                $this->emit("mov x1, x0");
                $this->emit("ldp x0, xzr, [sp], #16");
                $this->emit("str x0, [x1]");

            } elseif ($lval instanceof \Context\DerefLvalueContext) {
                $this->emit("stp x0, xzr, [sp, #-16]!");
                $this->visit($lval->lvalue()); 
                $this->emit("mov x1, x0");
                $this->emit("ldp x0, xzr, [sp], #16");
                $this->emit("str x0, [x1]");

            } else {
                $varName = $lval->getText();
                $sym = $this->env->getVariable($varName);
                if ($sym) {
                    
                    if (strpos($sym->type, '*') === 0) {
                        
                        if ($rhsType && strpos($rhsType, '*') === 0) {
                            $this->emit("ldr x0, [x0]");
                        }
                        
                        $this->emit("ldr x1, [x29, #" . $sym->offset . "] // Hack: get LHS pointer address");
                        $this->emit("str x0, [x1]");
                    } else {
                        $this->emit("str x0, [x29, #" . $sym->offset . "] // Asignar a $varName");
                    }
                    
                    $valText = $expr->getText();
                    if (is_numeric($valText) || preg_match('/^["\'].*["\']$/', $valText) || $valText === 'true' || $valText === 'false') {
                        $sym->value = $valText;
                    }
                } else {
                    $this->addError("Variable '$varName' no definida", $lval);
                }
            }
        }
        return 'int32';
    }

    public function visitRelationalExpr(\Context\RelationalExprContext $ctx)
    {
        $typeL = $this->visit($ctx->expr(0));
        $this->emit("stp x0, xzr, [sp, #-16]!");
        $typeR = $this->visit($ctx->expr(1));
        $this->emit("ldp x1, xzr, [sp], #16");

        $op = $ctx->op->getText();

        
        if (($typeL === 'nil' && $typeR === 'nil' && $op === '==')) {
            $this->emit("mov x0, #1");
            return 'nil_bool'; 
        }

        $this->emit("cmp x1, x0"); 
        if ($op === '==')
            $this->emit("cset x0, eq");
        elseif ($op === '!=')
            $this->emit("cset x0, ne");
        elseif ($op === '<')
            $this->emit("cset x0, lt");
        elseif ($op === '<=')
            $this->emit("cset x0, le");
        elseif ($op === '>')
            $this->emit("cset x0, gt");
        elseif ($op === '>=')
            $this->emit("cset x0, ge");

        return 'bool';
    }

    public function visitOrExpr(\Context\OrExprContext $ctx)
    {
        $labelTrue = $this->newLabel(".L_or_true");
        $labelEnd = $this->newLabel(".L_or_end");

        $this->visit($ctx->expr(0));
        $this->emit("cbnz x0, " . $labelTrue . " // Short circuit OR");

        $this->visit($ctx->expr(1));
        $this->emit("cbnz x0, " . $labelTrue);

        $this->emit("mov x0, #0");
        $this->emit("b " . $labelEnd);

        $this->emitLabel($labelTrue);
        $this->emit("mov x0, #1");

        $this->emitLabel($labelEnd);
        return 'bool';
    }

    public function visitAndExpr(\Context\AndExprContext $ctx)
    {
        $labelFalse = $this->newLabel(".L_and_false");
        $labelEnd = $this->newLabel(".L_and_end");

        $this->visit($ctx->expr(0));
        $this->emit("cbz x0, " . $labelFalse . " // Short circuit AND");

        $this->visit($ctx->expr(1));
        $this->emit("cbz x0, " . $labelFalse);

        $this->emit("mov x0, #1");
        $this->emit("b " . $labelEnd);

        $this->emitLabel($labelFalse);
        $this->emit("mov x0, #0");

        $this->emitLabel($labelEnd);
        return 'bool';
    }

    public function visitIfStmt(\Context\IfStmtContext $ctx)
    {
        $labelElse = $this->newLabel(".L_else");
        $labelEnd = $this->newLabel(".L_endif");

        $this->visit($ctx->expr());
        $this->emit("cbz x0, " . $labelElse);

        
        $this->visit($ctx->block(0));
        $this->emit("b " . $labelEnd);

        $this->emitLabel($labelElse);
        if ($ctx->ELSE()) {
            if ($ctx->ifStmt()) {
                $this->visit($ctx->ifStmt());
            } elseif ($ctx->block(1)) {
                $this->visit($ctx->block(1));
            }
        }

        $this->emitLabel($labelEnd);
        return 'int32';
    }

    private array $loopStack = [];

    public function visitForWhile(\Context\ForWhileContext $ctx)
    {
        $labelStart = $this->newLabel(".L_for_start");
        $labelEnd = $this->newLabel(".L_for_end");

        $this->loopStack[] = [$labelStart, $labelEnd];

        $this->emitLabel($labelStart);
        $this->visit($ctx->expr());
        $this->emit("cbz x0, " . $labelEnd);

        $this->visit($ctx->block());

        $this->emit("b " . $labelStart);
        $this->emitLabel($labelEnd);

        array_pop($this->loopStack);
        return 'int32';
    }

    public function visitStmtBreak(\Context\StmtBreakContext $ctx)
    {
        if (!empty($this->loopStack)) {
            $labels = end($this->loopStack);
            $this->emit("b " . $labels[1] . " // break");
        } else {
            $this->addError("Sentencia break fuera de un ciclo", $ctx);
        }
        return 'int32';
    }

    public function visitStmtContinue(\Context\StmtContinueContext $ctx)
    {
        if (!empty($this->loopStack)) {
            $labels = end($this->loopStack);
            
            $this->emit("b " . $labels[0] . " // continue");
        } else {
            $this->addError("Sentencia continue fuera de un ciclo", $ctx);
        }
        return 'int32';
    }

    public function visitForClassic(\Context\ForClassicContext $ctx)
    {
        $clause = $ctx->forClause();

        $oldEnv = $this->env;
        $this->env = new Environment($oldEnv, "ciclo", false);
        $this->environments[] = $this->env;

        if ($clause->forInit()) {
            $this->visit($clause->forInit());
        }

        $labelStart = $this->newLabel(".L_for_start");
        $labelCont = $this->newLabel(".L_for_cont");
        $labelEnd = $this->newLabel(".L_for_end");

        $this->loopStack[] = [$labelCont, $labelEnd];

        $this->emitLabel($labelStart);
        if ($clause->expr()) {
            $this->visit($clause->expr());
            $this->emit("cbz x0, " . $labelEnd);
        }

        $this->visit($ctx->block());

        $this->emitLabel($labelCont);
        if ($clause->forPost()) {
            $this->visit($clause->forPost());
        }
        $this->emit("b " . $labelStart);

        $this->emitLabel($labelEnd);

        array_pop($this->loopStack);
        $this->env = $oldEnv;

        return 'int32';
    }

    public function visitForInfinite(\Context\ForInfiniteContext $ctx)
    {
        $labelStart = $this->newLabel(".L_for_start");
        $labelEnd = $this->newLabel(".L_for_end");

        $this->loopStack[] = [$labelStart, $labelEnd];

        $oldEnv = $this->env;
        $this->env = new Environment($oldEnv, "ciclo", false);
        $this->environments[] = $this->env;

        $this->emitLabel($labelStart);

        $this->visit($ctx->block());

        $this->emit("b " . $labelStart);
        $this->emitLabel($labelEnd);

        array_pop($this->loopStack);
        return 'int32';
    }

    public function visitStmtSwitch(\Context\StmtSwitchContext $ctx)
    {
        return $this->visit($ctx->switchStmt());
    }

    public function visitSwitchStmt(\Context\SwitchStmtContext $ctx)
    {
        if ($ctx->expr()) {
            $this->visit($ctx->expr());
        } else {
            $this->emit("mov x0, #1");
        }

        $this->emit("stp x0, xzr, [sp, #-16]!");

        $labelEnd = $this->newLabel(".L_switch_end");
        $defaultLabel = null;
        $caseLabels = [];

        
        foreach ($ctx->caseClause() as $i => $clause) {
            if ($clause instanceof \Context\SwitchCaseContext) {
                $blockLabel = $this->newLabel(".L_case_block_$i");
                $caseLabels[$i] = $blockLabel;

                foreach ($clause->exprList()->expr() as $expr) {
                    $this->visit($expr);
                    $this->emit("ldr x1, [sp]");
                    $this->emit("cmp x1, x0");
                    $this->emit("b.eq $blockLabel");
                }
            } else {
                $defaultLabel = $this->newLabel(".L_case_default");
                $caseLabels[$i] = $defaultLabel;
            }
        }

        if ($defaultLabel) {
            $this->emit("b $defaultLabel");
        } else {
            $this->emit("b $labelEnd");
        }

        
        foreach ($ctx->caseClause() as $i => $clause) {
            $this->emitLabel($caseLabels[$i]);

            
            $oldEnv = $this->env;
            $this->env = new Environment($oldEnv, "bloque", false);
            $this->environments[] = $this->env;

            foreach ($clause->stmt() as $stmt) {
                $this->visit($stmt);
            }

            $this->env = $oldEnv;
            $this->emit("b $labelEnd");
        }

        $this->emitLabel($labelEnd);
        $this->emit("add sp, sp, #16");

        return 'int32';
    }

    public function visitStmtShortVarDecl(\Context\StmtShortVarDeclContext $ctx)
    {
        $this->visit($ctx->shortVarDecl());
        return 'int32';
    }

    public function visitShortVarDecl(\Context\ShortVarDeclContext $ctx)
    {
        $idList = $ctx->idList()->ID();
        foreach ($idList as $i => $idNode) {
            $varName = $idNode->getText();
            $line = $idNode->getSymbol()->getLine();
            $col = $idNode->getSymbol()->getCharPositionInLine();

            if ($this->env->existsInCurrentScope($varName)) {
                $this->addError("La variable '$varName' ya ha sido declarada con :=", $idNode);
                continue;
            }

            
            $type = 'int32';
            $reg = 0;
            if ($ctx->exprList() && $ctx->exprList()->expr($i)) {
                $type = $this->visit($ctx->exprList()->expr($i));
            } else {
                $this->emit("mov x0, x$i");
                $type = 'int32';
            }


            
            if ($type === null) {
                $this->addError("Error semántico: No se pudo inferir el tipo en la declaración corta de la variable '$varName', la expresión es inválida o la función no retorna nada", $idNode);
                $type = "error_type"; 
            }

            
            if (strpos($type, '*') === 0) {
                $this->emit("ldr x0, [x0]");
                $type = substr($type, 1); 
            }

            $sym = $this->env->setVariable($varName, $type, 8, $line, $col);
            
            $this->emit("str x0, [x29, #" . $sym->offset . "]");
            
            
            if ($ctx->exprList() && $ctx->exprList()->expr($i)) {
                $expr = $ctx->exprList()->expr($i);
                $valText = $expr->getText();
                
                if (strpos($type, '[') !== false || is_numeric($valText) || preg_match('/^["\'].*["\']$/', $valText) || $valText === 'true' || $valText === 'false') {
                    $sym->value = $valText;
                }
            }
        }
        return 'int32';
    }

    public function visitStmtIncDec(\Context\StmtIncDecContext $ctx)
    {
        $this->visit($ctx->incDecStmt());
        return 'int32';
    }

    public function visitIncDecStmt(\Context\IncDecStmtContext $ctx)
    {
        $varName = $ctx->lvalue()->getText();
        $sym = $this->env->getVariable($varName);
        if ($sym !== null) {
            $this->emit("ldr x0, [x29, #" . $sym->offset . "]");
            if ($ctx->op->getText() === '++') {
                $this->emit("add x0, x0, #1");
            } else {
                $this->emit("sub x0, x0, #1");
            }
            $this->emit("str x0, [x29, #" . $sym->offset . "]");
        }
        return 'int32';
    }

    
    public function visitForInitShort(\Context\ForInitShortContext $ctx)
    {
        $this->visit($ctx->shortVarDecl());
        return 'int32';
    }
    public function visitForInitAssign(\Context\ForInitAssignContext $ctx)
    {
        $this->visit($ctx->assignStmt());
        return 'int32';
    }
    public function visitForPostIncDec(\Context\ForPostIncDecContext $ctx)
    {
        $this->visit($ctx->incDecStmt());
        return 'int32';
    }
    public function visitForPostAssign(\Context\ForPostAssignContext $ctx)
    {
        $this->visit($ctx->assignStmt());
        return 'int32';
    }

    
    
    

    public function generateSymbolTableHTML(): string
    {
        $html = "<html><head><title>Tabla de Símbolos</title>";
        $html .= "<style>table { border-collapse: collapse; width: 100%; } th, td { border: 1px solid #ddd; padding: 8px; text-align: left; } th { background-color: #4CAF50; color: white; } h1 { text-align: center; }</style></head>";
        $html .= "<body><h1>Reporte: Tabla de Símbolos</h1><table>";
        $html .= "<tr><th>Identificador</th><th>Tipo</th><th>Ámbito</th><th>Valor</th><th>Línea</th><th>Columna</th></tr>";

        foreach ($this->environments as $env) {
            $scopeName = $env->getScopeName();
            foreach ($env->getAllSymbols() as $sym) {
                
                $displayType = $sym->type;
                if (strpos($displayType, 'func') === 0) {
                    $displayType = 'función';
                } elseif (strpos($displayType, '[') !== false) {
                    $displayType = 'arreglo';
                } else {
                    
                    $typeMap = [
                        'int32' => 'int32',
                        'float32' => 'float32',
                        'bool' => 'bool',
                        'string' => 'cadena',
                        'rune' => 'rune',
                        'entero' => 'entero',
                    ];
                    $displayType = $typeMap[$displayType] ?? $displayType;
                }

                $html .= "<tr>";
                $html .= "<td>{$sym->name}</td>";
                $html .= "<td>{$displayType}</td>";
                $html .= "<td>$scopeName</td>";
                $html .= "<td>{$sym->value}</td>";
                $html .= "<td>{$sym->line}</td>";
                $html .= "<td>{$sym->column}</td>";
                $html .= "</tr>";
            }
        }

        $html .= "</table></body></html>";
        return $html;
    }

    public function generateErrorReportHTML(): string
    {
        $html = "<html><head><title>Reporte de Errores</title>";
        $html .= "<style>table { border-collapse: collapse; width: 100%; } th, td { border: 1px solid #ddd; padding: 8px; text-align: left; } th { background-color: #f44336; color: white; } h1 { text-align: center; }</style></head>";
        $html .= "<body><h1>Reporte: Errores Semánticos</h1><table>";
        $html .= "<tr><th>#</th><th>Tipo</th><th>Descripción</th><th>Línea</th><th>Columna</th></tr>";

        if (empty($this->errors)) {
            $html .= "<tr><td colspan='5'>No se detectaron errores semánticos.</td></tr>";
        } else {
            foreach ($this->errors as $idx => $err) {
                $html .= "<tr>";
                $html .= "<td>" . ($idx + 1) . "</td>";
                $html .= "<td>{$err['type']}</td>";
                $html .= "<td>{$err['desc']}</td>";
                $html .= "<td>{$err['line']}</td>";
                $html .= "<td>{$err['col']}</td>";
                $html .= "</tr>";
            }
        }

        $html .= "</table></body></html>";
        return $html;
    }

    private function addError(string $desc, $ctx, string $type = "Semántico")
    {
        $line = 0;
        $col = 0;

        if ($ctx instanceof \Antlr\Antlr4\Runtime\Tree\TerminalNode) {
            $line = $ctx->getSymbol()->getLine();
            $col = $ctx->getSymbol()->getCharPositionInLine();
        } else {
            $line = $ctx->start->getLine();
            $col = $ctx->start->getCharPositionInLine();
        }

        $this->errors[] = [
            'type' => $type,
            'desc' => $desc,
            'line' => $line,
            'col' => $col
        ];
    }

    public function addExternalError(string $type, string $desc, int $line, int $col)
    {
        $this->errors[] = [
            'type' => $type,
            'desc' => $desc,
            'line' => $line,
            'col' => $col
        ];
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }
}
