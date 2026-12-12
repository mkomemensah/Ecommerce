-- =====================================================================
-- pookies seed data, import this AFTER pookies.sql
-- the cookie details are sample data for building it, the real recipes,
-- allergens and diet claims need checking before it goes live
-- no orders, reviews or analytics in here, those come from real use
-- make the admin with: php database/create_admin.php
-- =====================================================================
USE `pookies_ecommerce`;

INSERT INTO pookies_settings (setting_key, setting_value, description) VALUES
('min_lead_hours',  '48',          'Minimum hours between placing an order and the delivery slot start'),
('delivery_days',   '1,2,3,4,5,6', 'Days we deliver (1=Mon ... 7=Sun)'),
('max_delivery_window_days', '60', 'How far ahead customers can schedule'),
('business_name',   'POOKIES',     'Shown on receipts'),
('business_email',  'pookiesakua@gmail.com', 'Contact email on receipts'),
('business_phone',  '+233000000000', 'Contact phone on receipts'),
('weekly_report_email',   '', 'Where the Monday business report is sent (set in Admin > Settings)'),
('weekly_report_enabled', '1', '1 = cron script may send the weekly report'),
('insight_min_orders',    '10', 'Minimum paid orders in a period before trends/recommendations are generated'),
('view_event_retention_days', '180', 'Product view events older than this are purged');

INSERT INTO pookies_brands (id, name, slug, description) VALUES
(1, 'Pookies',          'pookies',          'Our signature everyday cookies.'),
(2, 'Pookies Reserve',  'pookies-reserve',  'Small-batch, limited and seasonal bakes.');

INSERT INTO pookies_categories (id, name, slug, description, sort_order) VALUES
(1, 'Classic',          'classic',          'Timeless cookies everyone loves.', 1),
(2, 'Chocolate Lovers', 'chocolate-lovers', 'For the serious chocolate fans.',  2),
(3, 'Fruity',           'fruity',           'Bright, fruit-forward flavours.',  3),
(4, 'Nutty',            'nutty',            'Toasted nuts and nut butters.',    4),
(5, 'Vegan',            'vegan',            'Plant-based cookies.',             5),
(6, 'Gift Boxes',       'gift-boxes',       'Ready-made boxes for gifting.',    6),
(7, 'Limited Edition',  'limited-edition',  'Seasonal and small-run flavours.', 7);

INSERT INTO pookies_dietary_attributes (id, name, slug, description) VALUES
(1, 'Vegan',       'vegan',       'Contains no animal-derived ingredients'),
(2, 'Nut-free',    'nut-free',    'Made without nuts (may be produced in a kitchen that handles nuts)'),
(3, 'Egg-free',    'egg-free',    'Contains no eggs'),
(4, 'Dairy-free',  'dairy-free',  'Contains no dairy');

INSERT INTO pookies_products
(id, brand_id, sku, name, slug, short_description, description, ingredients, allergens, flavour_notes, texture_notes, price, stock_qty, low_stock_threshold, primary_image, is_featured, is_limited_edition, limited_quantity, limited_starts_at, limited_ends_at) VALUES
(1, 1, 'PK-001', 'Classic Chocolate Chip', 'classic-chocolate-chip',
 'Golden edges, soft middle and generous chocolate chunks.',
 'Our signature cookie: brown butter, dark chocolate chunks and a pinch of sea salt, baked until the edges are golden and the centre stays soft.',
 'Wheat flour, butter, brown sugar, dark chocolate chunks, eggs, vanilla, sea salt, baking soda',
 'Wheat, milk, eggs, soy (chocolate)', 'Brown butter, vanilla, dark chocolate', 'Crisp edges, soft chewy centre',
 25.00, 80, 12, 'images/products/classic-chocolate-chip.jpg', 1, 0, NULL, NULL, NULL),
(2, 1, 'PK-002', 'Double Chocolate Fudge', 'double-chocolate-fudge',
 'Deep cocoa dough packed with melting chocolate.',
 'A rich cocoa dough studded with dark and milk chocolate pieces, finished with flaky salt for the full chocolate experience.',
 'Wheat flour, cocoa powder, butter, sugar, dark chocolate, milk chocolate, eggs, vanilla, salt',
 'Wheat, milk, eggs, soy', 'Dark cocoa, fudge, flaky salt', 'Dense, fudgy and gooey',
 28.00, 60, 12, 'images/products/double-chocolate-fudge.jpg', 1, 0, NULL, NULL, NULL),
(3, 1, 'PK-003', 'Gooey Salted Caramel', 'gooey-salted-caramel',
 'A molten salted caramel centre in every bite.',
 'Soft vanilla cookie dough wrapped around a pocket of salted caramel that flows when you break it open.',
 'Wheat flour, butter, sugar, caramel (cream, sugar, butter, salt), eggs, vanilla',
 'Wheat, milk, eggs', 'Salted caramel, vanilla, butter', 'Soft with a gooey centre',
 28.00, 50, 12, 'images/products/gooey-salted-caramel.jpg', 1, 0, NULL, NULL, NULL),
