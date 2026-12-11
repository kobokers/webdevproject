USE coffee_shop;

UPDATE products
SET description = 'Medium roast whole bean coffee with cocoa and caramel notes. 250 g.',
    category = 'Whole Bean',
    price = 36.00,
    sale_price = 29.00,
    stock = 25,
    image_path = 'assets/images/house-blend.jpg',
    is_featured = TRUE,
    is_active = TRUE
WHERE name = 'House Blend';

UPDATE products
SET description = 'Dark roast whole bean coffee with earthy notes. 250 g.',
    category = 'Whole Bean',
    price = 42.00,
    sale_price = 36.00,
    stock = 4,
    image_path = 'assets/images/sumatra-dark-roast.jpg',
    is_featured = TRUE,
    is_active = TRUE
WHERE name = 'Sumatra Dark Roast';

UPDATE products
SET description = 'Medium roast ground coffee with smooth vanilla notes. 250 g.',
    category = 'Ground',
    price = 18.00,
    sale_price = 14.00,
    stock = 30,
    image_path = 'assets/images/hero-coffee.jpg',
    is_featured = FALSE,
    is_active = TRUE
WHERE name = 'Vanilla Cold Brew';

INSERT INTO products (name, description, category, price, sale_price, stock, image_path, is_featured, is_active)
VALUES
  ('Ethiopia Yirgacheffe', 'Light roast whole bean coffee with bright floral and citrus notes. 250 g.', 'Whole Bean', 45.00, 38.00, 20, 'assets/images/ethiopia-yirgacheffe.jpg', TRUE, TRUE),
  ('Colombia Huila', 'Medium roast whole bean coffee with caramel and red berry notes. 250 g.', 'Whole Bean', 40.00, 32.00, 4, 'assets/images/colombia-huila.jpg', TRUE, TRUE),
  ('Morning Ground Roast', 'Medium roast ground coffee for drip and pour-over brews. 250 g.', 'Ground', 34.00, 27.00, 15, 'assets/images/house-blend.jpg', FALSE, TRUE),
  ('Dark Espresso Ground', 'Dark roast ground coffee with rich chocolate finish. 250 g.', 'Ground', 38.00, 30.00, 8, 'assets/images/sumatra-dark-roast.jpg', FALSE, TRUE),
  ('Pour-Over Starter Kit', 'Brewing gear ceramic dripper for home brewing.', 'Brewing Gear', 65.00, 52.00, 12, 'assets/images/hero-coffee.jpg', FALSE, TRUE),
  ('Roaster Tasting Bundle', 'Bundle of three 250 g coffee bags across light, medium, and dark roasts.', 'Bundles', 95.00, 79.00, 9, 'assets/images/ethiopia-yirgacheffe.jpg', FALSE, TRUE);