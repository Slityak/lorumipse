<?php

declare(strict_types=1);

namespace Domain\LanguageModel\Services;

/**
 * Morphology Engine - Magyar morfológia
 *
 * Portolva a basic_morphology.py és részben takdav_morphology.py-ból
 *
 * MEGJEGYZÉS: Ez egy egyszerűsített verzió. A teljes scratch.py morfológiai
 * motor portolása későbbre marad, mert ~56KB kód.
 * Most csak az accusativus (tárgyeset) szabályokat implementáljuk.
 */
final class MorphologyEngine
{
    private const ADD = 0;
    private const DELETE_MATCH = 1;

    /**
     * Tárgyeset szabályok (accusativus)
     * [pattern, suffix, operation]
     */
    private const ACC_RULES = [
        ['a', 'át', self::DELETE_MATCH],
        ['e', 'ét', self::DELETE_MATCH],
        ['o', 'ót', self::DELETE_MATCH],
        ['[aáoóuú][^eéö]*(b|c|cs|d|f|g|gy|h|k|m|p|t|ty|v|x)', 'ot', self::ADD],
        ['[öőüű][^aáeéiíoóuú]*(b|c|cs|d|f|g|gy|h|k|m|p|t|ty|v|x)', 'öt', self::ADD],
        ['(b|c|cs|d|f|g|gy|h|k|m|p|t|ty|v|x)', 'et', self::ADD],
        ['', 't', self::ADD],
    ];

    /**
     * Toldalék hozzáadása szóhoz
     *
     * @param string $stem Szótő
     * @param string $ana Morfológiai elemzés (pl. "NOUN<CAS<ACC>>")
     */
    public function affix(string $stem, string $ana): string
    {
        // Accusativus eset
        if (str_contains($ana, '<CAS<ACC>>')) {
            return $this->applyAccRules($stem);
        }

        // Egyéb esetek - egyelőre csak visszaadjuk a szótőt
        // TODO: Implementálni a teljes morfológiai motort (scratch.py portolása)
        return $stem;
    }

    /**
     * Határozott vagy határozatlan névelő generálása
     *
     * Magyar szabály: "az" magánhangzó előtt, "a" mássalhangzó előtt
     */
    public function determiner(string $word): string
    {
        if (empty($word)) {
            return 'a';
        }

        $firstChar = mb_strtolower(mb_substr($word, 0, 1));

        // Magánhangzók (magyar ábécé szerint)
        if (preg_match('/^[aáeéiíoóöőuúüű]/', $firstChar)) {
            return 'az';
        }

        return 'a';
    }

    /**
     * Tárgyeset szabályok alkalmazása
     */
    private function applyAccRules(string $stem): string
    {
        foreach (self::ACC_RULES as [$pattern, $suffix, $operation]) {
            if (preg_match('/' . $pattern . '$/u', $stem, $matches, PREG_OFFSET_CAPTURE)) {
                if ($operation === self::DELETE_MATCH) {
                    return mb_substr($stem, 0, $matches[0][1]) . $suffix;
                } elseif ($operation === self::ADD) {
                    return $stem . $suffix;
                }
            }
        }

        return $stem . 't'; // fallback
    }
}