(4, 1, 'PK-004', 'Red Velvet Cream Cheese', 'red-velvet-cream-cheese',
 'Red velvet dough with a cream cheese swirl.',
 'A soft red velvet cookie with white chocolate chips and a tangy cream cheese centre.',
 'Wheat flour, butter, sugar, cocoa, white chocolate, cream cheese, eggs, buttermilk, food colouring, vanilla',
 'Wheat, milk, eggs, soy', 'Light cocoa, tangy cream cheese, white chocolate', 'Soft and cakey',
 27.00, 45, 10, 'images/products/red-velvet-cream-cheese.jpg', 1, 0, NULL, NULL, NULL),
(5, 1, 'PK-005', 'Peanut Butter Crunch', 'peanut-butter-crunch',
 'Roasted peanut butter dough with a crunchy bite.',
 'Made with roasted peanut butter and crushed peanuts for a salty-sweet cookie with plenty of crunch.',
 'Wheat flour, peanut butter, butter, brown sugar, crushed peanuts, eggs, vanilla, salt',
 'Peanuts, wheat, milk, eggs', 'Roasted peanuts, brown sugar, salt', 'Crunchy edges, tender centre',
 26.00, 55, 10, 'images/products/peanut-butter-crunch.jpg', 0, 0, NULL, NULL, NULL),
(6, 1, 'PK-006', 'Oatmeal Cinnamon Raisin', 'oatmeal-cinnamon-raisin',
 'Chewy oats, warm cinnamon and plump raisins.',
 'A hearty, old-fashioned cookie with rolled oats, cinnamon and juicy raisins.',
 'Rolled oats, wheat flour, butter, brown sugar, raisins, eggs, cinnamon, vanilla',
 'Wheat, milk, eggs, oats', 'Cinnamon, brown sugar, raisin', 'Chewy and hearty',
 22.00, 70, 12, 'images/products/oatmeal-cinnamon-raisin.jpg', 0, 0, NULL, NULL, NULL),
(7, 1, 'PK-007', 'White Chocolate Raspberry', 'white-chocolate-raspberry',
 'Creamy white chocolate with bursts of raspberry.',
 'Buttery dough with white chocolate chunks and freeze-dried raspberries for a sweet-tart balance.',
 'Wheat flour, butter, sugar, white chocolate, freeze-dried raspberries, eggs, vanilla',
 'Wheat, milk, eggs, soy', 'Raspberry, white chocolate, vanilla', 'Soft with a slight crisp edge',
 27.00, 40, 10, 'images/products/white-chocolate-raspberry.jpg', 1, 0, NULL, NULL, NULL),
(8, 1, 'PK-008', 'Vegan Oat & Cocoa', 'vegan-oat-and-cocoa',
 'A plant-based chocolate oat cookie.',
 'Oats, cocoa and dairy-free dark chocolate baked into a chewy, fully plant-based cookie.',
 'Rolled oats, wheat flour, coconut oil, cocoa, sugar, dairy-free dark chocolate, flax egg, vanilla',
 'Wheat, oats, soy', 'Cocoa, oats, vanilla', 'Chewy and wholesome',
 26.00, 35, 10, 'images/products/vegan-oat-and-cocoa.jpg', 0, 0, NULL, NULL, NULL),
(9, 1, 'PK-009', 'Lemon Blueberry', 'lemon-blueberry',
 'Zesty lemon dough with sweet blueberries.',
 'A bright, soft cookie with lemon zest, dried blueberries and a light lemon glaze.',
 'Wheat flour, butter, sugar, lemon zest, lemon juice, dried blueberries, eggs, vanilla',
 'Wheat, milk, eggs', 'Lemon zest, blueberry, vanilla', 'Soft and light',
 24.00, 6, 10, 'images/products/lemon-blueberry.jpg', 0, 0, NULL, NULL, NULL),
(10, 1, 'PK-010', 'Triple Chocolate Brownie', 'triple-chocolate-brownie',
 'Part brownie, part cookie, all chocolate.',
 'A fudgy brownie-style cookie with dark, milk and white chocolate. Intense, glossy and rich.',
 'Dark chocolate, butter, sugar, eggs, wheat flour, cocoa, milk chocolate, white chocolate, vanilla',
 'Wheat, milk, eggs, soy', 'Dark chocolate, cocoa, three chocolates', 'Fudgy and gooey',
 30.00, 40, 10, 'images/products/triple-chocolate-brownie.jpg', 1, 0, NULL, NULL, NULL),
(11, 2, 'PK-011', 'Pistachio Crunch', 'pistachio-crunch',
 'Roasted pistachio and white chocolate, small batch.',
 'A limited small-batch cookie with roasted pistachios, white chocolate and a hint of cardamom.',
 'Wheat flour, butter, sugar, pistachios, white chocolate, eggs, cardamom, vanilla',
 'Tree nuts (pistachio), wheat, milk, eggs, soy', 'Pistachio, cardamom, white chocolate', 'Crisp edges, soft centre',
 32.00, 30, 8, 'images/products/pistachio-crunch.jpg', 0, 1, 40, '2026-11-01 00:00:00', '2026-12-31 23:59:59'),
