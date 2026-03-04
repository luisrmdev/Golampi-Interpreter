<?php
/**
 * Signals.php
 * Excepciones de control de flujo para el intérprete Golampi.
 *
 * Se usan como señales (no como errores) para implementar:
 *   return, break, continue
 */

class ReturnSignal extends RuntimeException
{
    /** @var array Valores retornados (puede ser uno o varios) */
    public array $values;

    public function __construct(array $values)
    {
        parent::__construct('return');
        $this->values = $values;
    }
}

class BreakSignal extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('break');
    }
}

class ContinueSignal extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('continue');
    }
}

/**
 * Señal lanzada cuando ocurre un error semántico que impide continuar
 * la ejecución del bloque actual (variable no declarada, etc.)
 */
class SemanticError extends RuntimeException
{
    public int $line;
    public int $col;

    public function __construct(string $message, int $line = 0, int $col = 0)
    {
        parent::__construct($message);
        $this->line = $line;
        $this->col  = $col;
    }
}
