<?php
if (!defined('APP_PRIVATE')) { http_response_code(404); exit; }

$page = $_GET['page'] ?? 'home';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_cart') {
        $id = (int)($_POST['product_id'] ?? 0);
        $product = db()->prepare('SELECT * FROM products WHERE id=? AND status="active"'); $product->execute([$id]); $product = $product->fetch();
        $size = trim($_POST['size'] ?? ''); $color = trim($_POST['color'] ?? ''); $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        if (!$product || $product['stock'] < 1) flash('notice', 'Sorry, this item is currently unavailable.');
        else {
            $key = $id . '|' . $size . '|' . $color; $existing = $_SESSION['cart'][$key]['quantity'] ?? 0;
            $_SESSION['cart'][$key] = ['product_id'=>$id,'size'=>$size,'color'=>$color,'quantity'=>min($quantity + $existing, (int)$product['stock'])];
            flash('notice', $product['name'] . ' is in your bag.');
        }
        $returnTo = $_POST['return_to'] ?? '';
        redirect(is_string($returnTo) && preg_match('/\Aindex\.php\?page=product&id=\d+\z/', $returnTo)
            ? $returnTo : 'index.php?page=cart');
    }
}

if ($page === 'home') home_page();
elseif ($page === 'shop' || $page === 'new') shop_page($page === 'new');
elseif ($page === 'product') product_page();
elseif ($page === 'confirmation') confirmation_page();
elseif ($page === 'size-guide') size_guide_page();
elseif ($page === 'contact') contact_page();
elseif ($page === 'about') information_page($page);
else { http_response_code(404); render_header('Not found'); echo '<section class="empty-state"><p class="eyebrow">404</p><h1>That page slipped away.</h1><a class="button" href="index.php">Back home</a></section>'; render_footer(); }

function home_page(): void {
    $pdo = db(); $categories=$pdo->query("SELECT * FROM categories WHERE active=1 AND name IN ('Shirts','Trousers','Casuals','Native') ORDER BY FIELD(name,'Shirts','Trousers','Casuals','Native')")->fetchAll();
    $featured=$pdo->query('SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.status="active" AND p.is_featured=1 ORDER BY p.created_at DESC LIMIT 4')->fetchAll();
    $new=$pdo->query('SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.status="active" AND p.is_new=1 ORDER BY p.created_at DESC LIMIT 4')->fetchAll();
    render_header(); ?>
    <section class="hero"><div class="hero-copy"><p class="eyebrow">JOAM COLLECTION · HERITAGE IN MOTION</p><h1>Dress with<br><i>distinction.</i></h1><p>Native sets, heritage tunics, and coordinated essentials that make an entrance without saying a word.</p><div class="button-row"><a class="button" href="index.php?page=shop">Shop the collection <span>→</span></a><a class="text-link" href="#collections">Explore categories <span>↓</span></a></div></div><div class="hero-image"><div class="hero-image-caption">Every piece carries a <em>signature.</em></div></div><div class="hero-orbit">NEW<br>JOAM<br><b>✦</b></div></section>
    <section class="section category-section" id="collections"><div class="section-heading"><div><p class="eyebrow">THE JOAM WARDROBE</p><h2>Made for every <i>entrance.</i></h2></div><a class="text-link" href="index.php?page=shop">View all pieces →</a></div><div class="category-grid"><?php foreach($categories as $index=>$c): ?><a href="index.php?page=shop&category=<?=urlencode($c['name'])?>" class="category-card cat-<?=$index%6?>"><span><?=h($c['name'])?></span><small><?=h($c['description'])?></small><b>↗</b></a><?php endforeach; ?></div></section>
    <section class="section products-section"><div class="section-heading"><div><p class="eyebrow">THE SIGNATURE EDIT</p><h2>Designed to be <i>remembered.</i></h2></div><a class="text-link" href="index.php?page=shop">Shop the edit →</a></div><div class="product-grid"><?php foreach($featured as $product) product_card($product); ?></div></section>
    <section class="editorial"><div class="editorial-photo"></div><div class="editorial-copy"><p class="eyebrow">THE JOAM POINT OF VIEW</p><h2>Rooted in craft. <i>Ready for now.</i></h2><p>JOAM brings modern energy to heritage forms, from expressive native pieces to polished everyday layers.</p><a class="button light" href="index.php?page=shop&category=Native">Explore native <span>→</span></a></div></section>
    <section class="section products-section"><div class="section-heading"><div><p class="eyebrow">JUST LANDED</p><h2>New to the <i>royal edit.</i></h2></div><a class="text-link" href="index.php?page=new">See new arrivals →</a></div><div class="product-grid"><?php foreach($new as $product) product_card($product); ?></div></section>
    <section class="values"><article><span>01</span><h3>Signature detail</h3><p>Distinct prints, trims, and embroidery with purpose.</p></article><article><span>02</span><h3>Heritage, reworked</h3><p>Traditional references expressed with a modern eye.</p></article><article><span>03</span><h3>Comfort in form</h3><p>Pieces meant to move with every occasion.</p></article><article><span>04</span><h3>Find your fit</h3><p>Clear garment measurements for confident ordering.</p></article></section>
    <section class="cta"><p class="eyebrow">THE JOAM COLLECTION</p><h2>Make every entrance<br><i>your own.</i></h2><div class="button-row center"><a class="button" href="index.php?page=shop">Enter the collection <span>→</span></a><a class="text-link" href="index.php?page=size-guide">View size guide</a></div></section>
    <?php render_footer();
}

