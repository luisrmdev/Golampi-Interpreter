<?php
use Antlr\Antlr4\Runtime\Error\Listeners\BaseErrorListener;
use Antlr\Antlr4\Runtime\Error\Exceptions\RecognitionException;
use Antlr\Antlr4\Runtime\Recognizer;

class GolampiErrorListener extends BaseErrorListener
{
    private array $errors = [];

    // modo: 'lex' para el lexer, 'syntax' para el parser
    private string $mode;

    public function __construct(string $mode = 'syntax')
    {
        $this->mode = $mode;
    }

    public function syntaxError(
        Recognizer          $recognizer,
        ?object             $offendingSymbol,
        int                 $line,
        int                 $charPositionInLine,
        string              $msg,
        ?RecognitionException $e
    ): void {
        try {
            $tipo        = $this->mode === 'lex' ? 'Léxico' : 'Sintáctico';
            $descripcion = $this->translateMessage($msg, $this->mode);
        } catch (\Throwable $ex) {
            $tipo        = $this->mode === 'lex' ? 'Léxico' : 'Sintáctico';
            $descripcion = $msg;
        }

        $this->errors[] = [
            'tipo'        => $tipo,
            'descripcion' => $descripcion,
            'linea'       => $line,
            'columna'     => $charPositionInLine + 1,  // 1-based
        ];
    }

    // traduce mensajes crudos de ANTLR a espanol
    private function translateMessage(string $msg, string $mode): string
    {
        // instruccion incompleta (desde GolampiErrorStrategy)
        if (preg_match("/^incomplete statement at '?(.+?)'?$/u", $msg, $m)) {
            $tok = trim($m[1], "'");
            return "Construcción incompleta: la instrucción que termina en '{$tok}'"
                 . " está truncada — falta un valor o expresión.";
        }

        // caracter no reconocido
        if (preg_match("/token recognition error at: '(.+?)'/u", $msg, $m)) {
            return "Símbolo léxico no reconocido: '{$m[1]}'"
                 . " — ese carácter no pertenece al lenguaje Golampi.";
        }

        // token adicional inesperado
        if (preg_match("/extraneous input '(.+?)' expecting (.+)/u", $msg, $m)) {
            $tok = $this->friendlyToken($m[1]);
            $exp = $this->friendlyExpected($m[2]);
            return "Token inesperado {$tok}; se esperaba {$exp}.";
        }

        // token incorrecto
        if (preg_match("/mismatched input '(.+?)' expecting (.+)/u", $msg, $m)) {
            $tok = $this->friendlyToken($m[1]);
            $exp = $this->friendlyExpected($m[2]);
            return "Se encontró {$tok} pero se esperaba {$exp}.";
        }

        // sin alternativa viable
        if (preg_match("/no viable alternative at input '(.+?)'/u", $msg, $m)) {
            $tok = $this->friendlyToken($m[1]);
            return "Construcción sintáctica incompleta o inválida cerca de {$tok}.";
        }
        if (strpos($msg, 'no viable alternative') !== false) {
            return 'Construcción sintáctica incompleta o inválida.';
        }

        // token faltante
        if (preg_match("/missing (.+?) at '(.+?)'/u", $msg, $m)) {
            $exp = $this->friendlyExpected($m[1]);
            $at  = $this->friendlyToken($m[2]);
            return "Falta {$exp} cerca de {$at}.";
        }
        if (preg_match("/missing (.+?) at (<EOF>)/u", $msg, $m)) {
            $exp = $this->friendlyExpected($m[1]);
            return "Falta {$exp} al final del archivo.";
        }

        // fallback
        return $msg;
    }

    // tokens especiales a representaciones legibles
    private function friendlyToken(string $tok): string
    {
        $map = [
            '<EOF>'  => 'fin de archivo',
            '\n'     => 'fin de línea',
            '\r\n'   => 'fin de línea',
            '\r'     => 'fin de línea',
            '\t'     => 'tabulador',
        ];
        return $map[$tok] ?? "'{$tok}'";
    }

    // lista de tokens esperados a texto legible en espanol
    private function friendlyExpected(string $expected): string
    {
        // quitar llaves si vienen del conjunto
        $expected = preg_replace('/^\{|\}$/', '', trim($expected));
        $map = [
            "'var'"      => "'var'  (declaración de variable)",
            "'const'"    => "'const' (declaración de constante)",
            "'func'"     => "'func'  (declaración de función)",
            "'return'"   => "'return'",
            "'if'"       => "'if'",
            "'else'"     => "'else'",
            "'for'"      => "'for'",
            "'switch'"   => "'switch'",
            "'break'"    => "'break'",
            "'continue'" => "'continue'",
            "'{'"        => "'{' (apertura de bloque)",
            "'}'"        => "'}' (cierre de bloque)",
            "'('"        => "'(' (apertura de paréntesis)",
            "')'"        => "')' (cierre de paréntesis)",
            "'='"        => "'=' (asignación)",
            "':='"       => "':=' (declaración corta)",
            "';'"        => "';' (fin de sentencia)",
            "'NEWLINE'"  => 'fin de línea (\\n)',
            'NEWLINE'    => 'fin de línea (\\n)',
            'ID'         => 'un identificador',
            'INT_LIT'    => 'un literal entero',
            'FLOAT_LIT'  => 'un literal decimal',
            'STRING_LIT' => 'un literal de cadena',
            'BOOL_LIT'   => "'true' o 'false'",
            '<EOF>'      => 'fin de archivo',
        ];

        $parts = array_map('trim', explode(',', $expected));
        $translated = [];
        foreach ($parts as $part) {
            $translated[] = $map[$part] ?? $part;
        }
        return implode(', ', $translated);
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