(12, 2, 'PK-012', 'Harmattan Spice', 'harmattan-spice',
 'Warm ginger, cinnamon and nutmeg - a seasonal favourite.',
 'A seasonal spiced cookie with ginger, cinnamon and nutmeg, made for the cooler harmattan months.',
 'Wheat flour, butter, brown sugar, ginger, cinnamon, nutmeg, molasses, eggs, vanilla',
 'Wheat, milk, eggs', 'Ginger, cinnamon, nutmeg, molasses', 'Soft and chewy',
 25.00, 30, 8, 'images/products/harmattan-spice.jpg', 0, 1, 60, '2026-11-01 00:00:00', '2026-12-31 23:59:59');

INSERT INTO pookies_product_categories (product_id, category_id) VALUES
(1,1),(1,2),(2,2),(3,1),(4,1),(5,4),(6,1),(7,3),(8,5),(9,3),(10,2),(11,4),(11,7),(12,7);

-- diet labels (sample, need checking before launch)
INSERT INTO pookies_product_dietary_attributes (product_id, attribute_id, is_verified) VALUES
(8,1,1),(8,3,1),(8,2,1),(8,4,1),
(1,2,1),(2,2,1),(3,2,1),(4,2,1),(6,2,1),(7,2,1),(9,2,1),(10,2,1),(12,2,1);

-- flavour scores 0-5 for the flavour finder
INSERT INTO pookies_flavour_attributes (product_id, chocolate_level, fruity_level, nutty_level, classic_level, sweetness_level, richness_level, texture) VALUES
(1, 4, 0, 0, 5, 3, 3, 'soft'),
(2, 5, 0, 0, 2, 3, 5, 'gooey'),
(3, 1, 0, 0, 3, 5, 4, 'gooey'),
(4, 2, 0, 0, 2, 4, 3, 'soft'),
(5, 0, 0, 5, 3, 3, 4, 'crispy'),
(6, 0, 2, 1, 4, 2, 2, 'chewy'),
(7, 2, 5, 0, 1, 4, 3, 'soft'),
(8, 4, 0, 0, 2, 2, 3, 'chewy'),
(9, 0, 5, 0, 2, 3, 1, 'soft'),
(10, 5, 0, 0, 2, 4, 5, 'gooey'),
(11, 1, 0, 5, 1, 3, 4, 'crispy'),
(12, 0, 0, 1, 3, 3, 3, 'chewy');

INSERT INTO pookies_inventory_movements (product_id, movement_type, quantity_change, quantity_after, note)
SELECT id, 'initial', stock_qty, stock_qty, 'Opening stock (seed data)' FROM pookies_products;

INSERT INTO pookies_box_sizes (quantity, name, price) VALUES
(4,  'Mini Box',    90.00),
(6,  'Classic Box', 130.00),
(9,  'Sharing Box', 190.00),
(12, 'Party Box',   245.00);

INSERT INTO pookies_delivery_zones (name, description, fee) VALUES
('Central Accra',   'Osu, Cantonments, Ridge, Airport Residential', 25.00),
('East Legon & Spintex', 'East Legon, Adjiringanor, Spintex, Tema Motorway', 35.00),
('Greater Accra Outskirts', 'Madina, Adenta, Dansoman, Tema', 50.00);

INSERT INTO pookies_delivery_slots (label, start_time, end_time, max_orders) VALUES
('Morning (9am - 12pm)',   '09:00:00', '12:00:00', 10),
('Afternoon (12pm - 3pm)', '12:00:00', '15:00:00', 10),
('Evening (3pm - 6pm)',    '15:00:00', '18:00:00', 10);

INSERT INTO pookies_delivery_closures (closure_date, closure_type, reason) VALUES
('2026-12-25', 'holiday', 'Christmas Day'),
('2026-12-26', 'holiday', 'Boxing Day'),
('2027-01-01', 'holiday', 'New Year''s Day');

INSERT INTO pookies_coupons (code, description, discount_type, discount_value, min_order_value, max_discount, expires_at, usage_limit, per_user_limit) VALUES
('WELCOME10', '10% off your first order', 'percentage', 10.00, 50.00, 30.00, '2027-12-31 23:59:59', NULL, 1),
('SWEET20',   'GHS 20 off orders over GHS 150', 'fixed', 20.00, 150.00, NULL, '2027-12-31 23:59:59', 200, 1);

-- premium flavours cost extra in cookie lab boxes (admin can change it)
UPDATE pookies_products SET box_surcharge = 3.00 WHERE id = 10;
UPDATE pookies_products SET box_surcharge = 5.00 WHERE id IN (11);

-- chocolate types the flavour finder matches on
UPDATE pookies_flavour_attributes SET chocolate_type = 'dark'            WHERE product_id IN (1, 8);
UPDATE pookies_flavour_attributes SET chocolate_type = 'dark,milk'       WHERE product_id = 2;
UPDATE pookies_flavour_attributes SET chocolate_type = 'white'           WHERE product_id IN (4, 7, 11);
UPDATE pookies_flavour_attributes SET chocolate_type = 'milk,dark,white' WHERE product_id = 10;
