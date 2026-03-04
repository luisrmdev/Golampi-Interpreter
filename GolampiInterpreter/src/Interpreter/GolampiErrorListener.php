<?php
/**
 * GolampiErrorListener.php
 * Captura errores léxicos y sintácticos generados por ANTLR4.
 */

use Antlr\Antlr4\Runtime\Error\Listeners\BaseErrorListener;
use Antlr\Antlr4\Runtime\Error\Exceptions\RecognitionException;
use Antlr\Antlr4\Runtime\Recognizer;

class GolampiErrorListener extends BaseErrorListener
{
    /** @var array<array{tipo:string,descripcion:string,linea:int,columna:int}> */
    private array $errors = [];

    /** Se llama 'lex' antes de registrar en el lexer o 'syntax' para el parser */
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
        $tipo = $this->mode === 'lex' ? 'Léxico' : 'Sintáctico';
        $this->errors[] = [
            'tipo'        => $tipo,
            'descripcion' => $msg,
            'linea'       => $line,
            'columna'     => $charPositionInLine + 1,  // 1-based
        ];
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }

    /** @return array<array{tipo:string,descripcion:string,linea:int,columna:int}> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
