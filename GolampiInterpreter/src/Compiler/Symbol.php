<?php

namespace Compiler;

class Symbol
{
    public string $name;
    public string $type; 
    public int $size;    
    public int $offset;  
    public int $line;
    public int $column;
    public string $value; 
    public ?array $arrayValues = null;
    
    public function __construct(string $name, string $type, int $size, int $offset, int $line = 0, int $column = 0, string $value = "—")
    {
        $this->name = $name;
        $this->type = $type;
        $this->size = $size;
        $this->offset = $offset;
        $this->line = $line;
        $this->column = $column;
        $this->value = $value;
    }
}
