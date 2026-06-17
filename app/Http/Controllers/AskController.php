<?php

namespace App\Http\Controllers;

use App\Http\Requests\AskQuestionRequest;
use App\Services\RagAnswerService;
use Inertia\Inertia;
use Inertia\Response;

class AskController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Ask', [
            'question' => '',
            'answer'   => null,
            'sources'  => [],
            'error'    => null,
        ]);
    }

    public function answer(AskQuestionRequest $request, RagAnswerService $rag): Response
    {
        try {
            $result = $rag->answer($request->user(), $request->validated('question'));
        } catch (\RuntimeException $e) {
            return Inertia::render('Ask', [
                'question' => $request->validated('question'),
                'answer'   => null,
                'sources'  => [],
                'error'    => 'Could not reach the AI provider. Please try again later.',
            ]);
        }

        return Inertia::render('Ask', [
            'question' => $request->validated('question'),
            'answer'   => $result['answer'],
            'sources'  => $result['sources'],
            'error'    => null,
        ]);
    }
}
