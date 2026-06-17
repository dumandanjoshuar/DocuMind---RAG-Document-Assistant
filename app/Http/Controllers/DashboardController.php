<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Models\DocumentChunk;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $stats = [
            'total_documents'  => $user->documents()->count(),
            'completed_count'  => $user->documents()->where('status', DocumentStatus::Completed)->count(),
            'processing_count' => $user->documents()->whereIn('status', [DocumentStatus::Pending->value, DocumentStatus::Processing->value])->count(),
            'failed_count'     => $user->documents()->where('status', DocumentStatus::Failed)->count(),
            'total_chunks'     => DocumentChunk::whereIn('document_id', $user->documents()->select('id'))->count(),
        ];

        $recent = $user->documents()
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($d) => [
                'id'                => $d->id,
                'title'             => $d->title,
                'original_filename' => $d->original_filename,
                'status'            => $d->status->value,
                'chunk_count'       => $d->chunk_count,
                'size'              => $d->size,
                'created_at'        => $d->created_at->toISOString(),
            ]);

        return Inertia::render('Dashboard', [
            ...$stats,
            'recent_documents' => $recent,
        ]);
    }
}
