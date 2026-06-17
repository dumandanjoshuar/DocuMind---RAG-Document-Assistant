<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Trash2, Upload } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { destroy as documentsDestroy, index as documentsIndex, show as documentsShow } from '@/routes/documents';
import type { Document, Paginator } from '@/types';

defineProps<{
    documents: Paginator<Document>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Documents', href: documentsIndex() }],
    },
});

const fileInput = ref<HTMLInputElement | null>(null);
const form = useForm({ file: null as File | null });
const deleteTarget = ref<Document | null>(null);
const deleting = ref(false);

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

function confirmDelete(doc: Document) {
    deleteTarget.value = doc;
}

function executeDelete() {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(documentsDestroy(deleteTarget.value.id), {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}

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
            </CardHeader>
            <CardContent>
                <form @submit.prevent="submit" class="flex flex-col gap-3">
                    <!-- Upload zone -->
                    <label
                        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-input bg-muted/30 px-6 py-10 text-center transition-colors hover:bg-muted/60"
                        :class="{ 'border-primary': form.file }"
                    >
                        <Upload class="h-8 w-8 text-muted-foreground" />
                        <span class="text-sm font-medium text-foreground">
                            {{ form.file ? form.file.name : 'Click to upload or drag and drop' }}
                        </span>
                        <span class="text-xs text-muted-foreground">TXT or PDF · max 10 MB</span>
                        <input
                            ref="fileInput"
                            type="file"
                            accept=".txt,.pdf"
                            class="sr-only"
                            @change="onFileChange"
                        />
                    </label>
                    <InputError :message="form.errors.file" />
                    <div class="flex justify-end">
                        <Button type="submit" :disabled="form.processing || !form.file">
                            {{ form.processing ? 'Uploading…' : 'Upload' }}
                        </Button>
                    </div>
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
                    No documents yet. Upload a TXT or PDF file to get started.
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
                                <th class="px-6 py-3"></th>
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
                                    <div
                                        v-if="doc.error_message && doc.status === 'failed'"
                                        class="mt-0.5 max-w-xs truncate text-xs text-destructive"
                                        :title="doc.error_message"
                                    >
                                        {{ doc.error_message }}
                                    </div>
                                </td>
                                <td class="px-6 py-3 text-muted-foreground">{{ formatBytes(doc.size) }}</td>
                                <td class="px-6 py-3">
                                    <Badge :variant="statusVariants[doc.status]" class="capitalize">
                                        {{ doc.status }}
                                    </Badge>
                                </td>
                                <td class="px-6 py-3 text-muted-foreground">{{ doc.chunk_count ?? '—' }}</td>
                                <td class="px-6 py-3 text-muted-foreground">{{ formatDate(doc.created_at) }}</td>
                                <td class="px-6 py-3">
                                    <button
                                        type="button"
                                        class="rounded p-1 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                        title="Delete document"
                                        @click="confirmDelete(doc)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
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

    <!-- Delete confirmation dialog -->
    <Dialog :open="deleteTarget !== null" @update:open="(open) => { if (!open) deleteTarget = null; }">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Delete document?</DialogTitle>
                <DialogDescription>
                    <strong>{{ deleteTarget?.title }}</strong> will be permanently removed along with all its extracted chunks. This cannot be undone.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <DialogClose as-child>
                    <Button variant="outline" :disabled="deleting">Cancel</Button>
                </DialogClose>
                <Button variant="destructive" :disabled="deleting" @click="executeDelete">
                    {{ deleting ? 'Deleting…' : 'Delete' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
