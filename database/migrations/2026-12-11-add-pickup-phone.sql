ALTER TABLE orders
    ADD COLUMN pickup_phone VARCHAR(30) NULL AFTER recipient;
