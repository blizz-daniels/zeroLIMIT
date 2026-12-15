<?php
declare(strict_types=1);

require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/payment_recipients.php';

const JOAM_DEFAULT_ADMINS = ['admin@joamcollection.test', 'admin@veloura.test'];

function install_store(string $email, #[SensitiveParameter] string $password, string $tokenHash): void {
    foreach (['pdo_mysql', 'curl', 'fileinfo'] as $extension) {
        if (!extension_loaded($extension)) throw new DomainException('Enable the PHP ' . $extension . ' extension before running setup.');
    }
    $pdo = db();
    $lockName = 'joam_' . substr(hash('sha256', (string)app_setting('db_name')), 0, 40);
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 10)');
    $lock->execute([$lockName]);
    if ((int)$lock->fetchColumn() !== 1) throw new DomainException('Setup is running in another request. Try again shortly.');

    try {
        foreach (['database.sql', 'promotion-upgrade.sql'] as $file) {
            $sql = file_get_contents(__DIR__ . '/' . $file);
            if ($sql === false) throw new RuntimeException('The database schema is missing.');
            foreach (explode(';', $sql) as $statement) {
                if (trim($statement) !== '') $pdo->exec($statement);
            }
        }

        $usedToken = $pdo->query("SELECT setting_value FROM settings WHERE setting_key='joam_setup_token_used'")->fetchColumn();
        if (is_string($usedToken) && hash_equals($usedToken, $tokenHash)) throw new DomainException('This setup token has already been used.');

        payment_install_schema($pdo);
        payment_install_recipient_details($pdo);
        seed_store($pdo);

        $pdo->beginTransaction();
        $admin = $pdo->prepare('INSERT INTO admins (name,email,password) VALUES (?,?,?) ON DUPLICATE KEY UPDATE password=?');
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $admin->execute(['JOAM Admin', $email, $hash, $hash]);
        $pdo->prepare('DELETE FROM admins WHERE email IN (?,?)')->execute(JOAM_DEFAULT_ADMINS);
        payment_store_setting($pdo, 'joam_setup_token_used', $tokenHash);
        payment_store_setting($pdo, 'joam_schema_version', '1');
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
    }
}

