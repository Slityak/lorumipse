<?php

declare(strict_types=1);

namespace Domain\LanguageModel\ValueObjects;

use InvalidArgumentException;

final readonly class Analysis
{
    private function __construct(
        public PartOfSpeech $pos,
        public string $inflection,
    ) {}

    public static function fromString(string $analysis): self
    {
        if (!preg_match('/(^|.*\/)([A-Z]+)([^\/]*)$/', $analysis, $matches)) {
            throw new InvalidArgumentException("Invalid analysis format: " . $analysis);
        }

        $posString = $matches[2];
        $inflection = $matches[3] ?? '';

        $pos = PartOfSpeech::tryFrom($posString);

        if ($pos === null) {
            throw new InvalidArgumentException("Unknown part of speech: " . $posString);
        }

        return new self($pos, $inflection);
    }

    public static function simple(PartOfSpeech $pos): self
    {
        return new self($pos, '');
    }

    public function toString(): string
    {
        return $this->pos->value . $this->inflection;
    }

    public function isContentWord(): bool
    {
        return $this->pos->isContentWord();
    }

    public function isArticle(): bool
    {
        return $this->pos->isArticle();
    }

    public function isPunctuation(): bool
    {
        return $this->pos->isPunctuation();
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
