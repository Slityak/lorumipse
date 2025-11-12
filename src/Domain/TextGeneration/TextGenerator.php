<?php

declare(strict_types=1);

namespace Domain\TextGeneration;

use Domain\LanguageModel\Contracts\TemplateRepository;
use Domain\LanguageModel\Services\GibberizeEngine;
use Domain\LanguageModel\Entities\Sentence;

/**
 * Text Generator - Fő Domain Service
 *
 * Portolva a generate.py-ból
 *
 * Felelős az egész szöveggenerálási folyamatért:
 * - Template választás
 * - Gibberizálás
 * - Formázás (nagybetű, szóközök)
 */
final class TextGenerator
{
    public function __construct(
        private TemplateRepository $templateRepository,
        private GibberizeEngine $gibberizeEngine,
    ) {
    }

    /**
     * Szöveg generálása
     *
     * @param bool $withInit "Lórum ipse..." kezdéssel
     * @return Sentence[]
     */
    public function generateText(bool $withInit = false): array
    {
        $sentences = [];

        // Init mondat ha kell
        if ($withInit) {
            $initSentence = $this->generateInitSentence();
            $sentences[] = $initSentence;
        }

        // Random template gibberizálása
        $generatedSentences = $this->gibberizeRandomTemplate();
        $sentences = array_merge($sentences, $generatedSentences);

        return $sentences;
    }

    /**
     * Inicializáló mondat generálása
     */
    private function generateInitSentence(): Sentence
    {
        $initSentence = $this->templateRepository->getRandomInitSentence();
        $gibberized = $this->gibberizeEngine->gibberizeInitSentence($initSentence);
        $formatted = $this->formatSentence($gibberized);

        return $formatted;
    }

    /**
     * Random template gibberizálása
     *
     * @return Sentence[]
     */
    private function gibberizeRandomTemplate(): array
    {
        $templatePath = $this->templateRepository->getRandomTemplate();
        $sentences = $this->templateRepository->readSentencesFromTemplate($templatePath);

        $vocabularyMap = [];
        $generatedSentences = [];

        foreach ($sentences as $sentence) {
            $gibberized = $this->gibberizeEngine->gibberizeSentence($sentence, $vocabularyMap);
            $formatted = $this->formatSentence($gibberized);
            $generatedSentences[] = $formatted;
        }

        return $generatedSentences;
    }

    /**
     * Mondat formázása (nagybetű + szóközök)
     */
    private function formatSentence(Sentence $sentence): Sentence
    {
        $capitalized = $this->gibberizeEngine->capitalizeSentence($sentence);
        $spaced = $this->gibberizeEngine->addSpacing($capitalized);

        return $spaced;
    }
}
