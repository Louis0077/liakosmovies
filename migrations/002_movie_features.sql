ALTER TABLE movies
    ADD COLUMN genres JSON NULL,
    ADD COLUMN keywords JSON NULL,
    ADD COLUMN cast_members JSON NULL;