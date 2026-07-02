<?php

namespace Compiler;

class Environment
{
    private ?Environment $parent;
    
    private array $variables = [];
    private int $currentOffset = 0; 
    private string $scopeName;

    public function __construct(?Environment $parent = null, string $scopeName = "bloque", bool $isNewFrame = false)
    {
        $this->parent = $parent;
        $this->scopeName = $scopeName;

        if ($isNewFrame) {
            $this->currentOffset = 0; 
        } else {
            $this->currentOffset = $parent ? $parent->getCurrentOffset() : 0;
        }
    }

    public function setVariable(string $name, string $type, int $size, int $line = 0, int $column = 0, string $value = "—"): Symbol
    {
        
        $this->currentOffset -= 8;

        $sym = new Symbol($name, $type, $size, $this->currentOffset, $line, $column, $value);
        $this->variables[$name] = $sym;
        return $sym;
    }

    public function setFunction(string $name, string $type, int $line = 0, int $column = 0): Symbol
    {
        
        $sym = new Symbol($name, $type, 0, 0, $line, $column, "—");
        $this->variables[$name] = $sym;
        return $sym;
    }

    public function getScopeName(): string
    {
        return $this->scopeName;
    }

    public function existsInCurrentScope(string $name): bool
    {
        return array_key_exists($name, $this->variables);
    }

    public function getVariable(string $name): ?Symbol
    {
        if (array_key_exists($name, $this->variables)) {
            return $this->variables[$name];
        }

        if ($this->parent !== null) {
            return $this->parent->getVariable($name);
        }

        return null;
    }

    public function getAllSymbols(): array
    {
        return $this->variables;
    }

    public function getParent(): ?Environment
    {
        return $this->parent;
    }

    public function getCurrentOffset(): int
    {
        return $this->currentOffset;
    }

    public function getLocalFrameSize(): int
    {
        
        $used = abs($this->currentOffset);
        return ceil($used / 16) * 16;
    }
}
