-- =============================================================================
-- FILE:    sql/001_selector_items.sql
-- PURPOSE: Creates the table that fills the dropdown at the top of the page.
-- RUN:     mysql -u USER -p DATABASE < sql/001_selector_items.sql
-- NOTES:   Rename the table/columns freely, then update app/selector_repo.php
--          (the ONLY file that knows this table exists).
-- =============================================================================

CREATE TABLE IF NOT EXISTS selector_items (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    label       VARCHAR(100) NOT NULL,              -- text shown in the dropdown
    sort_order  SMALLINT     NOT NULL DEFAULT 0,    -- lower = higher in list
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,    -- 0 hides it without deleting
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample rows so the dropdown is not empty on first run. Delete when ready.
INSERT INTO selector_items (label, sort_order) VALUES
    ('Sample item one',   10),
    ('Sample item two',   20),
    ('Sample item three', 30);
