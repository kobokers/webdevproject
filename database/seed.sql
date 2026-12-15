USE coffee_shop;

INSERT INTO products
    (name, description, category, price, sale_price, stock, image_path, is_featured, is_active)
VALUES
    ('House Blend', 'Medium roast whole bean coffee with cocoa and caramel notes. 250 g.', 'Whole Bean', 36.00, 29.00, 25, 'assets/images/house-blend.jpg', TRUE, TRUE),
    ('Sumatra Dark Roast', 'Dark roast whole bean coffee with earthy notes. 250 g.', 'Whole Bean', 42.00, 36.00, 4, 'assets/images/sumatra-dark-roast.jpg', TRUE, TRUE),
    ('Vanilla Cold Brew', 'Medium roast ground coffee with smooth vanilla notes. 250 g.', 'Ground', 18.00, 14.00, 30, 'assets/images/hero-coffee.jpg', FALSE, TRUE),
    ('Ethiopia Yirgacheffe', 'Light roast whole bean coffee with bright floral and citrus notes. 250 g.', 'Whole Bean', 45.00, 38.00, 20, 'assets/images/ethiopia-yirgacheffe.jpg', TRUE, TRUE),
    ('Colombia Huila', 'Medium roast whole bean coffee with caramel and red berry notes. 250 g.', 'Whole Bean', 40.00, 32.00, 4, 'assets/images/colombia-huila.jpg', TRUE, TRUE),
    ('Morning Ground Roast', 'Medium roast ground coffee for drip and pour-over brews. 250 g.', 'Ground', 34.00, 27.00, 15, 'assets/images/house-blend.jpg', FALSE, TRUE),
    ('Dark Espresso Ground', 'Dark roast ground coffee with rich chocolate finish. 250 g.', 'Ground', 38.00, 30.00, 8, 'assets/images/sumatra-dark-roast.jpg', FALSE, TRUE),
    ('Pour-Over Starter Kit', 'Brewing gear ceramic dripper for home brewing.', 'Brewing Gear', 65.00, 52.00, 12, 'assets/images/hero-coffee.jpg', FALSE, TRUE),
    ('Roaster Tasting Bundle', 'Bundle of three 250 g coffee bags across light, medium, and dark roasts.', 'Bundles', 95.00, 79.00, 9, 'assets/images/ethiopia-yirgacheffe.jpg', FALSE, TRUE);
