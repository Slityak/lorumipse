<?php

declare(strict_types=1);

namespace Domain\LanguageModel\Services;

use Generator;

/**
 * N-Gram Generator Service
 *
 * Portolva a Python ngram.py-ból.
 * N-gram statisztikai modell token-ek generálásához.
 *
 * Az N-gram modell:
 * 1. Tanul egy korpuszból (sequences)
 * 2. Számolja az N-gram eloszlásokat
 * 3. Számol átmenet-valószínűséget
 * 4. Generál új szekvenciákat valószínűség alapján
 */
final class NGramGenerator
{
    private const SEPARATOR = '#';

    private int $ngramOrder;

    /** @var array<int, array<string, int>> N-gram distribution */
    private array $ngramDistr;

    /** @var array<int, array<string, array<string, float>>> Transition probabilities */
    private array $transProb;

    /**
     * @param int $n N-gram order (pl. 3 = trigram)
     * @param array[] $sequences Training sequences (list of lists)
     */
    public function __construct(int $n, array $sequences)
    {
        $this->ngramOrder = $n - 1;
        $this->ngramDistr = $this->calcNgramDistr($n, $sequences);
        $this->transProb = $this->calcTransProb($this->ngramDistr);
    }

    /**
     * Token generálása (PHP Generator)
     * Python yield megfelelője
     *
     * @return Generator<string>
     */
    public function generateToken(): Generator
    {
        $workHist = [self::SEPARATOR];

        while (true) {
            $histKey = $this->historyToKey($workHist);
            $token = $this->choose($this->transProb[count($workHist)][$histKey] ?? []);

            yield $token;

            if ($token === self::SEPARATOR) {
                $workHist = [self::SEPARATOR];
            } else {
                $workHist = $this->addToHistory($workHist, $token, $this->ngramOrder);
            }
        }
    }

    /**
     * Szekvenciák generálása
     *
     * @param int|null $nSequences Hány szekvenciát generáljon (null = végtelen)
     * @return Generator<array>
     */
    public function generateSequences(?int $nSequences = null): Generator
    {
        if ($nSequences === 0) {
            return;
        }

        $seq = [];
        $i = 0;

        foreach ($this->generateToken() as $sym) {
            if ($sym === self::SEPARATOR) {
                yield $seq;
                $seq = [];
                $i++;

                if ($nSequences !== null && $i === $nSequences) {
                    return;
                }
            } else {
                $seq[] = $sym;
            }
        }
    }

    /**
     * N-gram eloszlás számolása
     *
     * @param int $n N-gram order
     * @param array[] $sequences Training sequences
     * @return array<int, array<string, int>>
     */
    private function calcNgramDistr(int $n, array $sequences): array
    {
        $distrib = [];
        for ($order = 0; $order < $n; $order++) {
            $distrib[$order] = [];
        }

        foreach ($sequences as $seq) {
            $history = [];

            // separator special case: equals to number of sequences
            $sepKey = $this->historyToKey([self::SEPARATOR]);
            $distrib[0][$sepKey] = ($distrib[0][$sepKey] ?? 0) + 1;

            $fullSeq = array_merge([self::SEPARATOR], $seq, [self::SEPARATOR]);

            foreach ($fullSeq as $token) {
                for ($order = 0; $order <= count($history); $order++) {
                    if ($order === 0) {
                        $orderHistory = [];
                    } else {
                        $orderHistory = array_slice($history, -$order);
                    }

                    if ($order !== 0 || $token !== self::SEPARATOR) {
                        $key = $this->historyToKey(array_merge($orderHistory, [$token]));
                        $distrib[$order][$key] = ($distrib[$order][$key] ?? 0) + 1;
                    }
                }

                $history = $this->addToHistory($history, $token, $n - 1);
            }
        }

        return $distrib;
    }

    /**
     * Átmenet-valószínűség számolása
     *
     * @param array<int, array<string, int>> $distr
     * @return array<int, array<string, array<string, float>>>
     */
    private function calcTransProb(array $distr): array
    {
        $sepKey = $this->historyToKey([self::SEPARATOR]);
        $total = 0;

        foreach ($distr[0] as $ngram => $freq) {
            if ($ngram !== $sepKey) {
                $total += $freq;
            }
        }

        $transProb = [];

        foreach ($distr as $order => $orderDistr) {
            $orderTransDistr = [];

            foreach ($orderDistr as $ngramKey => $freq) {
                $ngram = $this->keyToHistory($ngramKey);
                $hist = array_slice($ngram, 0, -1);
                $item = $ngram[count($ngram) - 1];

                $histKey = $this->historyToKey($hist);

                if ($order === 0) {
                    $normFact = $total;
                } else {
                    $normFact = $distr[$order - 1][$histKey] ?? 1;
                }

                if (!isset($orderTransDistr[$histKey])) {
                    $orderTransDistr[$histKey] = [];
                }

                $orderTransDistr[$histKey][$item] = (float) $freq / $normFact;
            }

            $transProb[$order] = $orderTransDistr;
        }

        return $transProb;
    }

    /**
     * Új token hozzáadása a history-hoz (sliding window)
     */
    private function addToHistory(array $oldHistory, string $newToken, int $n): array
    {
        $history = array_merge($oldHistory, [$newToken]);
        return array_slice($history, -$n);
    }

    /**
     * Súlyozott véletlen választás az eloszlásból
     *
     * @param array<string, float> $distrib Token -> Probability map
     */
    private function choose(array $distrib): string
    {
        if (empty($distrib)) {
            return self::SEPARATOR;
        }

        $rnd = mt_rand() / mt_getrandmax();
        $cumulProb = 0.0;
        $lastToken = '';

        foreach ($distrib as $token => $prob) {
            $cumulProb += $prob;
            $lastToken = $token;

            if ($cumulProb > $rnd) {
                return $token;
            }
        }

        return $lastToken;
    }

    /**
     * History tömb konvertálása string key-é (Python tuple -> PHP string)
     */
    private function historyToKey(array $history): string
    {
        return json_encode($history);
    }

    /**
     * String key visszaalakítása history tömbbé
     */
    private function keyToHistory(string $key): array
    {
        return json_decode($key, true);
    }
}
