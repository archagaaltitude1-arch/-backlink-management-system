<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateSampleBlogRequest;
use App\Services\ClaudeBlogGenerator;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class SampleBlogController extends Controller
{
    public function __construct(
        private ClaudeBlogGenerator $generator,
    ) {}

    public function generate(GenerateSampleBlogRequest $request): JsonResponse
    {
        set_time_limit(180);

        try {
            $article = $this->generator->generate($request->validated());

            return response()->json([
                'article' => $article,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => [
                    'generator' => [$exception->getMessage()],
                ],
            ], 422);
        }
    }
}
