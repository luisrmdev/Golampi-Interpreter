<?php
// senales de control de flujo: return, break, continue; y error semantico

class ReturnSignal extends RuntimeException
{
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
