<?php

declare(strict_types=1);

namespace Application\UseCases\GenerateInitialText;

use Domain\TextGeneration\TextGenerator;
use Application\DTOs\TextResponseDTO;

/**
 * Generate Initial Text Use Case
 *
 * Inicializáló szöveg generálása ("Lórum ipse..." kezdéssel)
 */
final readonly class GenerateInitialTextUseCase
{
    public function __construct(
        private TextGenerator $textGenerator,
    ) {
    }

    public function execute(): TextResponseDTO
    {
        $sentences = $this->textGenerator->generateText(withInit: true);

        return TextResponseDTO::fromSentences($sentences);
    }
}
