<?php

declare(strict_types=1);

namespace Domain\LanguageModel\ValueObjects;

/**
 * Part of Speech Enum - Magyar szófajok
 *
 * Ezek az értékek a Python kódból származnak, ahol a morfológiai
 * elemzés során használták őket (NOUN, VERB, ADJ stb.)
 */
enum PartOfSpeech: string
{
    case NOUN = 'NOUN';      // Főnév
    case VERB = 'VERB';      // Ige
    case ADJ = 'ADJ';        // Melléknév
    case ART = 'ART';        // Névelő
    case PUNCT = 'PUNCT';    // Írásjelek
    case PRON = 'PRON';      // Névmás
    case ADV = 'ADV';        // Határozószó
    case NUM = 'NUM';        // Számnevek
    case CONJ = 'CONJ';      // Kötőszó
    case DET = 'DET';        // Determináns
    case ADP = 'ADP';        // Adpozíció (elöljárószó, névutó)

    /**
     * Ellenőrzi, hogy ez egy tartalmas szó-e (content word)
     * A Python kód csak a NOUN, VERB, ADJ szófajokat generálta újra
     */
    public function isContentWord(): bool
    {
        return in_array($this, [
            self::NOUN,
            self::VERB,
            self::ADJ,
        ], true);
    }

    /**
     * Ellenőrzi, hogy ez névelő-e
     */
    public function isArticle(): bool
    {
        return $this === self::ART;
    }

    /**
     * Ellenőrzi, hogy ez írásje-e
     */
    public function isPunctuation(): bool
    {
        return $this === self::PUNCT;
    }
}
