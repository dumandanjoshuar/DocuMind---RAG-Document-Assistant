<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { search } from '@/routes';
import { show as documentsShow } from '@/routes/documents';
import type { SearchResult } from '@/types';

const props = defineProps<{
    query: string;
    results: SearchResult[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Search', href: search() }],
    },
});

const searchQuery = ref(props.query);
const loading = ref(false);

function submit() {
    loading.value = true;
    router.get(
        search(),
        { q: searchQuery.value },
        {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => { loading.value = false; },
        },
    );
}

function escapeRegex(str: string): string {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function escapeHtml(str: string): string {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function highlight(text: string, query: string): string {
    const safe = escapeHtml(text);
    const terms = query.trim().split(/\s+/).filter(Boolean);
    if (!terms.length) return safe;
    const pattern = new RegExp(`(${terms.map(escapeRegex).join('|')})`, 'gi');
    return safe.replace(pattern, '<mark class="bg-yellow-200 dark:bg-yellow-800 rounded-sm px-0.5">$1</mark>');
}
</script>

<template>
    <Head title="Search" />

    <div class="flex flex-col gap-6 p-4">
        <!-- Search bar -->
        <Card>
            <CardHeader>
                <CardTitle>Search Documents</CardTitle>
            </CardHeader>
            <CardContent>
                <form @submit.prevent="submit" class="flex gap-2">
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Type keywords to search your documents…"
                        maxlength="255"
                        class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                    />
                    <Button type="submit" :disabled="loading">
                        {{ loading ? 'Searching…' : 'Search' }}
                    </Button>
                </form>
            </CardContent>
        </Card>

        <!-- Results -->
        <div v-if="query !== ''">
            <!-- No results -->
            <p v-if="results.length === 0" class="text-sm text-muted-foreground">
                No chunks matched <strong>"{{ query }}"</strong>. Try different keywords.
            </p>

            <template v-else>
                <p class="mb-3 text-sm text-muted-foreground">
                    {{ results.length }} result{{ results.length === 1 ? '' : 's' }} for
                    <strong>"{{ query }}"</strong>
                </p>

                <div class="flex flex-col gap-3">
                    <Card v-for="result in results" :key="result.chunk_id">
                        <CardContent class="pt-4">
                            <!-- Result header -->
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-sm">
                                    <Link
                                        :href="documentsShow(result.document_id)"
                                        class="font-semibold text-primary hover:underline"
                                    >
                                        {{ result.document_title }}
                                    </Link>
                                    <span class="text-muted-foreground">·</span>
                                    <span class="text-muted-foreground">{{ result.document_filename }}</span>
                                    <span class="text-muted-foreground">·</span>
                                    <span class="text-muted-foreground">Chunk #{{ result.chunk_index + 1 }}</span>
                                </div>
                                <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs text-muted-foreground">
                                    score {{ result.score.toFixed(4) }}
                                </span>
                            </div>

                            <!-- Chunk content with highlights -->
                            <p
                                class="whitespace-pre-wrap text-sm leading-relaxed"
                                v-html="highlight(result.content, query)"
                            />
                        </CardContent>
                    </Card>
                </div>
            </template>
        </div>

        <!-- Empty state (no query yet) -->
        <p v-else class="text-sm text-muted-foreground">
            Enter a query above to search your documents.
        </p>
    </div>
</template>
