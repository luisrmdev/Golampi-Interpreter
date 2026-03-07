<?php
// estrategia de recuperacion de errores para el parser de Golampi

use Antlr\Antlr4\Runtime\Error\DefaultErrorStrategy;
use Antlr\Antlr4\Runtime\Error\Exceptions\RecognitionException;
use Antlr\Antlr4\Runtime\Parser;
use Antlr\Antlr4\Runtime\Token;

class GolampiErrorStrategy extends DefaultErrorStrategy
{
    // tokens que inician una sentencia o declaracion valida
    private const VAR      = 1;
    private const CONST    = 2;
    private const FUNC     = 3;
    private const RETURN   = 4;
    private const IF       = 5;
    private const FOR      = 7;
    private const SWITCH   = 8;
    private const BREAK    = 11;
    private const CONTINUE = 12;

    // tipos primitivos
    private const INT32       = 13;
    private const FLOAT32     = 14;
    private const BOOL_TYPE   = 15;
    private const RUNE_TYPE   = 16;
    private const STRING_TYPE = 17;

    // literales
    private const BOOL_LIT   = 18;
    private const NIL        = 19;
    private const FLOAT_LIT  = 53;
    private const INT_LIT    = 54;
    private const RUNE_LIT   = 55;
    private const STRING_LIT = 56;

    // ID = 57
    private const ID     = 57;

    // RBRACE siempre es punto de sincronizacion seguro
    private const RBRACE = 46;

    // NEWLINE canal HIDDEN, LA(1) nunca lo devuelve; solo para documentacion
    private const NEWLINE = 59;

    // conjunto completo de tokens donde se puede reanudar el parse
    private const STMT_STARTERS = [
        self::VAR, self::CONST, self::FUNC, self::RETURN,
        self::IF, self::FOR, self::SWITCH,
        self::BREAK, self::CONTINUE,
        self::RBRACE,
        self::ID,
        self::INT32, self::FLOAT32, self::BOOL_TYPE, self::RUNE_TYPE, self::STRING_TYPE,
        self::BOOL_LIT, self::NIL,
        self::INT_LIT, self::FLOAT_LIT, self::RUNE_LIT, self::STRING_LIT,
    ];

    // sync: no generar errores nuevos si ya estamos recuperando
    public function sync(Parser $recognizer): void
    {
        if ($this->inErrorRecoveryMode($recognizer)) {
            // Ya estamos recuperando; no generar nuevos errores de sincronización.
            return;
        }
        parent::sync($recognizer);
    }

    // reportError / reportMissingToken: usar token previo cuando el ofensivo ya esta en otra linea
    public function reportError(Parser $recognizer, RecognitionException $e): void
    {
        if ($this->inErrorRecoveryMode($recognizer)) {
            return;
        }

        $this->beginErrorCondition($recognizer);

        $offendingToken = $e->getOffendingToken();
        $prevToken      = $recognizer->getInputStream()->LT(-1);

        // si el token ofensivo ya es inicio de otra instruccion, reatribuir al previo
        if (
            $offendingToken !== null
            && $prevToken    !== null
            && $offendingToken->getLine() > $prevToken->getLine()
            && in_array($offendingToken->getType(), self::STMT_STARTERS, true)
        ) {
            // instruccion incompleta: reportar en el token previo (fin de la instruccion rota)
            $msg = "incomplete statement at " . $this->getTokenErrorDisplay($prevToken);
            $recognizer->notifyErrorListeners($msg, $prevToken, $e);
        } else {
            parent::reportError($recognizer, $e);
        }
    }

    // reportMissingToken: misma logica, usando token previo cuando ya cambiamos de linea
    protected function reportMissingToken(Parser $recognizer): void
    {
        if ($this->inErrorRecoveryMode($recognizer)) {
            return;
        }

        $this->beginErrorCondition($recognizer);

        $currentToken = $recognizer->getCurrentToken();
        $prevToken    = $recognizer->getInputStream()->LT(-1);

        $offendingToken = $currentToken;
        // si ya cambiamos de linea, el error real esta en el token previo
        if (
            $prevToken !== null
            && $currentToken !== null
            && $currentToken->getLine() > $prevToken->getLine()
            && in_array($currentToken->getType(), self::STMT_STARTERS, true)
        ) {
            $offendingToken = $prevToken;
        }

        // usar toStringVocabulary (toString() no existe en el runtime PHP)
        try {
            $expected    = $this->getExpectedTokens($recognizer);
            $expectedStr = $expected->toStringVocabulary($recognizer->getVocabulary());
        } catch (\Throwable $ex) {
            $expectedStr = 'una expresión válida';
        }

        $msg = 'missing ' . $expectedStr . ' at ' . $this->getTokenErrorDisplay($offendingToken);

        $recognizer->notifyErrorListeners($msg, $offendingToken, null);
    }

    // singleTokenDeletion: no borrar tokens que inician sentencias
    protected function singleTokenDeletion(Parser $recognizer): ?Token
    {
        $currentType = $recognizer->getInputStream()->LA(1);

        if (in_array($currentType, self::STMT_STARTERS, true)) {
            // no borrar, dejar que recover() sincronice
            return null;
        }

        return parent::singleTokenDeletion($recognizer);
    }

    // recover: consumir hasta inicio de sentencia o cambio de linea
    public function recover(Parser $recognizer, RecognitionException $e): void
    {
        $stream    = $recognizer->getInputStream();
        $errorLine = $stream->LT(1) !== null ? $stream->LT(1)->getLine() : -1;

        while (true) {
            $ttype = $stream->LA(1);

            // parar en EOF
            if ($ttype === Token::EOF) {
                break;
            }

            // parar en cualquier inicio de sentencia
            if (in_array($ttype, self::STMT_STARTERS, true)) {
                break;
            }

            // sincronizacion por linea: si el siguiente token ya esta en otra linea, parar
            $currentToken = $stream->LT(1);
            if ($currentToken !== null && $errorLine > 0
                && $currentToken->getLine() > $errorLine
            ) {
                break;
            }

            $recognizer->consume();
        }

        $this->endErrorCondition($recognizer);
    }
}
