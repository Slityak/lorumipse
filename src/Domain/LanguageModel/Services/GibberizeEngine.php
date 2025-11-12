<?php

declare(strict_types=1);

namespace Domain\LanguageModel\Services;

use Domain\LanguageModel\Entities\Sentence;
use Domain\LanguageModel\ValueObjects\Token;
use Domain\LanguageModel\ValueObjects\PartOfSpeech;

/**
 * Gibberize Engine - Halandzsa szöveggenerálás
 *
 * Portolva a gibberize.py-ból.
 *
 * Felelős:
 * - Template mondatok beolvasása
 * - Tartalmas szavak cseréje generált szavakra
 * - Névelők helyes generálása
 * - Szóközkezelés
 */
final class GibberizeEngine
{
    private const ARTICLE_SYMBOL = '#ART';
    private const LORUM_IPSE_TOKENS = [
        ['Lórum', 'Lórum', 'NOUN'],
        ['ipse', 'ipse', 'NOUN'],
    ];

    /** Megőrzött szavak - ezeket NEM generáljuk újra */
    private const KEPT_WORDS = [
        'van', 'ez', 'az', 'kell', 'ő', 'sok', 'mi', 'amely', 'én', 'tud', 'aki', 'lehet',
        'minden', 'ami', 'ki', 'olyan', 'ők', 'más', 'maga', 'mely', 'nincs', 'te', 'egyik',
        'ilyen', 'való', 'fog', 'saját', 'egyik', 'másik', 'bármely', 'bármi', 'bárki',
        'ugyanaz', 'akárki', 'akármi', 'valaki', 'valami', 'senki', 'semmi',
    ];

    /** Nem tartalmas főnevek */
    private const NON_CONTENT_NOUNS = [
        'ez', 'minden', 'az', 'aki', 'amely', 'ami', 'más', 'egyik', 'saját', 'másik',
        'mely', 'semmi', 'senki', 'bármely', 'bármi', 'bárki', 'ugyanaz', 'akárki',
        'akármi', 'valaki', 'valami', 'ő', 'ők',
    ];

    public function __construct(
        private PhonologyEngine $nounModel,
        private PhonologyEngine $adjModel,
        private PhonologyEngine $verbModel,
        private MorphologyEngine $morphology,
    ) {
    }

    /**
     * Mondat "gibberizálása" - tartalmas szavak cseréje generáltakra
     *
     * @param array<string, string> $vocabularyMap Lemma+POS -> generated stem mapping (konzisztencia miatt)
     */
    public function gibberizeSentence(Sentence $sentence, array &$vocabularyMap = []): Sentence
    {
        $generatedTokens = [];

        foreach ($sentence->getTokens() as $token) {
            $generatedToken = $this->generateWordFromToken(
                $token->word,
                $token->lemma,
                $token->analysis->toString(),
                $vocabularyMap
            );

            $generatedTokens[] = $generatedToken;
        }

        $sentenceWithTokens = new Sentence($generatedTokens);

        return $this->correctArticles($sentenceWithTokens);
    }

    /**
     * Inicializáló mondat gibberizálása ("Lórum ipse..." kezdéssel)
     */
    public function gibberizeInitSentence(Sentence $sentence): Sentence
    {
        $i = $this->findNomNpEnd($sentence);

        if ($i === null) {
            // Ha nincs NOUN, akkor az egész mondatot gibberizáljuk
            return $this->gibberizeSentence($sentence);
        }

        // A nominativus NP után lévő részt gibberizáljuk
        $afterNp = $sentence->subSentence($i + 1);
        $gibberized = $this->gibberizeSentence($afterNp);

        // "Lórum ipse" + gibberized rész
        $lorumIpseTokens = array_map(
            fn($data) => Token::fromArray($data),
            self::LORUM_IPSE_TOKENS
        );

        $allTokens = array_merge($lorumIpseTokens, $gibberized->getTokens());

        return new Sentence($allTokens);
    }

