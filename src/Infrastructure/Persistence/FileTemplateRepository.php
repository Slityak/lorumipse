<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Domain\LanguageModel\Contracts\TemplateRepository;
use Domain\LanguageModel\Entities\Sentence;

/**
 * File-based Template Repository
 *
 * Template mondatokat fájlból olvas be
 * Python generate.py TEXT_TEMPLATE_DIR portolása
 */
final class FileTemplateRepository implements TemplateRepository
{
    private const INIT_TEMPLATE_FILENAME = 'init.txt';

    /** @var string[] */
    private array $templateFiles = [];

    private string $initTemplatePath;

    public function __construct(
        private string $templateDir,
    ) {
        if (!is_dir($templateDir)) {
            throw new \InvalidArgumentException("Template directory not found: {$templateDir}");
        }

        $this->initTemplatePath = $templateDir . '/' . self::INIT_TEMPLATE_FILENAME;
        $this->loadTemplateFiles();
    }

    public function getRandomTemplate(): string
    {
        if (empty($this->templateFiles)) {
            throw new \RuntimeException('No template files available');
        }

        return $this->templateFiles[array_rand($this->templateFiles)];
    }

    public function getInitTemplate(): string
    {
        return $this->initTemplatePath;
    }

    public function readSentencesFromTemplate(string $templatePath): array
    {
        if (!file_exists($templatePath)) {
            throw new \InvalidArgumentException("Template file not found: {$templatePath}");
        }

        $content = file_get_contents($templatePath);
        $lines = explode("\n", $content);

        return $this->parseSentences($lines);
    }

    public function getRandomInitSentence(): Sentence
    {
        $sentences = $this->readSentencesFromTemplate($this->initTemplatePath);

        if (empty($sentences)) {
            throw new \RuntimeException('No init sentences available');
        }

        // Reservoir sampling - Python random.random() < 1/float(i+1) portolása
        $chosenSentence = null;

        foreach ($sentences as $i => $sentence) {
            if ($chosenSentence === null) {
                $chosenSentence = $sentence;
            } elseif (mt_rand() / mt_getrandmax() < 1 / ($i + 1)) {
                $chosenSentence = $sentence;
            }
        }

        return $chosenSentence;
    }

    /**
     * Template fájlok betöltése
     */
    private function loadTemplateFiles(): void
    {
        $files = scandir($this->templateDir);

        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === self::INIT_TEMPLATE_FILENAME) {
                continue;
            }

            $fullPath = $this->templateDir . '/' . $file;

            if (is_file($fullPath)) {
                $this->templateFiles[] = $fullPath;
            }
        }
    }

    /**
     * Mondatok parse-olása a Python formátumból
     *
     * Formátum:
     * # 123
     * word<TAB>lemma<TAB>analysis
     * word<TAB>lemma<TAB>analysis
     * # 124
     * ...
     *
     * @param string[] $lines
     * @return Sentence[]
     */
    private function parseSentences(array $lines): array
    {
        $sentences = [];
        $currentTokens = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if (empty($line)) {
                continue;
            }

            // Mondathatároló sor (pl. "# 123")
            if (preg_match('/^#\s+\d+$/', $line)) {
                if (!empty($currentTokens)) {
                    $sentences[] = Sentence::fromArray($currentTokens);
                    $currentTokens = [];
                }
                continue;
            }

            // Token sor: word<TAB>lemma<TAB>analysis
            $fields = explode("\t", $line);

            if (count($fields) === 3) {
                $currentTokens[] = $fields;
            }
        }

        // Utolsó mondat hozzáadása
        if (!empty($currentTokens)) {
            $sentences[] = Sentence::fromArray($currentTokens);
        }

        return $sentences;
    }
}
