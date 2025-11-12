<?php

declare(strict_types=1);

namespace Infrastructure\Http\Controllers\Api;

use Application\UseCases\GenerateInitialText\GenerateInitialTextUseCase;
use Application\UseCases\GenerateSubsequentText\GenerateSubsequentTextUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * Text Generation API Controller
 *
 * Portolva a webapp/server.py-ból
 */
final class TextGenerationController extends Controller
{
    public function __construct(
        private GenerateInitialTextUseCase $generateInitialTextUseCase,
        private GenerateSubsequentTextUseCase $generateSubsequentTextUseCase,
    ) {
    }

    /**
     * GET /api/generate/init
     *
     * Inicializáló szöveg generálása ("Lórum ipse..." kezdéssel)
     */
    public function generateInit(): JsonResponse
    {
        $result = $this->generateInitialTextUseCase->execute();

        return response()->json(
            $result->toArray(),
            200,
            [
                'Content-Type' => 'application/json; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]
        );
    }

    /**
     * GET /api/generate
     *
     * További bekezdések generálása (init nélkül)
     */
    public function generate(): JsonResponse
    {
        $result = $this->generateSubsequentTextUseCase->execute();

        return response()->json(
            $result->toArray(),
            200,
            [
                'Content-Type' => 'application/json; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]
        );
    }
}
