<?php

declare(strict_types=1);

namespace Domain\LanguageModel\Contracts;

use Domain\LanguageModel\Entities\Sentence;

/**
 * Template Repository Interface
 *
 * Felelős a template mondatok betöltéséért és választásáért
 */
interface TemplateRepository
{
    /**
     * Véletlenszerű template file kiválasztása
     */
    public function getRandomTemplate(): string;

    /**
     * Inicializáló template lekérése
     */
    public function getInitTemplate(): string;

    /**
     * Template file-ból mondatok olvasása
     *
     * @return Sentence[]
     */
    public function readSentencesFromTemplate(string $templatePath): array;

    /**
     * Véletlenszerű inicializáló mondat kiválasztása
     */
    public function getRandomInitSentence(): Sentence;
}
