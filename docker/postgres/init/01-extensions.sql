-- Runs once, when the postgres data directory is first created.
--
-- pgvector backs Laravel 13 vector search (semantic search, embeddings) from phase 14.
-- Creating it here means a fresh local database is ready without manual steps; the
-- production database needs the same extension enabled by its administrator.
CREATE EXTENSION IF NOT EXISTS vector;

-- Trigram indexes for Arabic substring search in admin tables and the public search page.
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- Accent/case-insensitive comparisons for slugs and lookups.
CREATE EXTENSION IF NOT EXISTS unaccent;
