<?php

namespace App\Http\Controllers;

use App\Services\KeywordSearchService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __invoke(Request $request, KeywordSearchService $search): Response
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $query = trim((string) $request->input('q', ''));
        $results = $query !== '' ? $search->search($request->user(), $query) : [];

        return Inertia::render('Search', [
            'query' => $query,
            'results' => $results,
        ]);
    }
}
