<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { AlertCircle, Bot, CheckCircle, Clock, Database, FileText, Search, Upload } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ask, dashboard, search } from '@/routes';
import { index as documentsIndex, show as documentsShow } from '@/routes/documents';
import type { DashboardStats } from '@/types/documents';

const props = defineProps<DashboardStats>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const statusVariants: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    pending: 'secondary',
    processing: 'outline',
    completed: 'default',
    failed: 'destructive',
};

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-6 p-4">
        <!-- Getting started hero (shown only when no documents exist yet) -->
        <Card v-if="props.total_documents === 0" class="border-primary/20 bg-primary/5">
            <CardContent class="flex flex-col items-center gap-4 py-12 text-center">
                <div class="rounded-full bg-primary/10 p-4">
                    <Bot class="h-8 w-8 text-primary" />
                </div>
                <div>
                    <h2 class="text-lg font-semibold">Welcome to DocuMind</h2>
                    <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                        Your private AI document assistant. Upload a TXT or PDF file to get started — then search or ask questions about your content.
                    </p>
                </div>
                <Link
                    :href="documentsIndex()"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-5 py-2 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                >
                    <Upload class="h-4 w-4" />
                    Upload your first document
                </Link>
            </CardContent>
        </Card>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-5">
            <Card>
                <CardContent class="flex items-center gap-3 pt-5">
                    <div class="rounded-lg bg-muted p-2">
                        <FileText class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <div>
                        <p class="text-2xl font-bold">{{ props.total_documents }}</p>
                        <p class="text-xs text-muted-foreground">Documents</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="flex items-center gap-3 pt-5">
                    <div class="rounded-lg bg-green-500/10 p-2">
                        <CheckCircle class="h-5 w-5 text-green-600 dark:text-green-400" />
                    </div>
                    <div>
                        <p class="text-2xl font-bold">{{ props.completed_count }}</p>
                        <p class="text-xs text-muted-foreground">Processed</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="flex items-center gap-3 pt-5">
                    <div class="rounded-lg bg-yellow-500/10 p-2">
                        <Clock class="h-5 w-5 text-yellow-600 dark:text-yellow-400" />
                    </div>
                    <div>
                        <p class="text-2xl font-bold">{{ props.processing_count }}</p>
                        <p class="text-xs text-muted-foreground">In Progress</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="flex items-center gap-3 pt-5">
                    <div class="rounded-lg bg-destructive/10 p-2">
                        <AlertCircle class="h-5 w-5 text-destructive" />
                    </div>
                    <div>
                        <p class="text-2xl font-bold">{{ props.failed_count }}</p>
                        <p class="text-xs text-muted-foreground">Failed</p>
                    </div>
                </CardContent>
            </Card>

            <Card class="col-span-2 sm:col-span-1">
                <CardContent class="flex items-center gap-3 pt-5">
                    <div class="rounded-lg bg-muted p-2">
                        <Database class="h-5 w-5 text-muted-foreground" />
                    </div>
                    <div>
                        <p class="text-2xl font-bold">{{ props.total_chunks }}</p>
                        <p class="text-xs text-muted-foreground">Chunks</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Quick Actions -->
        <div>
            <h2 class="mb-3 text-sm font-medium text-muted-foreground">Quick Actions</h2>
            <div class="grid gap-3 sm:grid-cols-3">
                <Link :href="documentsIndex()">
                    <Card class="cursor-pointer transition-colors hover:bg-muted/50">
                        <CardContent class="flex items-center gap-3 pt-5">
                            <div class="rounded-lg bg-primary/10 p-2">
                                <Upload class="h-5 w-5 text-primary" />
                            </div>
                            <div>
                                <p class="font-medium">Upload Document</p>
                                <p class="text-xs text-muted-foreground">Add TXT or PDF files</p>
                            </div>
                        </CardContent>
                    </Card>
                </Link>

                <Link :href="ask()">
                    <Card class="cursor-pointer transition-colors hover:bg-muted/50">
                        <CardContent class="flex items-center gap-3 pt-5">
                            <div class="rounded-lg bg-primary/10 p-2">
                                <Bot class="h-5 w-5 text-primary" />
                            </div>
                            <div>
                                <p class="font-medium">Ask a Question</p>
                                <p class="text-xs text-muted-foreground">Query your documents with AI</p>
                            </div>
                        </CardContent>
                    </Card>
                </Link>

                <Link :href="search()">
                    <Card class="cursor-pointer transition-colors hover:bg-muted/50">
                        <CardContent class="flex items-center gap-3 pt-5">
                            <div class="rounded-lg bg-primary/10 p-2">
                                <Search class="h-5 w-5 text-primary" />
                            </div>
                            <div>
                                <p class="font-medium">Search Documents</p>
                                <p class="text-xs text-muted-foreground">Find content by keyword</p>
                            </div>
                        </CardContent>
                    </Card>
                </Link>
            </div>
        </div>

        <!-- Recent Documents -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-base">Recent Documents</CardTitle>
                <Link :href="documentsIndex()" class="text-xs text-muted-foreground hover:text-foreground hover:underline">
                    View all
                </Link>
            </CardHeader>
            <CardContent class="p-0">
                <div v-if="props.recent_documents.length === 0" class="px-6 py-10 text-center text-sm text-muted-foreground">
                    No documents yet.
                    <Link :href="documentsIndex()" class="font-medium text-foreground hover:underline">Upload your first file.</Link>
                </div>
                <div v-else class="divide-y">
                    <div
                        v-for="doc in props.recent_documents"
                        :key="doc.id"
                        class="flex items-center justify-between gap-4 px-6 py-3"
                    >
                        <div class="min-w-0 flex-1">
                            <Link
                                :href="documentsShow(doc.id)"
                                class="block truncate text-sm font-medium hover:underline"
                            >
                                {{ doc.title }}
                            </Link>
                            <p class="truncate text-xs text-muted-foreground">{{ doc.original_filename }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3">
                            <Badge :variant="statusVariants[doc.status]" class="capitalize">
                                {{ doc.status }}
                            </Badge>
                            <span class="hidden text-xs text-muted-foreground sm:block">{{ formatDate(doc.created_at) }}</span>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
