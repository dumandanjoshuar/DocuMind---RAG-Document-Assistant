# DocuMind

A local-first, private document Q&A tool powered by Ollama. Upload your documents, search through them by keyword or semantic similarity, and ask natural-language questions — all answered from your own files using a locally running AI model.

**Your documents never leave your machine.**

---

## Features

- Upload TXT and PDF files
- Automatic text extraction and chunking
- Keyword search across all your documents
- Semantic search using local Ollama embeddings (hybrid retrieval)
- AI-powered Q&A with a local Ollama chat model
- Page-based source citations for PDF documents
- Dashboard with document stats and quick actions
- Dark mode support
- Zero external API calls — all AI runs locally

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13 |
| Frontend | Vue 3 + Inertia.js |
| Styling | Tailwind CSS 4 + shadcn/vue |
| Database | SQLite |
| Queue | Laravel queues (database driver) |
| AI | Ollama (local) |
| Embeddings | Ollama `nomic-embed-text` (local) |
| PDF parsing | smalot/pdfparser (local, no external API) |

---

## Prerequisites

- PHP 8.3+
- Composer
- Node.js 20+
- [Ollama](https://ollama.com) installed and running

---

## Setup

```bash
# 1. Clone the repository
git clone <repo-url>
cd rag-document-assistant

# 2. Install PHP dependencies
composer install

# 3. Install JS dependencies
npm install

# 4. Configure environment
cp .env.example .env
php artisan key:generate
# The .env.example already includes the Ollama defaults — no manual edits required for a local setup

# 5. Run database migrations
php artisan migrate

# 6. Generate typed route helpers
php artisan wayfinder:generate

# 7. Build frontend assets
npm run build
```

---

## Ollama Setup

Install and start Ollama, then pull both required models:

```bash
# Chat model — answers questions based on your documents
ollama pull llama3.2:3b

# Embedding model — enables semantic search
ollama pull nomic-embed-text
```

These values are already set as defaults in `.env.example`:

```dotenv
OLLAMA_BASE_URL=http://localhost:11434
OLLAMA_CHAT_MODEL=llama3.2:3b
OLLAMA_EMBEDDING_MODEL=nomic-embed-text
```

You can swap `llama3.2:3b` for any other Ollama-compatible chat model. Larger models give better answers but are slower on CPU.

---

## Running

You need three processes running simultaneously:

```bash
# Terminal 1 — Laravel dev server
php artisan serve

# Terminal 2 — Queue worker (processes uploaded documents and embeddings)
php artisan queue:work

# Terminal 3 — Vite dev server (optional, for hot reload during development)
npm run dev
```

Then open [http://localhost:8000](http://localhost:8000), register an account, and get started.

---

## Demo Flow

A sample document is included in `demo/sample.txt` to get you started immediately.

1. **Register** an account at `/register`
2. **Upload** `demo/sample.txt` (or any TXT/PDF of your own) at `/documents`
3. **Wait** for processing — the queue worker extracts and chunks the text automatically
4. **Generate embeddings** — on the document page, click "Generate Embeddings" to enable semantic search, or run `php artisan embeddings:generate`
5. **Ask** a question at `/ask` — the AI answers using only your uploaded content
6. **See sources** — each answer shows which chunks (and PDF page numbers) were used
7. **Search** at `/search` — keyword search across all your documents with highlighted matches

---

## Screenshots

> Screenshots coming soon. To add your own: upload images to `public/screenshots/` and reference them here.

---

## Current Limitations

- **Scanned PDFs are not supported** — only PDFs with extractable text layers work (no OCR)
- **Local models may be slow on CPU** — a GPU is recommended for larger models; `llama3.2:3b` runs acceptably on most modern laptops
- **SQLite semantic search** — embeddings are loaded into PHP memory for cosine similarity; this works well for personal use (hundreds to low thousands of chunks), not for large enterprise datasets
- **Single user per instance** — no team sharing or multi-user access controls yet
- **Not legal advice** — do not rely on DocuMind for legal, medical, or financial decisions

---

## Troubleshooting

**Ollama not running**
Start the Ollama server:
```bash
ollama serve
```

**Model not found / embedding errors**
Pull the required models:
```bash
ollama pull llama3.2:3b
ollama pull nomic-embed-text
```

**Embeddings not generated**
Either click "Generate Embeddings" on the document detail page, or run the Artisan command to backfill all documents:
```bash
php artisan embeddings:generate
```

**PDF has no readable text**
The PDF likely contains scanned images without a text layer. DocuMind cannot extract text from scanned PDFs — only PDFs with an embedded text layer are supported.

**Queue not processing uploads**
Make sure the queue worker is running in a separate terminal:
```bash
php artisan queue:work
```

**Browser tab still shows "Laravel"**
Set `APP_NAME=DocuMind` in your `.env` file (the `.env.example` already has this set correctly).

---

## Testing

DocuMind's feature tests cover upload, chunking, keyword search, semantic search, embedding generation, the Ask Q&A flow, and the dashboard.

```bash
# Run DocuMind app tests
php artisan test tests/Feature/Embeddings tests/Feature/Search tests/Feature/Ask tests/Feature/Documents tests/Feature/DashboardTest.php

# Run the full test suite (includes auth and settings)
php artisan test tests/Feature/
```

All 114 feature tests pass.

---

## License

MIT — see [LICENSE](LICENSE).
