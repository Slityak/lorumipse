<?php

declare(strict_types=1);

namespace Application\DTOs;

use Domain\LanguageModel\Entities\Sentence;
use Domain\LanguageModel\ValueObjects\Token;

/**
 * Text Response DTO
 *
 * Formázott szöveget ad vissza JSON-ként
 * Python kompatibilis formátum: [[word, lemma, ana, noSpace], ...]
 */
final readonly class TextResponseDTO
{
    /**
     * @param Sentence[] $sentences
     */
    private function __construct(
        private array $sentences,
    ) {
    }

    /**
     * @param Sentence[] $sentences
     */
    public static function fromSentences(array $sentences): self
    {
        return new self($sentences);
    }

    /**
     * JSON reprezentáció (Python kompatibilis)
     *
     * Formátum: [
     *   [
     *     ["Lórum", "Lórum", "NOUN", null],
     *     ["ipse", "ipse", "NOUN", null],
     *     ...
     *   ],
     *   [...]
     * ]
     */
    public function toArray(): array
    {
        return array_map(
            fn(Sentence $sentence) => array_map(
                fn(Token $token) => [
                    $token->word,
                    $token->lemma,
                    $token->analysis->toString(),
                    $token->noSpace,
                ],
                $sentence->getTokens()
            ),
            $this->sentences
        );
    }

    /**
     * JSON string
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE);
    }
}
