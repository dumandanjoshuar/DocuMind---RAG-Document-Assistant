# RAG Document Assistant

A private document Q&A tool powered by local AI. Upload your documents, search through them by keyword, and ask natural-language questions — all answered from your own files using a locally running Ollama model.

---

## Features

- Upload TXT and PDF files
- Automatic text extraction and chunking
- Keyword search across all your documents
- AI-powered Q&A using a local Ollama model
- Page-based source citations for PDF documents
- Document management: view chunks, delete documents
- Dashboard with document stats and quick actions
- Dark mode support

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

# 5. Run database migrations
php artisan migrate

# 6. Generate typed route helpers
php artisan wayfinder:generate

# 7. Build frontend assets
npm run build
```

---

## Ollama Setup

Install and start Ollama, then pull the default model:

```bash
ollama pull llama3.2:3b
```

In your `.env` file, set:

```
OLLAMA_BASE_URL=http://localhost:11434
OLLAMA_CHAT_MODEL=llama3.2:3b
```

You can use any Ollama-compatible chat model. Larger models give better answers but are slower.

---

## Running

You need three processes running simultaneously:

```bash
# Terminal 1 — Laravel dev server
php artisan serve

# Terminal 2 — Queue worker (processes uploaded documents)
php artisan queue:work

# Terminal 3 — Vite dev server (optional, for hot reload during development)
npm run dev
```

Then open [http://localhost:8000](http://localhost:8000), register an account, and get started.

---

## Demo Flow

1. **Register** an account at `/register`
2. **Upload** a TXT or PDF document at `/documents`
3. **Wait** for processing — the queue worker extracts and chunks the text automatically
4. **Ask** a question at `/ask` — the AI answers using only your uploaded content
5. **See sources** — each answer shows which chunks (and PDF page numbers) were used
6. **Search** at `/search` — keyword search across all your documents with highlighted matches

---

## Current Limitations

- **Scanned PDFs are not supported** — only PDFs with extractable text layers work
- **Keyword-based search only** — no semantic/vector search yet (embeddings not implemented)
- **Local Ollama only** — no OpenAI, Claude, or Gemini support yet
- **Single user per instance** — no team sharing or multi-user access controls yet
- **SQLite database** — not recommended for production with many concurrent users
