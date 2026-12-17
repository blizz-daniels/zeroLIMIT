-- Import into the existing JOAM store database.
-- The transaction marker serializes simultaneous imports and makes retries harmless.
CREATE TEMPORARY TABLE joam_catalog_batch (
 category_name VARCHAR(100), product_name VARCHAR(180), description TEXT,
 colour VARCHAR(255), sizes VARCHAR(255), image VARCHAR(255),
 legacy_image VARCHAR(255), existing_image VARCHAR(255)
) CHARACTER SET utf8mb4;
INSERT INTO joam_catalog_batch VALUES
('Trousers', 'Black Classic Chino Trousers', 'Lightweight black chinos with a slim leg, belt loops and a single back pocket.', 'Black', '28,30,32,34,36,38', 'assets/joam-catalog-black-slim-chino.png', 'assets/joam-catalog-black-slim-chino.jpeg', NULL),
('Trousers', 'Brown Classic Chino Trousers', 'Slim-fit brown chinos with a classic waistband and a single back pocket.', 'Brown', '28,30,32,34,36,38', 'assets/joam-catalog-brown-slim-chino.png', 'assets/joam-catalog-brown-slim-chino.jpeg', NULL),
('Trousers', 'Light Beige Corduroy Trousers', 'Light beige corduroy trousers with a slim fit, textured finish and a single back pocket.', 'Light beige', '28,30,32,34,36,38', 'assets/joam-catalog-light-beige-corduroy.png', 'assets/joam-catalog-light-beige-corduroy.jpeg', NULL),
('Shirts', 'Navy Micro-Dot Long-Sleeve Shirt', 'Navy button-up with a fine white dot pattern, long sleeves and a classic collar.', 'Navy and white', 'M,L,XL,2XL,3XL', 'assets/joam-catalog-navy-micro-dot.png', 'assets/joam-catalog-navy-micro-dot.jpeg', NULL),
('Trousers', 'Charcoal Classic Slim-Fit Trousers', 'Charcoal trousers with a slim leg, belt loops and a neat finish for smart or casual wear.', 'Charcoal', '28,30,32,34,36,38', 'assets/joam-catalog-charcoal-slim-fit.png', 'assets/joam-catalog-charcoal-slim-fit.jpeg', NULL),
('Trousers', 'Sand Tonal Stock Trousers', 'Sand-coloured slim-fit trousers with a subtle tonal pattern and a single back pocket.', 'Sand', '28,30,32,34,36,38', 'assets/joam-catalog-sand-tonal-stock.png', 'assets/joam-catalog-sand-tonal-stock.jpeg', NULL),
('Shirts', 'Navy Abstract Print Long-Sleeve Shirt', 'Dark navy button-up with a repeating blue abstract motif and a pointed collar.', 'Navy and blue', NULL, 'assets/joam-catalog-navy-abstract.png', 'assets/joam-catalog-navy-abstract.jpeg', NULL),
('Shirts', 'Rust and Black Plaid Long-Sleeve Shirt', 'Long-sleeve button-up with bold rust and black checks.', 'Rust and black', NULL, 'assets/joam-catalog-rust-black-plaid.png', 'assets/joam-catalog-rust-black-plaid.jpeg', NULL),
('Shirts', 'Rose Gingham Long-Sleeve Shirt', 'Rose and white gingham button-up with long sleeves and a classic collar.', 'Rose and white', NULL, 'assets/joam-catalog-rose-gingham.png', 'assets/joam-catalog-rose-gingham.jpeg', NULL),
('Shirts', 'Dark Teal Micro-Floral Long-Sleeve Shirt', 'Dark teal button-up with small scattered floral motifs.', 'Dark teal and green', NULL, 'assets/joam-catalog-dark-teal-micro-floral.png', 'assets/joam-catalog-dark-teal-micro-floral.jpeg', NULL),
('Shirts', 'Blue Dash-Stripe Long-Sleeve Shirt', 'Deep blue shirt with narrow horizontal rows of white dash marks.', 'Blue and white', NULL, 'assets/joam-catalog-blue-dash-stripe.png', 'assets/joam-catalog-blue-dash-stripe.jpeg', NULL),
('Shirts', 'Navy and Red Windowpane Long-Sleeve Shirt', 'Dark navy shirt with fine red and white windowpane lines.', 'Navy, red and white', NULL, 'assets/joam-catalog-navy-red-windowpane.png', 'assets/joam-catalog-navy-red-windowpane.jpeg', NULL),
('Shirts', 'Red Classic Long-Sleeve Shirt', 'Solid red long-sleeve button-up with a pointed collar and dark buttons.', 'Red', NULL, 'assets/joam-catalog-red-solid.png', 'assets/joam-catalog-red-solid.jpeg', NULL),
('Shirts', 'Charcoal Grid Long-Sleeve Shirt', 'Charcoal button-up with a close-set white grid pattern.', 'Charcoal and white', NULL, 'assets/joam-catalog-charcoal-small-grid.png', 'assets/joam-catalog-charcoal-small-grid.jpeg', NULL),
('Shirts', 'White Multicolour Print Long-Sleeve Shirt', 'White long-sleeve shirt covered with small multicoloured motifs.', 'White and multicolour', NULL, 'assets/joam-catalog-white-multicolour-print.png', 'assets/joam-catalog-white-multicolour-print.jpeg', NULL),
('Shirts', 'Medium Blue Textured Long-Sleeve Shirt', 'Textured medium blue button-up with light buttons and a classic collar.', 'Medium blue', NULL, 'assets/joam-catalog-medium-blue-textured.png', 'assets/joam-catalog-medium-blue-textured.jpeg', NULL),
('Shirts', 'Pale Blue Micro-Check Long-Sleeve Shirt', 'Pale blue shirt with a fine checked pattern and light buttons.', 'Pale blue and white', NULL, 'assets/joam-catalog-pale-blue-micro-check.png', 'assets/joam-catalog-pale-blue-micro-check.jpeg', NULL),
('Shirts', 'Deep Navy Classic Long-Sleeve Shirt', 'Solid deep navy button-up with dark buttons and a pointed collar.', 'Deep navy', NULL, 'assets/joam-catalog-navy-solid.png', 'assets/joam-catalog-navy-solid.jpeg', NULL),
('Shirts', 'Blue and White Large-Check Long-Sleeve Shirt', 'Long-sleeve button-up with large blue and white checks.', 'Blue and white', NULL, 'assets/joam-catalog-blue-white-large-check.png', 'assets/joam-catalog-blue-white-large-check.jpeg', NULL),
('Shirts', 'Navy Horizontal Pinstripe Long-Sleeve Shirt', 'Navy shirt with fine horizontal white stripes and contrasting stripe directions on the sleeves.', 'Navy and white', NULL, 'assets/joam-catalog-navy-horizontal-pinstripe.png', 'assets/joam-catalog-navy-horizontal-pinstripe.jpeg', NULL),
('Shirts', 'Cream Stripe Long-Sleeve Shirt', 'Cream button-up with narrow taupe stripes across the body and long sleeves.', 'Cream and taupe', NULL, 'assets/joam-catalog-cream-horizontal-stripe.png', 'assets/joam-catalog-cream-horizontal-stripe.jpeg', NULL),
('Shirts', 'Blue Typography Grid Long-Sleeve Shirt', 'Blue long-sleeve button-up with a grid of repeating text motifs.', 'Blue and black', NULL, 'assets/joam-catalog-blue-typography-grid.png', 'assets/joam-catalog-blue-typography-grid.jpeg', NULL),
('Shirts', 'Black and White Micro-Check Long-Sleeve Shirt', 'Black and white long-sleeve shirt with a small, closely spaced check.', 'Black and white', NULL, 'assets/joam-catalog-black-white-micro-check.png', 'assets/joam-catalog-black-white-micro-check.jpeg', NULL),
('Shirts', 'Black and White Plaid Long-Sleeve Shirt', 'Black button-up with a bold white plaid pattern and long sleeves.', 'Black and white', NULL, 'assets/joam-catalog-black-white-large-plaid.png', 'assets/joam-catalog-black-white-large-plaid.jpeg', NULL),
('Trousers', 'Taupe Classic Stock Trousers', 'Taupe slim-fit trousers with a classic waistband, belt loops and a single back pocket.', 'Taupe', '28,30,32,34,36,38', 'assets/joam-catalog-taupe-stock.png', 'assets/joam-catalog-taupe-stock.jpeg', NULL),
('Shirts', 'Premium Blue Chest-Pocket Long-Sleeve Shirt', 'Blue button-up with a chest pocket, classic collar and dark buttons.', 'Blue', NULL, 'assets/joam-catalog-blue-chest-pocket.png', 'assets/joam-catalog-blue-chest-pocket.jpeg', NULL),
('Shirts', 'Blue Vertical Stripe Long-Sleeve Shirt', 'White long-sleeve button-up with fine vertical blue stripes and a classic collar.', 'Blue and white', NULL, 'assets/joam-catalog-blue-vertical-stripe.png', 'assets/joam-catalog-blue-vertical-stripe.jpeg', NULL),
('Shirts', 'Teal Pinstripe Long-Sleeve Shirt', 'Teal button-up with fine vertical stripes and long sleeves.', 'Teal and white', NULL, 'assets/joam-catalog-teal-vertical-pinstripe.jpeg', 'assets/joam-catalog-teal-vertical-pinstripe.jpeg', NULL),
('Shirts', 'Blue Tropical Mens Shirt', 'Light blue long-sleeve button-up printed with darker palm motifs.', 'Blue and white', NULL, 'assets/joam-catalog-blue-tropical-palm.jpeg', 'assets/joam-catalog-blue-tropical-palm.jpeg', 'assets/uploads/f9154ae4eaa461cdc7e4c6fe.jpg'),
('Shirts', 'Green mens shirt', 'Olive long-sleeve shirt with a white windowpane check.', 'Olive and white', NULL, 'assets/joam-catalog-olive-windowpane.jpeg', 'assets/joam-catalog-olive-windowpane.jpeg', 'assets/uploads/193703a4ebd850e3f5a5c8c4.jpg'),
('Shirts', 'Grey Water Play Short-Sleeve Shirt', 'Grey short-sleeve button-up with a repeating navy lettering print.', 'Grey and navy', NULL, 'assets/joam-catalog-grey-water-play.jpeg', 'assets/joam-catalog-grey-water-play.jpeg', NULL),
('Shirts', 'Pink Patchwork Check Short-Sleeve Shirt', 'Pink short-sleeve shirt with contrasting blocks of fine checks.', 'Pink, grey and white', NULL, 'assets/joam-catalog-pink-patchwork-check.jpeg', 'assets/joam-catalog-pink-patchwork-check.jpeg', NULL),
('Shirts', 'White Bottle Print Short-Sleeve Shirt', 'White short-sleeve shirt with black bottle outlines and typographic details.', 'White and black', NULL, 'assets/joam-catalog-white-bottle-print.jpeg', 'assets/joam-catalog-white-bottle-print.jpeg', NULL),
('Shirts', 'White Contour Print Short-Sleeve Shirt', 'White button-up with fine black contour lines and a repeating word print.', 'White and black', NULL, 'assets/joam-catalog-white-contour-print.jpeg', 'assets/joam-catalog-white-contour-print.jpeg', NULL),
('Shirts', 'Blue Everyday Check Long-Sleeve Shirt', 'Blue long-sleeve shirt with layered navy checks and a pointed collar.', 'Blue and navy', NULL, 'assets/joam-catalog-blue-everyday-check.jpeg', 'assets/joam-catalog-blue-everyday-check.jpeg', NULL),
('Shirts', 'White Side-Stripe Print Short-Sleeve Shirt', 'White short-sleeve shirt with a repeating dark motif and red and green accent stripes.', 'White, red and green', NULL, 'assets/joam-catalog-white-side-stripe-print.jpeg', 'assets/joam-catalog-white-side-stripe-print.jpeg', NULL),
('Shirts', 'Brown Repeat Print Short-Sleeve Shirt', 'Brown short-sleeve button-up with a small tan repeating motif.', 'Brown and tan', NULL, 'assets/joam-catalog-brown-repeat-print.jpeg', 'assets/joam-catalog-brown-repeat-print.jpeg', NULL),
('Shirts', 'Red and Black Geometric Short-Sleeve Shirt', 'Short-sleeve shirt with bold red, black and white geometric shapes.', 'Red, black and white', NULL, 'assets/joam-catalog-red-black-geometric.jpeg', 'assets/joam-catalog-red-black-geometric.jpeg', NULL),
('Shirts', 'Mustard Plaid Short-Sleeve Shirt', 'Mustard short-sleeve button-up with a light checked pattern.', 'Mustard and white', NULL, 'assets/joam-catalog-mustard-plaid.jpeg', 'assets/joam-catalog-mustard-plaid.jpeg', NULL),
('Shirts', 'White and Grey Typography Short-Sleeve Shirt', 'White short-sleeve shirt with oversized grey lettering across the front and sleeves.', 'White and grey', NULL, 'assets/joam-catalog-white-grey-typography.jpeg', 'assets/joam-catalog-white-grey-typography.jpeg', NULL),
('Shirts', 'Maroon Plaid Short-Sleeve Shirt', 'Maroon short-sleeve button-up with a fine pink grid.', 'Maroon and pink', NULL, 'assets/joam-catalog-maroon-plaid.jpeg', 'assets/joam-catalog-maroon-plaid.jpeg', NULL),
('Shirts', 'Ivory Fine Stripe Shirt', 'Light ivory long-sleeve shirt with fine vertical stripes and button cuffs.', 'Ivory and white', NULL, 'assets/joam-catalog-ivory-fine-stripe.jpeg', 'assets/joam-catalog-ivory-fine-stripe.jpeg', 'assets/WhatsApp Image 2026-11-16 at 1.06.21 PM (3).jpeg'),
('Shirts', 'Charcoal Geometric Long-Sleeve Shirt', 'Long-sleeve button-up with a tonal charcoal and black geometric pattern.', 'Charcoal and black', NULL, 'assets/joam-catalog-charcoal-geometric.png', 'assets/joam-catalog-charcoal-geometric.jpeg', NULL);