function product_card(array $p): void { $price=product_price($p); $discount=$p['discount_price'] !== null ? round((1-$price/(float)$p['price'])*100) : 0; ?>
    <article class="product-card"><a class="product-image" href="index.php?page=product&id=<?=$p['id']?>"><img src="<?=h($p['image'])?>" alt="<?=h($p['name'])?>" loading="lazy"><?php if($p['stock'] < 1): ?><span class="product-badge sold">Sold out</span><?php elseif($p['is_new']): ?><span class="product-badge">New</span><?php endif; ?><button type="button" class="wishlist" aria-label="Save item">♡</button></a><div class="product-details"><p><?=h($p['category'])?></p><h3><a href="index.php?page=product&id=<?=$p['id']?>"><?=h($p['name'])?></a></h3><div class="price"><?php if($discount): ?><del><?=money((float)$p['price'])?></del><span><?=money($price)?></span><small>-<?=$discount?>%</small><?php else: ?><span><?=money($price)?></span><?php endif; ?></div><form method="post" class="card-cart"><?=csrf_input()?><input type="hidden" name="action" value="add_cart"><input type="hidden" name="product_id" value="<?=$p['id']?>"><input type="hidden" name="return_to" value="index.php?page=shop"><button <?=$p['stock'] < 1 ? 'disabled' : ''?>><?=$p['stock'] < 1 ? 'Unavailable' : 'Add to bag +'?></button><a href="index.php?page=product&id=<?=$p['id']?>">Quick view</a></form></div></article>
<?php }

