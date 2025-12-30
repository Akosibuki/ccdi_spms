-- Add block field to Programs table if it doesn't exist
ALTER TABLE Programs ADD COLUMN block VARCHAR(10) NULL DEFAULT NULL;
