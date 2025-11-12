<?php

declare(strict_types=1);

namespace Domain\LanguageModel\Entities;

use Domain\LanguageModel\ValueObjects\Token;

/**
 * Sentence Entity - Egy mondat Token-ekből
 *
 * A Python kódban list of tuples-ként volt: [(word, lemma, ana), ...]
 */
final class Sentence
{
    /** @var Token[] */
    private array $tokens;

    /**
     * @param Token[] $tokens
     */
    public function __construct(array $tokens = [])
    {
        $this->tokens = array_values($tokens);
    }

    /**
     * Mondat létrehozása Python formátumú tömb-ből
     * Például: [["Lórum", "Lórum", "NOUN"], ["ipse", "ipse", "NOUN"]]
     *
     * @param array[] $data
     */
    public static function fromArray(array $data): self
    {
        $tokens = array_map(
            fn(array $tokenData) => Token::fromArray($tokenData),
            $data
        );

        return new self($tokens);
    }

    /**
     * Token hozzáadása a mondathoz
     */
    public function addToken(Token $token): void
    {
        $this->tokens[] = $token;
    }

    /**
     * Token lekérése index alapján
     */
    public function getToken(int $index): ?Token
    {
        return $this->tokens[$index] ?? null;
    }

    /**
     * Összes token lekérése
     *
     * @return Token[]
     */
    public function getTokens(): array
    {
        return $this->tokens;
    }

    /**
     * Mondathossz (token-ek száma)
     */
    public function length(): int
    {
        return count($this->tokens);
    }

    /**
     * Üres-e a mondat
     */
    public function isEmpty(): bool
    {
        return empty($this->tokens);
    }

    /**
     * Első token lekérése
     */
    public function first(): ?Token
    {
        return $this->tokens[0] ?? null;
    }

    /**
     * Utolsó token lekérése
     */
    public function last(): ?Token
    {
        return $this->tokens[count($this->tokens) - 1] ?? null;
    }

    /**
     * Mondat részlete (slice)
     *
     * @return Token[]
     */
    public function slice(int $offset, ?int $length = null): array
    {
        return array_slice($this->tokens, $offset, $length);
    }

    /**
     * Részmondat létrehozása
     */
    public function subSentence(int $offset, ?int $length = null): self
    {
        return new self($this->slice($offset, $length));
    }

    /**
     * Tömb reprezentáció (Python kompatibilis)
     */
    public function toArray(): array
    {
        return array_map(
            fn(Token $token) => $token->toArray(),
            $this->tokens
        );
    }

    /**
     * Szöveges reprezentáció (egyszerű szóközzel elválasztva)
     * Figyelmeztetés: ez NEM veszi figyelembe a noSpace attribútumot!
     */
    public function toSimpleString(): string
    {
        return implode(' ', array_map(
            fn(Token $token) => $token->word,
            $this->tokens
        ));
    }

    /**
     * Iterálható a foreach-ben
     *
     * @return \Iterator<Token>
     */
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->tokens);
    }
}
