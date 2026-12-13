-- TeknoTaxAI — Optional External Time-Aware Legal RAG Schema (Supabase PostgreSQL + pgvector)
-- Jalankan hanya apabila kelak Anda mengaktifkan backend semantic search eksternal di Supabase.
-- Saat Supabase belum dikonfigurasi, sistem otomatis berjalan penuh dengan LocalJsonRetriever (latensi < 5ms).

CREATE EXTENSION IF NOT EXISTS vector;

CREATE TABLE IF NOT EXISTS public.tax_regulations (
    id TEXT PRIMARY KEY,
    regulation_id TEXT NOT NULL,
    hierarchy_level TEXT NOT NULL CHECK (hierarchy_level IN ('UU', 'PP', 'PMK', 'PER', 'SE')),
    nature TEXT NOT NULL DEFAULT 'statutory',
    article TEXT NOT NULL,
    category TEXT NOT NULL,
    applicable_entities TEXT[] NOT NULL DEFAULT ARRAY['all']::TEXT[],
    effective_date DATE NOT NULL,
    expiry_date DATE NULL,
    status TEXT NOT NULL CHECK (status IN ('active', 'amended', 'revoked')),
    verification_status TEXT NOT NULL DEFAULT 'verified',
    source_url TEXT NOT NULL,
    title_id TEXT NOT NULL,
    title_en TEXT NOT NULL,
    summary_id TEXT NOT NULL,
    summary_en TEXT NOT NULL,
    rules_excerpt_official_id TEXT NOT NULL,
    superseded_by TEXT[] NOT NULL DEFAULT ARRAY[]::TEXT[],
    embedding vector(1536) NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_tax_regulations_active_dates
    ON public.tax_regulations (status, effective_date, expiry_date);

CREATE OR REPLACE FUNCTION public.match_tax_regulations(
    query_embedding vector(1536),
    as_of_date DATE DEFAULT CURRENT_DATE,
    match_count INT DEFAULT 5
)
RETURNS TABLE (
    id TEXT,
    regulation_id TEXT,
    hierarchy_level TEXT,
    article TEXT,
    title_id TEXT,
    title_en TEXT,
    summary_id TEXT,
    summary_en TEXT,
    rules_excerpt_official_id TEXT,
    source_url TEXT,
    similarity FLOAT
)
LANGUAGE sql STABLE
AS $$
    SELECT
        r.id,
        r.regulation_id,
        r.hierarchy_level,
        r.article,
        r.title_id,
        r.title_en,
        r.summary_id,
        r.summary_en,
        r.rules_excerpt_official_id,
        r.source_url,
        1 - (r.embedding <=> query_embedding) AS similarity
    FROM public.tax_regulations r
    WHERE r.status = 'active'
      AND r.effective_date <= as_of_date
      AND (r.expiry_date IS NULL OR r.expiry_date >= as_of_date)
      AND r.embedding IS NOT NULL
    ORDER BY
        (1 - (r.embedding <=> query_embedding)) DESC,
        CASE r.hierarchy_level
            WHEN 'UU' THEN 5
            WHEN 'PP' THEN 4
            WHEN 'PMK' THEN 3
            WHEN 'PER' THEN 2
            ELSE 1
        END DESC
    LIMIT match_count;
$$;
