<?php

declare(strict_types=1);

namespace Domain\LanguageModel\ValueObjects;

/**
 * Token Value Object - Egy szó a mondatban
 *
 * A Python kódban tuple-ként volt reprezentálva: (word, lemma, ana)
 * vagy későbbi fázisokban: (word, lemma, ana, no_space)
 *
 * - word: a szó felszíni alakja (pl. "házban")
 * - lemma: a szótő vagy eredeti alak (pl. "ház")
 * - analysis: morfológiai elemzés
 * - noSpace: szóközkezelés ("left", "right", null)
 */
final readonly class Token
{
    private function __construct(
        public string $word,
        public string $lemma,
        public Analysis $analysis,
        public ?string $noSpace = null,
    ) {
    }

    /**
     * Token létrehozása alapvető adatokból
     */
    public static function create(
        string $word,
        string $lemma,
        string|Analysis $analysis,
        ?string $noSpace = null
    ): self {
        $analysisObj = is_string($analysis)
            ? Analysis::fromString($analysis)
            : $analysis;

        return new self($word, $lemma, $analysisObj, $noSpace);
    }

    /**
     * Token létrehozása Python formátumú tömbből
     * Például: ["házban", "ház", "NOUN/INE"]
     */
    public static function fromArray(array $data): self
    {
        [$word, $lemma, $analysis] = $data;
        $noSpace = $data[3] ?? null;

        return self::create($word, $lemma, $analysis, $noSpace);
    }

    /**
     * Token egyszerű szöveg reprezentációja (csak a szó)
     */
    public function toString(): string
    {
        return $this->word;
    }

    /**
     * Teljes reprezentáció tömb formában (Python kompatibilis)
     */
    public function toArray(): array
    {
        $base = [
            $this->word,
            $this->lemma,
            $this->analysis->toString(),
        ];

        if ($this->noSpace !== null) {
            $base[] = $this->noSpace;
        }

        return $base;
    }

    /**
     * Token másolása új word értékkel
     */
    public function withWord(string $word): self
    {
        return new self($word, $this->lemma, $this->analysis, $this->noSpace);
    }

    /**
     * Token másolása új lemma értékkel
     */
    public function withLemma(string $lemma): self
    {
        return new self($this->word, $lemma, $this->analysis, $this->noSpace);
    }

    /**
     * Token másolása új noSpace értékkel
     */
    public function withNoSpace(?string $noSpace): self
    {
        return new self($this->word, $this->lemma, $this->analysis, $noSpace);
    }

    /**
     * Ellenőrzi, hogy ez tartalmas szó-e
     */
    public function isContentWord(): bool
    {
        return $this->analysis->isContentWord();
    }

    /**
     * Ellenőrzi, hogy ez névelő-e
     */
    public function isArticle(): bool
    {
        return $this->analysis->isArticle();
    }

    /**
     * Ellenőrzi, hogy ez írásje-e
     */
    public function isPunctuation(): bool
    {
        return $this->analysis->isPunctuation();
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