function shop_page(bool $onlyNew): void {
    $pdo=db(); $categories=$pdo->query('SELECT name FROM categories WHERE active=1 ORDER BY name')->fetchAll(); $where=['p.status="active"']; $params=[];
    if ($onlyNew) $where[]='p.is_new=1';
    $query=trim($_GET['q'] ?? ''); if($query !== '') { $where[]='(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)'; $params=array_merge($params, ["%$query%","%$query%","%$query%"]); }
    $category=trim($_GET['category'] ?? ''); if($category !== '') { $where[]='c.name=?'; $params[]=$category; }
    $gender=trim($_GET['gender'] ?? ''); if($gender !== '') { $where[]='p.gender=?'; $params[]=$gender; }
    $sort=$_GET['sort'] ?? 'newest'; $ordering=['low'=>'COALESCE(p.discount_price,p.price) ASC','high'=>'COALESCE(p.discount_price,p.price) DESC','popular'=>'p.views DESC','newest'=>'p.created_at DESC'];
    $stmt=$pdo->prepare('SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE '.implode(' AND ',$where).' ORDER BY '.($ordering[$sort]??$ordering['newest'])); $stmt->execute($params); $products=$stmt->fetchAll();
    render_header($onlyNew ? 'New Arrivals' : 'Shop'); ?>
    <section class="shop-intro"><p class="eyebrow"><?=$onlyNew ? 'JUST IN / THE ROYAL EDIT' : 'THE JOAM COLLECTION'?></p><h1><?=$onlyNew ? 'New <i>arrivals.</i>' : 'Wear your <i>signature.</i>'?></h1><p><?=$onlyNew ? 'Fresh native sets, coordinated layers, and essential pieces made to stand apart.' : 'Native sets, heritage tunics, coordinated tracksuits, and refined staples—each selected for an unmistakable finish.'?></p></section>
    <section class="shop-layout"><aside class="filters"><form method="get"><input type="hidden" name="page" value="<?=$onlyNew?'new':'shop'?>"><label>Search<input name="q" value="<?=h($query)?>" placeholder="Find a set, tunic, polo..."></label><label>Category<select name="category"><option value="">All categories</option><?php foreach($categories as $c): ?><option <?=$category===$c['name']?'selected':''?>><?=h($c['name'])?></option><?php endforeach;?></select></label><label>For<select name="gender"><option value="">Everyone</option><?php foreach(['Women','Men','Unisex'] as $g): ?><option <?=$gender===$g?'selected':''?>><?=$g?></option><?php endforeach;?></select></label><label>Sort by<select name="sort"><option value="newest" <?=$sort==='newest'?'selected':''?>>Newest</option><option value="low" <?=$sort==='low'?'selected':''?>>Price: low to high</option><option value="high" <?=$sort==='high'?'selected':''?>>Price: high to low</option><option value="popular" <?=$sort==='popular'?'selected':''?>>Most loved</option></select></label><button class="button">Apply filters</button></form></aside><div class="shop-products"><div class="results-bar"><span><?=count($products)?> pieces in the collection</span><button class="filter-toggle">Filter +</button></div><?php if($products): ?><div class="product-grid"><?php foreach($products as $product) product_card($product); ?></div><?php else: ?><div class="empty-state"><p class="eyebrow">no matches yet</p><h2>Try a different <i>search.</i></h2><a class="button" href="index.php?page=shop">See all products</a></div><?php endif;?></div></section>
    <?php render_footer();
}

function product_page(): void {
    $id=(int)($_GET['id']??0); $stmt=db()->prepare('SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.status="active"'); $stmt->execute([$id]); $p=$stmt->fetch(); if(!$p){redirect('index.php?page=shop');} db()->prepare('UPDATE products SET views=views+1 WHERE id=?')->execute([$id]);
    $images=db()->prepare('SELECT path FROM product_images WHERE product_id=?');$images->execute([$id]);$images=$images->fetchAll(); $sizes=array_filter(array_map('trim',explode(',',$p['sizes']??'')));$colors=array_filter(array_map('trim',explode(',',$p['colors']??'')));$price=product_price($p); $discount=$p['discount_price']!==null?round((1-$price/(float)$p['price'])*100):0;
    render_header($p['name']); ?>
    <section class="crumbs"><a href="index.php">Home</a> / <a href="index.php?page=shop">Shop</a> / <?=h($p['category'])?></section><section class="product-page"><div class="product-gallery"><div class="main-product-photo"><img src="<?=h($p['image'])?>" alt="<?=h($p['name'])?>"><?php if($p['stock']<1):?><span class="product-badge sold">Out of stock</span><?php endif;?></div><?php if($images):?><div class="thumbs"><img src="<?=h($p['image'])?>" alt=""><!-- Additional uploaded product images --><?php foreach($images as $image):?><img src="<?=h($image['path'])?>" alt="<?=h($p['name'])?> detail"><?php endforeach;?></div><?php endif;?></div><div class="product-info"><p class="eyebrow"><?=h($p['category'])?> · <?=h($p['gender'])?></p><h1><?=h($p['name'])?></h1><div class="price large"><?php if($discount):?><del><?=money((float)$p['price'])?></del><?php endif;?><span><?=money($price)?></span><?php if($discount):?><small>Save <?=$discount?>%</small><?php endif;?></div><p class="product-description"><?=nl2br(h($p['description']))?></p><div class="stock <?=$p['stock']<1?'none':''?>"><?=$p['stock']<1?'Out of stock':$p['stock'].' currently available'?></div><form method="post" class="product-form"><?=csrf_input()?><input type="hidden" name="action" value="add_cart"><input type="hidden" name="product_id" value="<?=$p['id']?>"><input type="hidden" name="return_to" value="index.php?page=product&id=<?=$p['id']?>"><?php if($sizes):?><fieldset><legend>Choose size</legend><div class="option-pills"><?php foreach($sizes as $i=>$size):?><label><input type="radio" name="size" value="<?=h($size)?>" <?=$i===0?'checked':''?>><span><?=h($size)?></span></label><?php endforeach;?></div></fieldset><?php endif;?><?php if($colors):?><fieldset><legend>Choose colour</legend><div class="option-pills colors"><?php foreach($colors as $i=>$color):?><label><input type="radio" name="color" value="<?=h($color)?>" <?=$i===0?'checked':''?>><span><?=h($color)?></span></label><?php endforeach;?></div></fieldset><?php endif;?><div class="purchase-row"><label class="quantity-control"><button type="button" data-qty="minus">−</button><input name="quantity" value="1" min="1" max="<?=$p['stock']?>" type="number"><button type="button" data-qty="plus">+</button></label><button class="button" <?=$p['stock']<1?'disabled':''?>><?=$p['stock']<1?'Currently unavailable':'Add to bag'?> <span>→</span></button></div></form><div class="product-promises"><span>✦ Secure, simple checkout</span><span>↗ Delivery tailored to you</span></div></div></section>
    <?php render_footer();
}

