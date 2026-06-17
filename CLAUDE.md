# Project: RAG Document Assistant

## Stack
- Laravel backend
- Vue 3 frontend using Inertia
- SQLite for first milestone
- PostgreSQL + pgvector later
- Laravel queues for document processing
- AI provider should be swappable later: Claude, OpenAI, Gemini, etc.

## Coding rules
- Keep services small and testable.
- Do not put document processing logic directly inside controllers.
- Use Form Requests for validation.
- Use Laravel jobs for slow document processing.
- Use policies later for document access.
- Never expose API keys in frontend responses.
- Store API keys encrypted later.
- Every AI answer should include source chunks later.
- If the answer is not found in the retrieved context, the AI should say it does not know.

## MVP milestone 1
Build only:
1. User can upload TXT files.
2. System stores uploaded file.
3. System extracts text from TXT file.
4. System splits text into chunks.
5. System stores chunks in the database.
6. User can view uploaded documents.
7. User can view extracted chunks.

## Do not build yet
- PDF extraction
- Embeddings
- AI API calls
- Billing
- Team invitations
- Public sharing
- Agents
- Voice features