    /**
     * Első tartalmas NOUN pozíciójának megkeresése
     */
    private function findNomNpEnd(Sentence $sentence): ?int
    {
        foreach ($sentence->getTokens() as $i => $token) {
            if ($token->analysis->pos === PartOfSpeech::NOUN &&
                !in_array($token->lemma, self::NON_CONTENT_NOUNS, true)) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Token generálása / megtartása
     */
    private function generateWordFromToken(
        string $word,
        string $lemma,
        string $ana,
        array &$vocabularyMap
    ): Token {
        $analysis = \Domain\LanguageModel\ValueObjects\Analysis::fromString($ana);
        $pos = $analysis->pos;
        $infl = $analysis->inflection;

        // Tartalmas szó-e és NEM megőrzött szó?
        if ($pos->isContentWord() && !in_array($lemma, self::KEPT_WORDS, true)) {
            $mapKey = $lemma . '::' . $pos->value;

            // Már generáltuk ezt a lemmát?
            if (isset($vocabularyMap[$mapKey])) {
                $stem = $vocabularyMap[$mapKey];
                $genWord = $this->morphology->affix($stem, $pos->value . $infl);
            } else {
                [$stem, $genWord] = $this->generateWordWithAnalysis($pos, $infl);
                $vocabularyMap[$mapKey] = $stem;
            }

            return Token::create($genWord, $stem, $ana);
        }

        // Névelő esetén speciális jelölés
        if ($lemma === 'a' && $ana === 'ART') {
            return Token::create(self::ARTICLE_SYMBOL, self::ARTICLE_SYMBOL, $ana);
        }

        // Egyéb esetben megtartjuk az eredeti szót
        return Token::create($word, $lemma, $ana);
    }

    /**
     * Szó + toldalékok generálása
     *
     * @return array{string, string} [stem, inflected_word]
     */
    private function generateWordWithAnalysis(PartOfSpeech $pos, string $inflection): array
    {
        $stem = match ($pos) {
            PartOfSpeech::NOUN => $this->nounModel->generateWord(),
            PartOfSpeech::ADJ => $this->adjModel->generateWord(),
            PartOfSpeech::VERB => $this->verbModel->generateWord(),
            default => throw new \InvalidArgumentException("Cannot generate word for POS: {$pos->value}"),
        };

        $word = $this->morphology->affix($stem, $pos->value . $inflection);

        return [$stem, $word];
    }

    /**
     * Névelők javítása a következő szó alapján (a/az)
     */
    private function correctArticles(Sentence $sentence): Sentence
    {
        $tokens = $sentence->getTokens();
        $correctedTokens = [];

        for ($i = 0; $i < count($tokens); $i++) {
            $token = $tokens[$i];

            if ($token->word === self::ARTICLE_SYMBOL && isset($tokens[$i + 1])) {
                $nextWord = $tokens[$i + 1]->word;
                $correctArticle = $this->morphology->determiner($nextWord);
                $correctedTokens[] = $token->withWord($correctArticle);
            } else {
                $correctedTokens[] = $token;
            }
        }

        return new Sentence($correctedTokens);
    }

    /**
     * Szóközkezelés hozzáadása (idézőjelek, írásjelek stb.)
     */
    public function addSpacing(Sentence $sentence): Sentence
    {
        $tokens = $sentence->getTokens();
        $spacedTokens = [];
        $quoteOpen = false;

        foreach ($tokens as $token) {
            $resultWord = $token->word;
            $noSpace = null;

            if ($token->isPunctuation()) {
                $word = $token->word;

                // Bal oldalon nincs szóköz
                if (in_array($word, [':', ')', ']', '}'], true) ||
                    str_starts_with($word, '.') ||
                    str_starts_with($word, ',') ||
                    str_starts_with($word, '!') ||
                    str_starts_with($word, '?')) {
                    $noSpace = 'left';
                }
                // Jobb oldalon nincs szóköz
                elseif (in_array($word, ['(', '[', '{'], true)) {
                    $noSpace = 'right';
                }
                // Idézőjelek
                elseif ($word === '"') {
                    if ($quoteOpen) {
                        $noSpace = 'left';
                        $resultWord = "\u{201d}"; // "
                        $quoteOpen = false;
                    } else {
                        $noSpace = 'right';
                        $resultWord = "\u{201e}"; // „
                        $quoteOpen = true;
                    }
                }
                // HTML entitások
                elseif (in_array($word, ['&ldquo;', '&raquo;', '&bdquo;'], true)) {
                    $noSpace = 'right';
                } elseif (in_array($word, ['&rdquo;', '&laquo;'], true)) {
                    $noSpace = 'left';
                }
            }

            $spacedTokens[] = $token->withWord($resultWord)->withNoSpace($noSpace);
        }

        return new Sentence($spacedTokens);
    }

    /**
     * Mondat első betűjének nagybetűsítése
     */
    public function capitalizeSentence(Sentence $sentence): Sentence
    {
        $tokens = $sentence->getTokens();

        if (empty($tokens)) {
            return $sentence;
        }

        $firstToken = $tokens[0];
        $capitalizedWord = mb_strtoupper(mb_substr($firstToken->word, 0, 1)) .
                          mb_substr($firstToken->word, 1);

        $tokens[0] = $firstToken->withWord($capitalizedWord);

        return new Sentence($tokens);
    }
}