function seed_store(PDO $pdo): void {
    $settings = [
        'store_name' => 'JOAM Collection', 'store_description' => 'Heritage forms, modern confidence.',
        'contact_phone' => '+2348149590180 & +2348105027296', 'contact_email' => 'hello@joamcollection.com',
        'store_address' => 'Plot 25 Block 28 Kemta Housing Estate, Idi-Aba, Abeokuta, Ogun State, Nigeria.', 'currency' => '&#8358;',
        'instagram' => '@joamcollection'
    ];
    $saveSetting = $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_key=setting_key');
    foreach ($settings as $key => $value) $saveSetting->execute([$key, $value]);

    if ((int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() !== 0
        || (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() !== 0) {
        return;
    }

    $pdo->beginTransaction();
    try {
        $categories = [];
        $category = $pdo->prepare('INSERT INTO categories (name,description) VALUES (?,?)');
        foreach ([
            ['Shirts', 'Classic and statement shirts for every occasion.'],
            ['Trousers', 'Tailored and relaxed bottoms to complete the look.'],
            ['Casuals', 'Polos, roundnecks, jeans, joggers, hoodies, and easy sets.'],
            ['Native', 'Heritage-inspired native sets and embroidered tunics.'],
        ] as [$name, $description]) {
            $category->execute([$name, $description]);
            $categories[$name] = (int)$pdo->lastInsertId();
        }
        $products = [
            ['Sky Blue Oxford', 'A simple sky blue button-down that always earns its place.', 'Shirts', 35500, null, 'Sky blue', 'WhatsApp Image 2026-11-16 at 1.06.18 PM (2).jpeg', 'S,M,L,XL,2XL,3XL,4XL', 'Men', 0, 1],
            ['Ivory Fine Stripe Shirt', 'A refined ivory stripe shirt for considered occasions.', 'Shirts', 39500, null, 'Ivory stripe', 'WhatsApp Image 2026-11-16 at 1.06.21 PM (3).jpeg', 'S,M,L,XL,2XL,3XL,4XL', 'Men', 0, 1],
            ['Navy Grey Joggers', 'Easy navy joggers with a versatile grey contrast panel.', 'Trousers', 24500, null, 'Navy and grey', 'navy-grey-tracksuit.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Unisex', 0, 1],
            ['Ice Stripe Joggers', 'A streamlined light jogger with black and crimson stripe details.', 'Trousers', 26500, null, 'Ice, black and crimson', 'ice-stripe-tracksuit.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Unisex', 0, 1],
            ['Royal Blue Asymmetric Set', 'A two-tone native set with a sculptural printed panel and matching trousers.', 'Native', 52500, null, 'Royal blue and ink', 'royal-blue-native-set.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Men', 1, 1],
            ['Olive Ceremony Set', 'A refined olive native set with tonal woven stripes and cap.', 'Native', 49500, null, 'Olive green', 'olive-native-set.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Men', 1, 1],
            ['Crimson Noir Set', 'A black native set enlivened by a rich crimson central panel.', 'Native', 55000, null, 'Crimson and black', 'crimson-noir-native-set.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Men', 1, 1],
            ['Amber Indigo Statement Set', 'A striking amber print and indigo panel set with coordinated trousers.', 'Native', 56000, null, 'Amber and indigo', 'amber-indigo-native-set.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Men', 1, 1],
            ['Ivory Woven Tunic', 'A short-sleeve ivory tunic detailed with a geometric chest embroidery.', 'Native', 32000, null, 'Ivory and charcoal', 'ivory-heritage-tunic.jpeg', 'S,M,L,XL,2XL,3XL,4XL', 'Men', 0, 1],
            ['Midnight Gold Tunic', 'A deep midnight tunic with a gold woven placket and pocket detail.', 'Native', 34000, null, 'Midnight and gold', 'midnight-heritage-tunic.jpeg', 'S,M,L,XL,2XL,3XL,4XL', 'Men', 0, 1],
            ['Sand Stitch Tunic', 'A warm sand tunic finished with dark geometric embroidery.', 'Native', 33000, null, 'Sand and espresso', 'sand-heritage-tunic.jpeg', 'S,M,L,XL,2XL,3XL,4XL', 'Men', 0, 1],
            ['Coral Navy Track Set', 'A colour-block zip jacket and jogger set for an energetic everyday uniform.', 'Casuals', 44500, null, 'Coral, navy and white', 'coral-navy-tracksuit.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Unisex', 0, 1],
            ['Navy Grey Training Set', 'A navy hoodie set with light grey contrast panels.', 'Casuals', 43500, null, 'Navy and grey', 'navy-grey-tracksuit.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Unisex', 0, 1],
            ['Ice Stripe Zip Set', 'A light zip-neck tracksuit with graphic black and crimson stripes.', 'Casuals', 46000, null, 'Ice, black and crimson', 'ice-stripe-tracksuit.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Unisex', 0, 1],
            ['Emerald Varsity Set', 'A rich green hooded set with bright varsity-inspired trim.', 'Casuals', 46500, null, 'Emerald and white', 'emerald-varsity-set.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Men', 0, 1],
            ['White Trim Zip Polo', 'A crisp white polo with dark trim, a stand collar, and a neat zip placket.', 'Casuals', 24500, null, 'White and black', 'white-zip-polo.jpeg', 'S,M,L,XL,2XL,3XL,4XL,5XL,6XL,7XL,8XL', 'Men', 0, 1],
            ['King & Queen Lounge Set', 'A coordinated sky-blue hoodie and jogger set for two.', 'Casuals', 69000, null, 'Sky blue', 'king-queen-lounge-set.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Unisex', 0, 1],
            ['Navy Chevron Hoodie', 'A navy and white chevron hoodie with a clean athletic profile.', 'Casuals', 28500, null, 'Navy and white', 'navy-chevron-hoodie.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Unisex', 0, 1],
            ['Slate Family Lounge Set', 'Matching slate hoodies and joggers for a coordinated family moment.', 'Casuals', 74500, null, 'Slate blue', 'slate-family-lounge-set.jpeg', 'M,L,XL,2XL,3XL,4XL', 'Unisex', 0, 1]
        ];
        $sql = 'INSERT INTO products (category_id,name,description,price,discount_price,stock,gender,sizes,colors,image,is_featured,is_new,status) VALUES (?,?,?,?,?,?,?,?,?,?,?, ?,"active")';
        $statement = $pdo->prepare($sql);
        foreach ($products as $index => $product) {
            [$name, $description, $category, $price, $salePrice, $colour, $image, $sizes, $gender, $featured, $isNew] = $product;
            $statement->execute([$categories[$category], $name, $description, $price, $salePrice, 12 + ($index % 9), $gender, $sizes, $colour, 'assets/' . $image, $featured, $isNew]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

