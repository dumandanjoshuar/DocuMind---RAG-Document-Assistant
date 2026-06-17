<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Cpu } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { embeddings as embeddingsRoute, index as documentsIndex } from '@/routes/documents';
import type { Document, DocumentChunk, Paginator } from '@/types';

const props = defineProps<{
    document: Document;
    chunks: Paginator<DocumentChunk>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Documents',
                href: documentsIndex(),
            },
            {
                title: 'View Document',
            },
        ],
    },
});

const statusVariants: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    pending: 'secondary',
    processing: 'outline',
    completed: 'default',
    failed: 'destructive',
};

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

const embeddingForm = useForm({});

function generateEmbeddings() {
    embeddingForm.post(embeddingsRoute(props.document.id).url);
}

const chunkCount = props.document.chunk_count ?? 0;
const embeddedCount = props.document.embedded_count ?? 0;
const needsEmbeddings = props.document.status === 'completed' && chunkCount > 0 && embeddedCount < chunkCount;
</script>

<template>
    <Head :title="document.title" />

    <div class="flex flex-col gap-6 p-4">
        <!-- Document header -->
        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <CardTitle class="text-lg">{{ document.title }}</CardTitle>
                        <p class="mt-0.5 text-sm text-muted-foreground">{{ document.original_filename }}</p>
                    </div>
                    <Badge :variant="statusVariants[document.status]" class="capitalize">
                        {{ document.status }}
                    </Badge>
                </div>
            </CardHeader>
            <CardContent>
                <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-muted-foreground">Size</dt>
                        <dd class="font-medium">{{ formatBytes(document.size) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Chunks</dt>
                        <dd class="font-medium">{{ document.chunk_count ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Embeddings</dt>
                        <dd class="font-medium">
                            <span v-if="chunkCount === 0">—</span>
                            <span v-else-if="embeddedCount === chunkCount" class="text-green-600 dark:text-green-400">{{ embeddedCount }}/{{ chunkCount }}</span>
                            <span v-else class="text-yellow-600 dark:text-yellow-400">{{ embeddedCount }}/{{ chunkCount }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Uploaded</dt>
                        <dd class="font-medium">{{ formatDate(document.created_at) }}</dd>
                    </div>
                </dl>

                <div v-if="document.error_message" class="mt-4 rounded-md bg-destructive/10 p-3 text-sm text-destructive">
                    <span class="font-medium">Error:</span> {{ document.error_message }}
                </div>

                <!-- Embedding generation prompt -->
                <div v-if="needsEmbeddings" class="mt-4 flex items-center justify-between gap-4 rounded-md border border-yellow-200 bg-yellow-50 p-3 dark:border-yellow-900/50 dark:bg-yellow-950/30">
                    <div class="flex items-center gap-2 text-sm text-yellow-800 dark:text-yellow-300">
                        <Cpu class="size-4 shrink-0" />
                        <span>{{ embeddedCount }} of {{ chunkCount }} chunks have semantic embeddings. Generate them for better AI answers.</span>
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        :disabled="embeddingForm.processing"
                        class="shrink-0"
                        @click="generateEmbeddings"
                    >
                        {{ embeddingForm.processing ? 'Queuing…' : 'Generate Embeddings' }}
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Chunks -->
        <Card>
            <CardHeader>
                <CardTitle>Extracted Chunks</CardTitle>
            </CardHeader>
            <CardContent class="p-0">
                <div
                    v-if="document.status === 'pending' || document.status === 'processing'"
                    class="px-6 py-10 text-center text-sm text-muted-foreground"
                >
                    Document is still being processed. Refresh to check for updates.
                </div>

                <div
                    v-else-if="document.status === 'failed'"
                    class="px-6 py-10 text-center text-sm text-muted-foreground"
                >
                    Processing failed. No chunks were extracted.
                </div>

                <div v-else-if="chunks.data.length === 0" class="px-6 py-10 text-center text-sm text-muted-foreground">
                    No chunks found.
                </div>

                <div v-else class="divide-y">
                    <div
                        v-for="chunk in chunks.data"
                        :key="chunk.id"
                        class="flex flex-col gap-1 px-6 py-4"
                    >
                        <div class="flex items-center gap-2 text-xs text-muted-foreground">
                            <span class="font-mono">Chunk #{{ chunk.chunk_index + 1 }}</span>
                            <template v-if="chunk.page_number !== null">
                                <span>·</span>
                                <span>Page {{ chunk.page_number }}</span>
                            </template>
                            <span>·</span>
                            <span>{{ chunk.word_count }} words</span>
                        </div>
                        <p class="whitespace-pre-wrap text-sm leading-relaxed">{{ chunk.content }}</p>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="chunks.last_page > 1" class="flex items-center justify-end gap-1 px-6 py-3">
                    <template v-for="link in chunks.links" :key="link.label">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded px-3 py-1 text-sm"
                            :class="link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                            v-html="link.label"
                        />
                        <span v-else class="rounded px-3 py-1 text-sm text-muted-foreground" v-html="link.label" />
                    </template>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
