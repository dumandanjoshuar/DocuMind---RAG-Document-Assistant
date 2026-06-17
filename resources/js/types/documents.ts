export type DocumentStatus = 'pending' | 'processing' | 'completed' | 'failed';

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginator<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginatorLink[];
    next_page_url: string | null;
    prev_page_url: string | null;
}

export interface Document {
    id: number;
    title: string;
    original_filename: string;
    status: DocumentStatus;
    chunk_count: number | null;
    embedded_count?: number;
    size: number;
    created_at: string;
    error_message: string | null;
}

export interface DocumentChunk {
    id: number;
    document_id: number;
    chunk_index: number;
    content: string;
    word_count: number;
    page_number: number | null;
}

export interface SearchResult {
    chunk_id: number;
    document_id: number;
    document_title: string;
    document_filename: string;
    chunk_index: number;
    content: string;
    score: number;
    page_number: number | null;
}

export interface DashboardStats {
    total_documents: number;
    completed_count: number;
    processing_count: number;
    failed_count: number;
    total_chunks: number;
    recent_documents: Pick<Document, 'id' | 'title' | 'original_filename' | 'status' | 'chunk_count' | 'size' | 'created_at'>[];
}
