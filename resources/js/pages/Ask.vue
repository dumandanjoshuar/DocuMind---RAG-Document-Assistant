<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { ask } from '@/routes';
import { answer as askAnswer } from '@/routes/ask';
import { index as documentsIndex, show as documentsShow } from '@/routes/documents';
import type { SearchResult } from '@/types';

const props = defineProps<{
    question: string;
    answer: string | null;
    sources: SearchResult[];
    error: string | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ask', href: ask() }],
    },
});

const form = useForm({
    question: props.question,
});

function submit() {
    form.post(askAnswer());
}

const NO_ANSWER = 'I could not find an answer in your uploaded documents.';
</script>

<template>
    <Head title="Ask" />

    <div class="flex flex-col gap-6 p-4">
        <!-- Question form -->
        <Card>
            <CardHeader>
                <CardTitle>Ask a Question</CardTitle>
            </CardHeader>
            <CardContent>
                <form @submit.prevent="submit" class="flex gap-2">
                    <input
                        v-model="form.question"
                        type="text"
                        placeholder="Ask anything about your uploaded documents…"
                        maxlength="255"
                        class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        :class="{ 'border-destructive': form.errors.question }"
                    />
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Asking…' : 'Ask' }}
                    </Button>
                </form>
                <p v-if="form.errors.question" class="mt-1 text-sm text-destructive">
                    {{ form.errors.question }}
                </p>
            </CardContent>
        </Card>

        <!-- Loading skeleton -->
        <template v-if="form.processing">
            <Card>
                <CardHeader>
                    <CardTitle>Answer</CardTitle>
                </CardHeader>
                <CardContent class="flex flex-col gap-2">
                    <Skeleton class="h-4 w-full" />
                    <Skeleton class="h-4 w-4/5" />
                    <Skeleton class="h-4 w-3/5" />
                </CardContent>
            </Card>
        </template>

        <!-- Error banner -->
        <div
            v-else-if="error"
            class="rounded-md border border-destructive/50 bg-destructive/10 px-4 py-3 text-sm text-destructive"
        >
            {{ error }}
        </div>

        <!-- Answer -->
        <template v-else-if="answer !== null">
            <Card>
                <CardHeader>
                    <CardTitle>Answer</CardTitle>
                </CardHeader>
                <CardContent>
                    <p
                        class="whitespace-pre-wrap text-base leading-relaxed"
                        :class="answer === NO_ANSWER ? 'text-muted-foreground' : ''"
                    >
                        {{ answer }}
                    </p>
                </CardContent>
            </Card>

            <!-- Sources -->
            <Card v-if="sources.length > 0">
                <CardHeader>
                    <CardTitle class="text-base">
                        Sources
                        <span class="ml-1 text-sm font-normal text-muted-foreground">
                            ({{ sources.length }} chunk{{ sources.length === 1 ? '' : 's' }} used)
                        </span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="flex flex-col gap-3">
                    <div
                        v-for="source in sources"
                        :key="source.chunk_id"
                        class="rounded-md border-l-2 border-primary bg-muted/30 p-3 pl-4"
                    >
                        <div class="mb-1.5 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                            <Link
                                :href="documentsShow(source.document_id)"
                                class="font-semibold text-foreground hover:underline"
                            >
                                {{ source.document_title }}
                            </Link>
                            <span>·</span>
                            <span>{{ source.document_filename }}</span>
                            <span>·</span>
                            <span>Chunk #{{ source.chunk_index + 1 }}</span>
                            <template v-if="source.page_number !== null">
                                <span>·</span>
                                <span>Page {{ source.page_number }}</span>
                            </template>
                        </div>
                        <p class="whitespace-pre-wrap text-sm leading-relaxed">{{ source.content }}</p>
                    </div>
                </CardContent>
            </Card>
        </template>

        <!-- Empty state -->
        <template v-else>
            <Card class="border-dashed">
                <CardContent class="flex flex-col items-center gap-2 py-10 text-center">
                    <p class="text-sm font-medium text-muted-foreground">Ask a question to get started.</p>
                    <p class="text-xs text-muted-foreground">
                        No documents yet?
                        <Link :href="documentsIndex()" class="font-medium text-foreground hover:underline">
                            Upload a TXT or PDF file first.
                        </Link>
                    </p>
                </CardContent>
            </Card>
        </template>
    </div>
</template>
