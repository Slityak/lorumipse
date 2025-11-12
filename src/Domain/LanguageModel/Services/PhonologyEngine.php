<?php

declare(strict_types=1);

namespace Domain\LanguageModel\Services;

/**
 * Phonology Engine - Magyar fonológia és szógenerálás
 *
 * Portolva a phonmodel.py-ból.
 *
 * Felelős:
 * - Magyar betűk felismerése (cs, sz, gy stb.)
 * - N-gram modell alapú szógenerálás
 * - Mássalhangzó-magánhangzó korlátok kezelése
 */
final class PhonologyEngine
{
    private const MIN_WORD_LENGTH = 4;
    private const MAX_WORD_LENGTH = 16;
    private const GENERATING_ATTEMPTS = 100;

    /** Magyar többjegyű mássalhangzók */
    public const COMPLEX_CONSONANTS = ['sz', 'cs', 'dz', 'dzs', 'gy', 'ly', 'ny', 'ty', 'zs'];

    /** Magyar egyjegyű mássalhangzók */
    public const SIMPLE_CONSONANTS = ['b', 'c', 'd', 'f', 'g', 'h', 'j', 'k', 'l', 'm', 'n', 'p', 'r', 's', 't', 'v', 'z'];

    /**
     * @param array<int, array{NGramGenerator, int, CVConstraint}> $submodels
     */
    public function __construct(
        private array $submodels = []
    ) {
    }

    /**
     * Modell létrehozása szófájlokból
     *
     * @param string[] $wordFiles
     */
    public static function createFromFiles(array $wordFiles): self
    {
        $submodels = [];

        foreach ($wordFiles as $file) {
            $words = self::readWords($file);
            $letterSequences = array_map(fn($word) => self::splitLetters($word), $words);
            $ngram = new NGramGenerator(3, $letterSequences);
            $constraint = new CVConstraint($words);

            $submodels[] = [$ngram, count($words), $constraint];
        }

        return new self($submodels);
    }

    /**
     * Szó generálása a fonológiai modellből
     */
    public function generateWord(): string
    {
        [$ngram, $weight, $cvConstraint] = $this->chooseSubmodel();

        // Generálunk több kandidátust és választunk egyet ami megfelel a feltételeknek
        $attempts = 0;

        foreach ($ngram->generateSequences(self::GENERATING_ATTEMPTS) as $letterSeq) {
            $length = count($letterSeq);

            if ($length >= self::MIN_WORD_LENGTH && $length <= self::MAX_WORD_LENGTH) {
                $word = implode('', $letterSeq);

                if ($cvConstraint->isValid($word)) {
                    return $word;
                }
            }

            $attempts++;
            if ($attempts >= self::GENERATING_ATTEMPTS) {
                break;
            }
        }

        throw new \RuntimeException('Could not generate a word within constraints');
    }

    /**
     * Magyar betűk felismerése szóban (cs, sz, gy stb.)
     *
     * @return string[]
     */
    public static function splitLetters(string $word): array
    {
        $letters = [];
        $i = 0;
        $len = mb_strlen($word);

        while ($i < $len) {
            $letter = self::identifyLetterAt($word, $i);
            $letters[] = $letter;
            $i += mb_strlen($letter);
        }

        return $letters;
    }

    /**
     * Betű azonosítása adott pozíción
     */
    private static function identifyLetterAt(string $string, int $pos): string
    {
        // Összetett mássalhangzók (cs, sz, gy stb.)
        foreach (self::COMPLEX_CONSONANTS as $complex) {
            $lengthened = self::lengthenLetter($complex);

            if (self::isLetterAt($string, $pos, $lengthened)) {
                return $lengthened;
            } elseif (self::isLetterAt($string, $pos, $complex)) {
                return $complex;
            }
        }

        // Egyszerű betűk és hosszú változataik
        $char = mb_substr($string, $pos, 1);
        $lengthened = self::lengthenLetter($char);

        if (self::isLetterAt($string, $pos, $lengthened)) {
            return $lengthened;
        }

        return $char;
    }

    /**
     * Betű megduplázása (kettőzés)
     * cs -> ssz, d -> dd stb.
     */
    private static function lengthenLetter(string $letter): string
    {
        if (in_array($letter, self::COMPLEX_CONSONANTS, true)) {
            return $letter[0] . $letter;
        }

        return $letter . $letter;
    }

    /**
     * Ellenőrzi, hogy adott betű adott pozíción van-e
     */
    private static function isLetterAt(string $string, int $pos, string $letter): bool
    {
        return mb_substr($string, $pos, mb_strlen($letter)) === $letter;
    }

    /**
     * Szavak olvasása fájlból
     *
     * @return string[]
     */
    private static function readWords(string $file): array
    {
        if (!file_exists($file)) {
            throw new \InvalidArgumentException("Word file not found: {$file}");
        }

        $content = file_get_contents($file);
        $lines = explode("\n", $content);

        return array_filter(
            array_map('trim', $lines),
            fn($line) => $line !== ''
        );
    }

    /**
     * Almodell választása súlyozás alapján
     *
     * @return array{NGramGenerator, int, CVConstraint}
     */
    private function chooseSubmodel(): array
    {
        $total = array_sum(array_column($this->submodels, 1));
        $r = mt_rand() / mt_getrandmax() * $total;
        $upto = 0;

        foreach ($this->submodels as $submodel) {
            $weight = $submodel[1];

            if ($upto + $weight >= $r) {
                return $submodel;
            }

            $upto += $weight;
        }

        // Fallback (sosem kellene ide eljutni)
        return $this->submodels[0];
    }
}

/**
 * CV Constraint - Mássalhangzó-Magánhangzó korlátok
 *
 * Ellenőrzi, hogy a generált szó megfelel-e a magyar fonológiai szabályoknak
 */
final class CVConstraint
{
    /** @var array<string, int> */
    private array $cSkelFreq = [];

    /**
     * @param string[] $wordSet
     */
    public function __construct(array $wordSet, private int $validityThreshold = 1)
    {
        foreach ($wordSet as $word) {
            $cSkel = $this->getCSkeletonization($word);
            $this->cSkelFreq[$cSkel] = ($this->cSkelFreq[$cSkel] ?? 0) + 1;
        }
    }

    /**
     * Ellenőrzi, hogy a szó megfelel-e a CV korlátoknak
     */
    public function isValid(string $word): bool
    {
        $cSkel = $this->getCSkeletonization($word);
        $freq = $this->cSkelFreq[$cSkel] ?? 0;

        return $freq >= $this->validityThreshold;
    }

    /**
     * C-skeleton: mássalhangzókat 'c'-vel helyettesíti, magánhangzókat megtartja
     * Példa: "kutya" -> "ccca"
     */
    private function getCSkeletonization(string $word): string
    {
        $letters = PhonologyEngine::splitLetters($word);

        return implode('', array_map(
            fn($letter) => $this->isConsonant($letter) ? 'c' : $letter,
            $letters
        ));
    }

    /**
     * Ellenőrzi, hogy mássalhangzó-e
     */
    private function isConsonant(string $letter): bool
    {
        return in_array($letter, array_merge(
            PhonologyEngine::COMPLEX_CONSONANTS,
            PhonologyEngine::SIMPLE_CONSONANTS
        ), true);
    }
}