function confirmation_page(): void {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (empty($_SESSION['confirmed_orders'][$id])) {
        http_response_code(404);
        render_header('Order unavailable');
        echo '<section class="empty-state"><p>This order confirmation is unavailable in this browser. Contact JOAM for help.</p></section>';
        render_footer();
        return;
    }
    $stmt = db()->prepare("SELECT o.*,c.full_name,c.phone FROM orders o JOIN customers c ON c.id=o.customer_id WHERE o.id=? AND o.payment_status IN ('paid','paid_review')");
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    if (!$order) redirect('index.php');
    $items = db()->prepare('SELECT * FROM order_items WHERE order_id=?');
    $items->execute([$id]);
    render_header('Order received'); ?>
    <section class="confirmation"><div class="checkmark">✓</div><p class="eyebrow">order received</p><h1>Payment <i>received.</i></h1><p>Thank you, <?=h(explode(' ', $order['full_name'])[0])?>. <?= $order['payment_status'] === 'paid_review' ? 'We are checking availability and will contact you with next steps.' : 'We will contact you to confirm delivery.' ?></p><div class="confirmation-number">Order <b><?=h($order['order_number'])?></b><span class="status <?=order_status_class($order['status'])?>"><?=h($order['status'])?></span></div><div class="confirmation-grid"><section><h3>Order details</h3><?php foreach($items->fetchAll() as $item):?><div><span><?=h($item['product_name'])?> × <?=$item['quantity']?></span><b><?=money((float)$item['subtotal'])?></b></div><?php endforeach;?><div class="total"><span>Total</span><b><?=money((float)$order['total'])?></b></div></section><section><h3>Delivery to</h3><p><?=h($order['full_name'])?><br><?=h($order['address'])?><br><?=h($order['city'])?>, <?=h($order['state'])?><br><?=h($order['phone'])?></p><small>Ordered <?=date('F j, Y',strtotime($order['created_at']))?></small></section></div><a class="button" href="index.php?page=shop">Keep exploring <span>→</span></a></section>
    <?php render_footer(); }

