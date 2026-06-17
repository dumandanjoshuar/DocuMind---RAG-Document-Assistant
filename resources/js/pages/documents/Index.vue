<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { index as documentsIndex, show as documentsShow } from '@/routes/documents';
import type { Document, Paginator } from '@/types';

defineProps<{
    documents: Paginator<Document>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Documents',
                href: documentsIndex(),
            },
        ],
    },
});

const fileInput = ref<HTMLInputElement | null>(null);
const form = useForm({ file: null as File | null });

function onFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    form.file = target.files?.[0] ?? null;
}

function submit() {
    form.post(documentsIndex(), {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}

const statusClasses: Record<string, string> = {
    pending: 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
    processing: 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400',
    completed: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
    failed: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
};

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
</script>

<template>
    <Head title="Documents" />

    <div class="flex flex-col gap-6 p-4">
        <!-- Upload card -->
        <Card>
            <CardHeader>
                <CardTitle>Upload Document</CardTitle>
                <CardDescription>TXT files only. Maximum 10 MB.</CardDescription>
            </CardHeader>
            <CardContent>
                <form @submit.prevent="submit" class="flex flex-col gap-3 sm:flex-row sm:items-start">
                    <div class="flex flex-1 flex-col gap-1">
                        <input
                            ref="fileInput"
                            type="file"
                            accept=".txt,text/plain"
                            class="block w-full cursor-pointer rounded-md border border-input bg-background px-3 py-2 text-sm file:mr-3 file:cursor-pointer file:rounded file:border-0 file:bg-primary file:px-3 file:py-1 file:text-sm file:font-medium file:text-primary-foreground"
                            @change="onFileChange"
                        />
                        <InputError :message="form.errors.file" />
                    </div>
                    <Button type="submit" :disabled="form.processing || !form.file">
                        {{ form.processing ? 'Uploading…' : 'Upload' }}
                    </Button>
                </form>
            </CardContent>
        </Card>

        <!-- Documents list -->
        <Card>
            <CardHeader>
                <CardTitle>Your Documents</CardTitle>
            </CardHeader>
            <CardContent class="p-0">
                <div v-if="documents.data.length === 0" class="px-6 py-10 text-center text-sm text-muted-foreground">
                    No documents yet. Upload a TXT file to get started.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-muted-foreground">
                                <th class="px-6 py-3 font-medium">Title</th>
                                <th class="px-6 py-3 font-medium">Size</th>
                                <th class="px-6 py-3 font-medium">Status</th>
                                <th class="px-6 py-3 font-medium">Chunks</th>
                                <th class="px-6 py-3 font-medium">Uploaded</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="doc in documents.data"
                                :key="doc.id"
                                class="border-b last:border-0 hover:bg-muted/50"
                            >
                                <td class="px-6 py-3">
                                    <Link
                                        :href="documentsShow(doc.id)"
                                        class="font-medium text-primary hover:underline"
                                    >
                                        {{ doc.title }}
                                    </Link>
                                    <div class="text-xs text-muted-foreground">{{ doc.original_filename }}</div>
                                </td>
                                <td class="px-6 py-3 text-muted-foreground">{{ formatBytes(doc.size) }}</td>
                                <td class="px-6 py-3">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                                        :class="statusClasses[doc.status]"
                                    >
                                        {{ doc.status }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-muted-foreground">
                                    {{ doc.chunk_count ?? '—' }}
                                </td>
                                <td class="px-6 py-3 text-muted-foreground">{{ formatDate(doc.created_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="documents.last_page > 1" class="flex items-center justify-end gap-1 px-6 py-3">
                    <template v-for="link in documents.links" :key="link.label">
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
