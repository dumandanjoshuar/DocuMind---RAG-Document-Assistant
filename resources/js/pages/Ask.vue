<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ask } from '@/routes';
import { answer as askAnswer } from '@/routes/ask';
import { show as documentsShow } from '@/routes/documents';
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
                        placeholder="Ask a question about your uploaded documents…"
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

        <!-- Error banner -->
        <div
            v-if="error"
            class="rounded-md border border-destructive/50 bg-destructive/10 px-4 py-3 text-sm text-destructive"
        >
            {{ error }}
        </div>

        <!-- Answer -->
        <template v-if="answer !== null">
            <Card>
                <CardHeader>
                    <CardTitle>Answer</CardTitle>
                </CardHeader>
                <CardContent>
                    <p
                        class="whitespace-pre-wrap text-sm leading-relaxed"
                        :class="answer === 'I could not find an answer in your uploaded documents.'
                            ? 'text-muted-foreground'
                            : ''"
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
                        class="rounded-md border bg-muted/30 p-3"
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
                        </div>
                        <p class="whitespace-pre-wrap text-sm leading-relaxed">{{ source.content }}</p>
                    </div>
                </CardContent>
            </Card>
        </template>

        <!-- Empty state -->
        <p v-else-if="!error" class="text-sm text-muted-foreground">
            Ask a question about your uploaded documents.
        </p>
    </div>
</template>
