<?php
// gestion de scopes y tabla de simbolos

class Environment
{
    private array $scopes = [];

    private array $scopeNames = [];

    private array $symbolTable = [];

    // scope management

    public function pushScope(string $name = 'block'): void
    {
        $this->scopes[]     = [];
        $this->scopeNames[] = $name;
    }

    public function popScope(): void
    {
        if (count($this->scopes) > 0) {
            array_pop($this->scopes);
            array_pop($this->scopeNames);
        }
    }

    public function currentScopeName(): string
    {
        return end($this->scopeNames) ?: 'global';
    }

    // variable declaration

    public function define(
        string $name,
        string $type,
        mixed  $value,
        bool   $isConst = false,
        int    $line    = 0,
        int    $col     = 0,
        bool   $silent  = false  // no arroja error si ya existe (para hoisting)
    ): void {
        $currentScope = count($this->scopes) - 1;

        if (isset($this->scopes[$currentScope][$name]) && !$silent) {
            throw new SemanticError(
                "Identificador '{$name}' ya ha sido declarado en este ámbito",
                $line,
                $col
            );
        }

        $ambito = $this->currentScopeName();
        $this->scopes[$currentScope][$name] = [
            'type'    => $type,
            'value'   => $value,
            'isConst' => $isConst,
            'isRef'   => false,
            'refKey'  => null,
            'ambito'  => $ambito,
            'line'    => $line,
            'col'     => $col,
        ];

        // guardar en tabla de simbolos
        $key = "{$name}|{$ambito}|{$line}|{$col}";
        $this->symbolTable[$key] = [
            'identificador' => $name,
            'tipo'          => $type,
            'valor'         => $this->valueForTable($value),
            'ambito'        => $ambito,
            'linea'         => $line,
            'columna'       => $col,
        ];
    }

    public function defineFunction(string $name, int $line, int $col): void
    {
        $key = "{$name}|global|{$line}|{$col}";
        $this->symbolTable[$key] = [
            'identificador' => $name,
            'tipo'          => 'función',
            'valor'         => null,
            'ambito'        => 'global',
            'linea'         => $line,
            'columna'       => $col,
        ];
    }

    public function defineRef(
        string $name,
        string $refKey,
        string $type,
        int    $line = 0,
        int    $col  = 0
    ): void {
        $currentScope = count($this->scopes) - 1;
        $ambito = $this->currentScopeName();

        $this->scopes[$currentScope][$name] = [
            'type'    => '*' . $type,
            'value'   => null,
            'isConst' => false,
            'isRef'   => true,
            'refKey'  => $refKey,
            'ambito'  => $ambito,
            'line'    => $line,
            'col'     => $col,
        ];

        // Registrar puntero en la tabla de símbolos
        $key = "{$name}|{$ambito}|{$line}|{$col}";
        $this->symbolTable[$key] = [
            'identificador' => $name,
            'tipo'          => '*' . $type,
            'valor'         => null,
            'ambito'        => $ambito,
            'linea'         => $line,
            'columna'       => $col,
        ];
    }

    // variable access

    public function lookup(string $name): ?array
    {
        for ($i = count($this->scopes) - 1; $i >= 0; $i--) {
            if (isset($this->scopes[$i][$name])) {
                return [
                    'scopeIdx' => $i,
                    'entry'    => &$this->scopes[$i][$name],
                ];
            }
        }
        return null;
    }

    public function get(string $name, int $line = 0, int $col = 0): mixed
    {
        $result = $this->lookup($name);
        if ($result === null) {
            throw new SemanticError(
                "Variable '{$name}' no declarada en el ámbito actual",
                $line,
                $col
            );
        }
        $entry = $result['entry'];

        // Si es un puntero, seguir la referencia
        if ($entry['isRef'] && $entry['refKey'] !== null) {
            return $this->get($entry['refKey'], $line, $col);
        }

        return $entry['value'];
    }

    public function getEntry(string $name, int $line = 0, int $col = 0): array
    {
        $result = $this->lookup($name);
        if ($result === null) {
            throw new SemanticError(
                "Variable '{$name}' no declarada en el ámbito actual",
                $line,
                $col
            );
        }
        return $result['entry'];
    }

    public function set(string $name, mixed $value, int $line = 0, int $col = 0): void
    {
        $result = $this->lookup($name);
        if ($result === null) {
            throw new SemanticError(
                "Variable '{$name}' no declarada en el ámbito actual",
                $line,
                $col
            );
        }
        $entry = &$result['entry'];

        if ($entry['isConst']) {
            throw new SemanticError(
                "No se puede modificar la constante '{$name}'",
                $line,
                $col
            );
        }

        // Si es puntero, modificar la variable apuntada
        if ($entry['isRef'] && $entry['refKey'] !== null) {
            $this->set($entry['refKey'], $value, $line, $col);
            return;
        }

        $entry['value'] = $value;

        // actualizar valor en tabla
        $declAmbito = $entry['ambito'];
        $declLine   = $entry['line'];
        $declCol    = $entry['col'];
        $key = "{$name}|{$declAmbito}|{$declLine}|{$declCol}";
        if (isset($this->symbolTable[$key])) {
            $this->symbolTable[$key]['valor'] = $this->valueForTable($value);
        }
    }

    public function existsInCurrentScope(string $name): bool
    {
        $currentScope = count($this->scopes) - 1;
        return isset($this->scopes[$currentScope][$name]);
    }

    public function exists(string $name): bool
    {
        return $this->lookup($name) !== null;
    }

    // symbol table

    public function getSymbolTable(): array
    {
        $entries = array_values($this->symbolTable);

        usort($entries, static function (array $a, array $b): int {
            $aIsFunc = $a['tipo'] === 'función' ? 0 : 1;
            $bIsFunc = $b['tipo'] === 'función' ? 0 : 1;
            if ($aIsFunc !== $bIsFunc) {
                return $aIsFunc - $bIsFunc;
            }
            return $a['linea'] <=> $b['linea'];
        });

        return $entries;
    }

    // helpers

    private function valueForTable(mixed $value): mixed
    {
        if (is_array($value)) {
            return json_encode($value);
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        return $value;
    }
}
