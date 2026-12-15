-- The owner's settings documents, one per key. `json` (not `jsonb`) keeps each document's text as
-- it was saved.
CREATE TABLE preferences (
    key VARCHAR(64) PRIMARY KEY,
    document JSON NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL
);
