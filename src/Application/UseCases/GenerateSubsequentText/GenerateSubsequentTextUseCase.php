<?php

declare(strict_types=1);

namespace Application\UseCases\GenerateSubsequentText;

use Domain\TextGeneration\TextGenerator;
use Application\DTOs\TextResponseDTO;

/**
 * Generate Subsequent Text Use Case
 *
 * További bekezdések generálása (init nélkül)
 */
final readonly class GenerateSubsequentTextUseCase
{
    public function __construct(
        private TextGenerator $textGenerator,
    ) {
    }

    public function execute(): TextResponseDTO
    {
        $sentences = $this->textGenerator->generateText(withInit: false);

        return TextResponseDTO::fromSentences($sentences);
    }
}