function size_guide_page(): void { render_header('Size Guide'); ?>
    <section class="size-guide-hero"><p class="eyebrow">THE JOAM FIT GUIDE</p><h1>Find your <i>perfect fit.</i></h1><p>Our measurements are taken from the garment, not the body. Lay a piece you already love flat, compare its measurements to the relevant chart, and choose the closest size.</p></section>
    <section class="size-guide-content"><div class="size-guide-note"><span>How to measure</span><p>Use a soft tape measure. For a more relaxed fit, select the next size up. Allow 1–3 cm variation for handmade and cut-to-order pieces.</p><a class="text-link" href="index.php?page=contact">Need fit help? Contact JOAM</a></div><div class="size-guide-grid"><figure><a href="assets/size-chart-activewear.jpeg" target="_blank" rel="noopener"><img src="assets/size-chart-activewear.jpeg" alt="Tracksuit and hoodie size chart with garment measurement diagram" loading="lazy"></a><figcaption><b>Tracksuits &amp; hoodies</b><span>Sizes M–4XL · measurements in cm and inches</span></figcaption></figure><figure><a href="assets/size-chart-native-sets.jpeg" target="_blank" rel="noopener"><img src="assets/size-chart-native-sets.jpeg" alt="Native set size chart with shoulder, chest, waist and trouser measurements" loading="lazy"></a><figcaption><b>Native sets</b><span>Sizes M–4XL · shirt and trouser measurements</span></figcaption></figure><figure><a href="assets/size-chart-heritage-tunics.jpeg" target="_blank" rel="noopener"><img src="assets/size-chart-heritage-tunics.jpeg" alt="Heritage tunic size chart with chest, waist, shoulder and sleeve measurements" loading="lazy"></a><figcaption><b>Heritage tunics</b><span>Sizes XS–8XL · measurements in cm and inches</span></figcaption></figure><figure><a href="assets/size-chart-polos.jpeg" target="_blank" rel="noopener"><img src="assets/size-chart-polos.jpeg" alt="Polo shirt size chart with shoulder, chest, waist, length and sleeve measurements" loading="lazy"></a><figcaption><b>Polos</b><span>Sizes S–8XL · measurements in cm</span></figcaption></figure></div></section>
    <section class="size-guide-callout"><img src="assets/joam-logo.jpeg" alt="JOAM Collection crest"><div><p class="eyebrow">CONFIDENTLY JOAM</p><h2>Fit is part of the <i>statement.</i></h2><p>Each collection has its own proportions. Always use the chart shown here rather than a size from another brand.</p></div></section>
    <?php render_footer(); }

function contact_page(): void { render_header('Contact'); ?>
    <section class="contact-page"><p class="eyebrow">SAY HELLO</p><h1>We would <i>love to hear from you.</i></h1><div class="contact-columns"><p>Have a question about an order, size, or one of the pieces in the collection? Our team is here to help.</p><div class="contact-details"><h3>Visit or message JOAM</h3><p><strong>JOAM Collection</strong><br>Plot 25 Block 28 Kemta Housing Estate<br>Idi-Aba, Abeokuta, Ogun State<br>Nigeria</p><p><strong>Call or WhatsApp</strong><br><a href="tel:+2348149590180">+234 814 959 0180</a><br><a href="tel:+2348105027296">+234 810 502 7296</a></p><p><strong>Email</strong><br><a href="mailto:<?=h(setting('contact_email'))?>"><?=h(setting('contact_email'))?></a></p></div></div></section>
    <?php render_footer(); }

function information_page(string $page): void { render_header(ucfirst($page)); $isContact=$page==='contact'; ?>
    <section class="info-page"><p class="eyebrow"><?=$isContact?'SAY HELLO':'THE JOAM STORY'?></p><h1><?=$isContact?'We would <i>love to hear from you.</i>':'Modern essentials, <i>made to be lived in.</i>'?></h1><div class="info-columns"><p><?= $isContact ? 'Have a question about an order, size, or one of the pieces in the collection? Our team is here to help.' : 'JOAM is a contemporary menswear collection built around expressive shirting and everyday ease. We select confident patterns, grounded colour, and clean proportions that make getting dressed feel simple.' ?></p><div><h3><?=$isContact?'Contact':'Delivery & returns'?></h3><?php if($isContact):?><p><?=h(setting('contact_email'))?><br><?=h(setting('contact_phone'))?><br><?=h(setting('store_address'))?></p><?php else:?><p>Please <a href="index.php?page=contact">contact JOAM</a> for delivery estimates and help with returns or exchanges.</p><?php endif;?></div></div></section>
    <?php render_footer(); }
