<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Bot, FileSearch, FileText } from '@lucide/vue';
import { dashboard, login } from '@/routes';
import { register } from '@/routes';
</script>

<template>
    <Head title="DocuMind — Private AI Document Assistant" />

    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <!-- Nav -->
        <header class="border-b border-border/50">
            <div class="mx-auto flex h-14 max-w-5xl items-center justify-between px-6">
                <div class="flex items-center gap-2">
                    <div class="flex size-7 items-center justify-center rounded-md bg-primary text-primary-foreground">
                        <FileSearch class="size-4" />
                    </div>
                    <span class="font-semibold">DocuMind</span>
                </div>
                <nav class="flex items-center gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="rounded-md border border-border px-4 py-1.5 text-sm font-medium hover:bg-muted"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="rounded-md px-4 py-1.5 text-sm font-medium text-muted-foreground hover:text-foreground"
                        >
                            Sign in
                        </Link>
                        <Link
                            :href="register()"
                            class="rounded-md bg-primary px-4 py-1.5 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            Get started
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero -->
        <main class="flex flex-1 flex-col items-center justify-center px-6 py-20 text-center">
            <div class="mx-auto max-w-2xl">
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-border bg-muted/50 px-3 py-1 text-xs text-muted-foreground">
                    <span class="size-1.5 rounded-full bg-green-500"></span>
                    Runs entirely on your machine — no data leaves your device
                </div>

                <h1 class="mb-4 text-4xl font-bold tracking-tight sm:text-5xl">
                    Your private<br />
                    <span class="text-primary">AI document assistant</span>
                </h1>

                <p class="mb-8 text-lg text-muted-foreground">
                    Upload your documents, search through them instantly, and ask questions in plain English.
                    Powered by a local AI model — your files never leave your computer.
                </p>

                <div class="flex flex-wrap justify-center gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="rounded-md bg-primary px-6 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                    >
                        Go to Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            :href="register()"
                            class="rounded-md bg-primary px-6 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                        >
                            Get started free
                        </Link>
                        <Link
                            :href="login()"
                            class="rounded-md border border-border px-6 py-2.5 text-sm font-semibold hover:bg-muted"
                        >
                            Sign in
                        </Link>
                    </template>
                </div>
            </div>
        </main>

        <!-- Features -->
        <section class="border-t border-border/50 bg-muted/30 py-16">
            <div class="mx-auto max-w-4xl px-6">
                <h2 class="mb-10 text-center text-sm font-semibold uppercase tracking-widest text-muted-foreground">
                    How it works
                </h2>
                <div class="grid gap-8 sm:grid-cols-3">
                    <div class="flex flex-col items-start gap-3">
                        <div class="rounded-lg bg-primary/10 p-2.5">
                            <FileText class="size-5 text-primary" />
                        </div>
                        <h3 class="font-semibold">Upload documents</h3>
                        <p class="text-sm text-muted-foreground">
                            Add TXT or PDF files. DocuMind extracts and chunks the text automatically, ready for search and AI answers.
                        </p>
                    </div>

                    <div class="flex flex-col items-start gap-3">
                        <div class="rounded-lg bg-primary/10 p-2.5">
                            <FileSearch class="size-5 text-primary" />
                        </div>
                        <h3 class="font-semibold">Search instantly</h3>
                        <p class="text-sm text-muted-foreground">
                            Find any passage across all your documents with keyword search. Results show exactly which file and page the content came from.
                        </p>
                    </div>

                    <div class="flex flex-col items-start gap-3">
                        <div class="rounded-lg bg-primary/10 p-2.5">
                            <Bot class="size-5 text-primary" />
                        </div>
                        <h3 class="font-semibold">Ask questions</h3>
                        <p class="text-sm text-muted-foreground">
                            Ask anything in natural language. The AI answers using only your documents and cites the exact source chunks it used.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-border/50 py-6 text-center text-xs text-muted-foreground">
            DocuMind — Private AI document assistant. All processing happens locally.
        </footer>
    </div>
</template>
