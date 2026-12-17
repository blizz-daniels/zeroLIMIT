<?php
declare(strict_types=1);

/* Monetary arithmetic stays in integer kobo until the database/display boundary. */
function payment_decimal_to_kobo(string|int|float|null $value): int { $text=trim((string)$value);if(!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/',$text,$m))return 0;return ((int)$m[1]*100)+(int)str_pad($m[2]??'',2,'0'); }
function payment_kobo_to_naira(int $kobo): string { return number_format($kobo/100,2,'.',''); }
function payment_amount_text(int $kobo): string { return (function_exists('currency_symbol') ? currency_symbol() : '₦') . number_format($kobo / 100, 2); }
function payment_money_kobo(int $kobo): string { return htmlspecialchars(payment_amount_text($kobo), ENT_QUOTES, 'UTF-8'); }
function payment_percent_to_bps(string|int|float|null $value): int { $text=str_replace('%','',trim((string)$value));if(!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/',$text,$m))return 0;return ((int)$m[1]*100)+(int)str_pad($m[2]??'',2,'0'); }
function payment_ceil_div(int $n,int $d): int { return intdiv($n+$d-1,$d); }
function payment_setting(string $key,string $fallback): string { return function_exists('setting')?setting($key,$fallback):$fallback; }
function payment_fee_settings(): array { return ['service_bps'=>payment_percent_to_bps(payment_setting('service_charge_percent','5')),'paystack_bps'=>payment_percent_to_bps(payment_setting('paystack_fee_percent','1.5')),'fixed_kobo'=>payment_decimal_to_kobo(payment_setting('paystack_fee_fixed','100')),'waiver_threshold_kobo'=>payment_decimal_to_kobo(payment_setting('paystack_fee_waiver_threshold','2500')),'cap_kobo'=>payment_decimal_to_kobo(payment_setting('paystack_fee_cap','2000'))]; }
function payment_paystack_fee_kobo(int $gross,array $fees): int { $percentage=payment_ceil_div($gross*$fees['paystack_bps'],10000);$fixed=$gross<$fees['waiver_threshold_kobo']?0:$fees['fixed_kobo'];$fee=$percentage+$fixed;return $fees['cap_kobo']>0?min($fee,$fees['cap_kobo']):$fee; }

/* Finds the smallest amount G where G - PaystackFee(G) covers the net amount plus service charge. */
function payment_quote_with_target(int $baseKobo,int $serviceKobo): array {
    if($baseKobo<1)throw new InvalidArgumentException('The amount to receive must be greater than zero.');$fees=payment_fee_settings();if($fees['service_bps']<0||$fees['paystack_bps']<0||$fees['paystack_bps']>=10000)throw new RuntimeException('Payment fee settings are invalid.');
    $target=$baseKobo+$serviceKobo;$denominator=10000-$fees['paystack_bps'];$candidates=[$target,payment_ceil_div($target*10000,$denominator),payment_ceil_div(($target+$fees['fixed_kobo'])*10000,$denominator),$target+$fees['cap_kobo']];$gross=PHP_INT_MAX;
    foreach($candidates as $candidate){$candidate=max($target,$candidate);for($i=0;$i<25000;$i++,$candidate++){if($candidate-payment_paystack_fee_kobo($candidate,$fees)>=$target){$gross=min($gross,$candidate);break;}}}
    if($gross===PHP_INT_MAX)throw new RuntimeException('Could not calculate the customer payment total.');$paystack=payment_paystack_fee_kobo($gross,$fees);
    return ['base_kobo'=>$baseKobo,'service_kobo'=>$serviceKobo,'paystack_kobo'=>$paystack,'gross_kobo'=>$gross,'expected_net_kobo'=>$gross-$paystack-$serviceKobo,'charge_kobo'=>$gross-$baseKobo,'settings'=>$fees];
}
function payment_quote_kobo(int $baseKobo): array { $service=payment_ceil_div($baseKobo*payment_fee_settings()['service_bps'],10000);return payment_quote_with_target($baseKobo,$service); }
function payment_quote_naira(string|int|float $base): array { return payment_quote_kobo(payment_decimal_to_kobo($base)); }
function payment_customer_price(string|int|float $base): float { return (float)payment_kobo_to_naira(payment_quote_naira($base)['gross_kobo']); }

function payment_public_price_kobo(string|int|float $price): int {
    $kobo = payment_decimal_to_kobo($price);
    return $kobo > 0 ? payment_quote_kobo($kobo)['gross_kobo'] : 0;
}

function payment_store_setting(PDO $pdo,string $key,string $value): void { $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')->execute([$key,$value]); }
function payment_default_setting(PDO $pdo,string $key,string $value): void { $pdo->prepare('INSERT IGNORE INTO settings (setting_key,setting_value) VALUES (?,?)')->execute([$key,$value]); }
function payment_column_exists(PDO $pdo,string $table,string $column): bool { $stmt=$pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');$stmt->execute([$table,$column]);return (int)$stmt->fetchColumn()>0; }
function payment_add_column(PDO $pdo,string $table,string $column,string $definition): void { if(!payment_column_exists($pdo,$table,$column))$pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition"); }
function payment_install_schema(PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS payment_recipients (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,subaccount_code VARCHAR(100) NOT NULL UNIQUE,description VARCHAR(255) NULL,active TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $pdo->exec('CREATE TABLE IF NOT EXISTS payment_transactions (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id INT UNSIGNED NOT NULL,recipient_id INT UNSIGNED NULL,reference_code VARCHAR(100) NOT NULL UNIQUE,provider VARCHAR(30) NOT NULL DEFAULT "paystack",base_amount DECIMAL(12,2) NOT NULL,service_charge DECIMAL(12,2) NOT NULL,expected_paystack_fee DECIMAL(12,2) NOT NULL,gross_amount DECIMAL(12,2) NOT NULL,expected_net_amount DECIMAL(12,2) NOT NULL,actual_paystack_fee DECIMAL(12,2) NULL,status VARCHAR(30) NOT NULL DEFAULT "initialized",raw_response JSON NULL,paid_at DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,CONSTRAINT fk_payment_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    payment_add_column($pdo,'products','recipient_id','INT UNSIGNED NULL');foreach(['base_subtotal'=>'DECIMAL(12,2) NOT NULL DEFAULT 0','service_charge'=>'DECIMAL(12,2) NOT NULL DEFAULT 0','paystack_fee'=>'DECIMAL(12,2) NOT NULL DEFAULT 0','payment_total'=>'DECIMAL(12,2) NOT NULL DEFAULT 0','recipient_id'=>'INT UNSIGNED NULL','payment_status'=>'VARCHAR(30) NOT NULL DEFAULT "unpaid"','paystack_reference'=>'VARCHAR(100) NULL'] as $column=>$definition)payment_add_column($pdo,'orders',$column,$definition);
    foreach(['service_charge_percent'=>'5','paystack_fee_percent'=>'1.5','paystack_fee_fixed'=>'100','paystack_fee_waiver_threshold'=>'2500','paystack_fee_cap'=>'2000','paystack_public_key'=>'','paystack_secret_key'=>'','paystack_callback_url'=>''] as $key=>$value)payment_default_setting($pdo,$key,$value);
}
function payment_get_recipient(int $id): ?array { $stmt=db()->prepare('SELECT * FROM payment_recipients WHERE id=? AND active=1');$stmt->execute([$id]);return $stmt->fetch()?:null; }
function payment_key_matches_mode(string $value, string $type): bool {
    $mode = app_setting('paystack_mode');
    return in_array($mode, ['test', 'live'], true) && preg_match('/\A' . $type . '_' . $mode . '_[a-zA-Z0-9]+\z/', $value) === 1;
}
function payment_keys_ready(): bool {
    return payment_key_matches_mode(payment_setting('paystack_secret_key', ''), 'sk')
        && payment_key_matches_mode(payment_setting('paystack_public_key', ''), 'pk');
}
function payment_callback_url(): string {
    $origin = rtrim((string)app_setting('base_url'), '/');
    return $origin === '' ? trim(payment_setting('paystack_callback_url', '')) : $origin . '/paystack_callback.php';
}
function payment_api(string $method,string $endpoint,?array $payload=null): array { $secret=payment_setting('paystack_secret_key','');if(!payment_key_matches_mode($secret, 'sk'))throw new RuntimeException('Enter a valid Paystack secret key in Payment settings first.');if(!function_exists('curl_init'))throw new RuntimeException('The server needs PHP cURL enabled for Paystack payments.');$curl=curl_init('https://api.paystack.co'.$endpoint);curl_setopt_array($curl,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$secret,'Content-Type: application/json','Accept: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_SSL_VERIFYPEER=>true]);if($payload!==null)curl_setopt($curl,CURLOPT_POSTFIELDS,json_encode($payload,JSON_THROW_ON_ERROR));$body=curl_exec($curl);$code=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);$error=curl_error($curl);if($body===false||$error!=='')throw new RuntimeException('Could not contact Paystack. Please try again.');$decoded=json_decode($body,true);if($code<200||$code>=300||!is_array($decoded)||empty($decoded['status']))throw new RuntimeException($decoded['message']??'Paystack could not initialize this payment.');return $decoded; }
function payment_reference(string $order): string { return 'JOAM-'.preg_replace('/[^A-Za-z0-9]/','',$order).'-'.strtoupper(bin2hex(random_bytes(5))); }

function payment_find_transaction(string $reference): ?array {
    $query = db()->prepare('SELECT order_id,status FROM payment_transactions WHERE reference_code=?');
    $query->execute([$reference]);
    return $query->fetch() ?: null;
}

function payment_record_success(string $reference, array $data): ?int {
    if (($data['status'] ?? '') !== 'success' || ($data['reference'] ?? '') !== $reference
        || ($data['domain'] ?? '') !== app_setting('paystack_mode')) return null;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT pt.*,o.status order_status FROM payment_transactions pt JOIN orders o ON o.id=pt.order_id WHERE pt.reference_code=? FOR UPDATE');
        $query->execute([$reference]);
        $transaction = $query->fetch();
        if (!$transaction) return null;
        $orderId = (int)$transaction['order_id'];
        if ((int)($data['amount'] ?? 0) !== payment_decimal_to_kobo($transaction['gross_amount']) || ($data['currency'] ?? '') !== 'NGN') {
            throw new UnexpectedValueException('Paystack amount or currency mismatch for ' . $reference);
        }
        if (in_array($transaction['status'], ['success', 'paid_review'], true)) return $orderId;

        $items = $pdo->prepare('SELECT product_id,SUM(quantity) quantity FROM order_items WHERE order_id=? GROUP BY product_id ORDER BY product_id');
        $items->execute([$orderId]);
        $quantities = $items->fetchAll();
        $stock = $pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');
        $canFulfill = $quantities !== [] && $transaction['order_status'] !== 'Cancelled';
        foreach ($quantities as $item) {
            $stock->execute([$item['product_id']]);
            $available = $stock->fetchColumn();
            if ($available === false || (int)$available < (int)$item['quantity']) $canFulfill = false;
        }
        if ($canFulfill) {
            $reduce = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?');
            foreach ($quantities as $item) $reduce->execute([(int)$item['quantity'], $item['product_id']]);
        }
        $actualFee = isset($data['fees']) ? payment_kobo_to_naira((int)$data['fees']) : null;
        $pdo->prepare('UPDATE payment_transactions SET status=?,actual_paystack_fee=?,raw_response=NULL,paid_at=NOW() WHERE id=?')
            ->execute([$canFulfill ? 'success' : 'paid_review', $actualFee, $transaction['id']]);
        $orderStatus = $canFulfill && $transaction['order_status'] === 'Pending' ? 'Confirmed' : $transaction['order_status'];
        $pdo->prepare('UPDATE orders SET payment_status=?,status=? WHERE id=?')
            ->execute([$canFulfill ? 'paid' : 'paid_review', $orderStatus, $orderId]);
        $pdo->commit();
        return $orderId;
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}