START TRANSACTION;
INSERT IGNORE INTO settings (setting_key,setting_value)
VALUES ('joam_catalog_collection_import_v2','1');
SET @joam_catalog_pending = ROW_COUNT();

INSERT INTO categories (name,description)
SELECT entry.name,entry.description
FROM (
 SELECT 'Shirts' AS name,'Classic and statement shirts for every occasion.' AS description
 UNION ALL SELECT 'Trousers','Tailored and relaxed bottoms to complete the look.'
) entry
LEFT JOIN categories existing ON existing.name=entry.name
WHERE @joam_catalog_pending=1 AND existing.id IS NULL;

UPDATE products item
JOIN joam_catalog_batch catalog ON (
 item.image=catalog.image OR item.image=catalog.legacy_image OR item.image=catalog.existing_image
 OR (item.image IS NULL AND item.name=catalog.product_name
     AND EXISTS (SELECT 1 FROM settings WHERE setting_key='joam_catalog_collection_import_v1'))
)
JOIN categories category ON category.name=catalog.category_name
SET item.category_id=category.id, item.price=10000.00, item.discount_price=NULL,
    item.image=catalog.image, item.status='active'
WHERE @joam_catalog_pending=1;

INSERT INTO products
 (category_id,name,description,price,stock,gender,sizes,colors,image,is_new,status)
SELECT category.id,catalog.product_name,catalog.description,10000.00,0,'Men',
 catalog.sizes,catalog.colour,catalog.image,1,'active'
FROM joam_catalog_batch catalog
JOIN categories category ON category.name=catalog.category_name
WHERE @joam_catalog_pending=1
 AND NOT EXISTS (SELECT 1 FROM products existing WHERE existing.image=catalog.image);

COMMIT;
DROP TEMPORARY TABLE joam_catalog_batch;
