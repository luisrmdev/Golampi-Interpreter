<?php
/**
 * Environment.php
 * Gestión de entornos (alcances) de variables en el intérprete Golampi.
 *
 * Implementa una pila de scopes (ámbitos). Cada scope es un mapa de
 * nombre → info de variable. La búsqueda siempre sube a los scopes
 * padres (alcance léxico).
 */

class Environment
{
    /**
     * Pila de scopes. Cada scope es un array asociativo:
     *   name => [
     *     'type'    => string,
     *     'value'   => mixed,
     *     'isConst' => bool,
     *     'isRef'   => bool,    // si es puntero apuntando a otra variable
     *     'refKey'  => string,  // nombre de la variable apuntada (para punteros)
     *     'ambito'  => string,  // nombre del scope para symbol table
     *     'line'    => int,
     *     'col'     => int,
     *   ]
     * @var array<array<string, mixed>>
     */
    private array $scopes = [];

    /** Nombre del scope actual */
    private array $scopeNames = [];

    /**
     * Tabla de todos los símbolos detectados (para el reporte)
     * @var array<array<string, mixed>>
     */
    private array $symbolTable = [];

    // ─── Scope management ───────────────────────────────────────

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

    // ─── Variable declaration ────────────────────────────────────

    /**
     * Declara una variable en el scope actual.
     * @throws SemanticError si el nombre ya existe en el scope actual.
     */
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

        // Registrar en la tabla de símbolos
        $this->symbolTable[] = [
            'identificador' => $name,
            'tipo'          => $type,
            'valor'         => $this->valueForTable($value),
            'ambito'        => $ambito,
            'linea'         => $line,
            'columna'       => $col,
        ];
    }

    /**
     * Declare a pointer variable pointing to another variable.
     */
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
    }

    // ─── Variable access ─────────────────────────────────────────

    /**
     * Busca una variable en todos los scopes (del más interno al más externo).
     * Retorna null si no existe.
     */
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

    /**
     * Obtiene el valor de una variable.
     * @throws SemanticError si no está declarada.
     */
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

    /**
     * Obtiene la entrada completa de una variable (tipo, valor, isConst…).
     */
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

    /**
     * Actualiza el valor de una variable existente.
     * @throws SemanticError si no existe o es constante.
     */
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

        // Actualizar symbol table (último registro)
        for ($i = count($this->symbolTable) - 1; $i >= 0; $i--) {
            if ($this->symbolTable[$i]['identificador'] === $name) {
                $this->symbolTable[$i]['valor'] = $this->valueForTable($value);
                break;
            }
        }
    }

    /**
     * Verifica si una variable existe en el scope actual (sin subir).
     */
    public function existsInCurrentScope(string $name): bool
    {
        $currentScope = count($this->scopes) - 1;
        return isset($this->scopes[$currentScope][$name]);
    }

    /**
     * Verifica si una variable existe en algún scope.
     */
    public function exists(string $name): bool
    {
        return $this->lookup($name) !== null;
    }

    // ─── Symbol table ─────────────────────────────────────────────

    public function getSymbolTable(): array
    {
        return $this->symbolTable;
    }

    // ─── Helpers ─────────────────────────────────────────────────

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
