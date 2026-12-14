<?php

declare(strict_types=1);

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * DemoDataSeeder — Sinh dữ liệu giao dịch thực tế cho Shine Beauty (PostgreSQL).
 *
 * Phạm vi:
 *   - GIỮ NGUYÊN catalog hiện có (brands / categories / products do CosmeticsSeeder tạo).
 *   - Sinh: users (khách hàng), user_addresses, coupons, orders, order_items, payments,
 *     payment_transactions, product_reviews, wishlists, cart_items, chat_conversations, chat_messages.
 *
 * Idempotent:
 *   - Mọi INSERT dùng "ON CONFLICT DO NOTHING ... RETURNING".
 *   - Bảng con CHỈ được chèn cho bản ghi cha vừa được tạo trong lần chạy hiện tại
 *     → chạy lại nhiều lần không nhân bản, không lỗi trùng khóa.
 *   - Tất định: cùng SEED + cùng catalog ⇒ cùng một bộ dữ liệu (mã đơn, email, mã GD... không đổi).
 *   - Toàn bộ chạy trong 1 transaction: lỗi giữa chừng sẽ rollback sạch.
 *
 * Chạy:
 *   php artisan db:seed --class=DemoDataSeeder
 *   (Docker) docker exec laravel_app php artisan db:seed --class=DemoDataSeeder --force
 *
 * Mật khẩu mọi tài khoản khách demo: Lumina@2026
 */
class DemoDataSeeder extends Seeder
{
    // ===== Cấu hình quy mô =====
    private const SEED = 20261211;
    private const CUSTOMER_COUNT = 120;          // số khách hàng có tài khoản
    private const GUEST_ORDER_SHARE = 0.22;      // tỉ lệ đơn khách vãng lai (không đăng nhập)
    private const START_DATE = '2026-05-01 00:00:00';
    private const ANCHOR_DATE = '2026-12-10 22:00:00'; // "hiện tại" của bộ dữ liệu (cố định để tất định)
    private const DEMO_PASSWORD = 'Lumina@2026';
    private const ORDER_SEQ_START = 7001;        // DH{ymd}7001.. tránh trùng mã DH{ymd}{id} do app sinh
    private const PROVIDER_TX_BASE = 41_000_000; // id giao dịch SePay giả lập
    private const PAYMENT_TIMEOUT_MIN = 15;

    // ===== Hằng số nghiệp vụ (khớp CheckoutService) =====
    private const VAT_RATE = 0.10;
    private const FREE_SHIP_THRESHOLD = 900_000;

    private CarbonImmutable $start;
    private CarbonImmutable $anchor;

    /** @var array<int, array<string, mixed>> */
    private array $products = [];
    /** @var array<int, float> */
    private array $productWeights = [];
    /** @var array<int, string> category_id => slug */
    private array $categorySlugs = [];
    /** @var array<int, float> cumulative day weights */
    private array $dayCdf = [];
    private ?int $adminId = null;
    private string $adminName = 'Shine Beauty CSKH';
    private string $bankCode = 'VCB';
    private string $bankAccount = '1029384756';

    /** @var array<string, bool> */
    private array $usedEmails = [];
    /** @var array<string, bool> */
    private array $usedUsernames = [];
    /** @var array<string, bool> */
    private array $usedPhones = [];
    private int $providerTxSeq = 0;

    public function run(): void
    {
        mt_srand(self::SEED);
        $this->start = CarbonImmutable::parse(self::START_DATE);
        $this->anchor = CarbonImmutable::parse(self::ANCHOR_DATE);
        $this->bankCode = (string) config('services.vietqr.bank_id', 'VCB');
        $this->bankAccount = preg_replace('/\s+/', '', (string) config('services.vietqr.bank_account', '1029384756'));

        $this->loadCatalog();
        $this->buildDayDistribution();

        // ---- 1) Sinh toàn bộ dữ liệu trong bộ nhớ (thuần tất định, không phụ thuộc trạng thái DB) ----
        $coupons = $this->couponDefinitions();
        $customers = $this->generateCustomers();
        $orders = $this->generateOrders($customers);
        $this->assignOrderCodes($orders);
        $orphanTx = $this->generateStandaloneTransactions();
        $chatScripts = $this->generateChats($customers, $orders);

        // ---- 2) Ghi DB theo thứ tự phụ thuộc khóa ngoại, trong 1 transaction ----
        DB::transaction(function () use ($coupons, $customers, $orders, $orphanTx, $chatScripts): void {
            $stats = [];

            // 2.1 coupons (độc lập)
            $stats['coupons'] = count($this->insertIgnore('coupons', $coupons, 'code', 'code'));

            // 2.2 users (cha của addresses / orders / reviews / wishlists / carts / chat)
            $passwordHash = Hash::make(self::DEMO_PASSWORD);
            $userRows = array_map(fn (array $c): array => [
                'name' => $c['name'],
                'username' => $c['username'],
                'email' => $c['email'],
                'phone' => $c['phone'],
                'address' => $c['addresses'][0]['address'] ?? null,
                'email_verified_at' => $c['email_verified_at'],
                'password' => $passwordHash,
                'is_admin' => false,
                'role' => 'customer',
                'created_at' => $c['created_at'],
                'updated_at' => $c['updated_at'],
            ], $customers);
            $newUserIds = $this->insertIgnore('users', $userRows, null, 'email'); // email => id
            $stats['users'] = count($newUserIds);

            // 2.3 user_addresses (chỉ cho user mới tạo)
            $addrRows = [];
            foreach ($customers as $c) {
                if (!isset($newUserIds[$c['email']])) {
                    continue;
                }
                foreach ($c['addresses'] as $a) {
                    $addrRows[] = [
                        'user_id' => $newUserIds[$c['email']],
                        'label' => $a['label'],
                        'recipient_name' => $a['recipient_name'],
                        'recipient_phone' => $a['recipient_phone'],
                        'street_address' => $a['street_address'],
                        'ward' => $a['ward'],
                        'district' => $a['district'],
                        'province' => $a['province'],
                        'address' => $a['address'],
                        'is_default' => $a['is_default'],
                        'created_at' => $a['created_at'],
                        'updated_at' => $a['created_at'],
                    ];
                }
            }
            $stats['user_addresses'] = count($this->insertIgnore('user_addresses', $addrRows));

            // 2.4 orders (đơn của user mới + đơn khách vãng lai), conflict theo order_code
            $orderRows = [];
            foreach ($orders as $o) {
                $userId = null;
                if ($o['customer_email'] !== null) {
                    if (!isset($newUserIds[$o['customer_email']])) {
                        continue; // user đã tồn tại từ lần chạy trước → đơn của họ cũng đã có
                    }
                    $userId = $newUserIds[$o['customer_email']];
                }
                $orderRows[] = [
                    'order_code' => $o['order_code'],
                    'user_id' => $userId,
                    'customer_name' => $o['customer_name'],
                    'phone' => $o['phone'],
                    'address' => $o['address'],
                    'note' => $o['note'],
                    'payment_method' => $o['payment_method'],
                    'total_amount' => $o['total_amount'],
                    'status' => $o['status'],
                    'order_status' => $o['status'],
                    'coupon_code' => $o['coupon_code'],
                    'discount_amount' => $o['discount_amount'],
                    'payment_status' => $o['payment_status'],
                    'transaction_code' => $o['transaction_code'],
                    'paid_at' => $o['paid_at'],
                    'payment_expires_at' => $o['payment_expires_at'],
                    'created_at' => $this->ts($o['created_at']),
                    'updated_at' => $o['updated_at'],
                ];
            }
            $newOrderIds = $this->insertIgnore('orders', $orderRows, 'order_code', 'order_code'); // code => id
            $stats['orders'] = count($newOrderIds);

            // 2.5 order_items / payments / reviews (chỉ cho đơn mới tạo)
            $itemRows = [];
            $paymentRows = [];
            $reviewRows = [];
            foreach ($orders as $o) {
                $orderId = $newOrderIds[$o['order_code']] ?? null;
                if ($orderId === null) {
                    continue;
                }
                foreach ($o['items'] as $it) {
                    $itemRows[] = [
                        'order_id' => $orderId,
                        'product_id' => $it['product_id'],
                        'quantity' => $it['quantity'],
                        'price' => $it['price'],
                        'created_at' => $this->ts($o['created_at']),
                        'updated_at' => $this->ts($o['created_at']),
                    ];
                }
                if ($o['payment'] !== null) {
                    $paymentRows[] = ['order_id' => $orderId] + $o['payment'];
                }
                if ($o['customer_email'] !== null) {
                    foreach ($o['reviews'] as $r) {
                        $reviewRows[] = ['user_id' => $newUserIds[$o['customer_email']]] + $r;
                    }
                }
            }
            $stats['order_items'] = count($this->insertIgnore('order_items', $itemRows));
            $newPaymentIds = $this->insertIgnore('payments', $paymentRows, 'transfer_content', 'transfer_content');
            $stats['payments'] = count($newPaymentIds);

            // 2.6 payment_transactions: gắn với đơn/payment mới + giao dịch lẻ (không khớp đơn / tiền ra)
            $txRows = [];
            foreach ($orders as $o) {
                $orderId = $newOrderIds[$o['order_code']] ?? null;
                if ($orderId === null) {
                    continue;
                }
                foreach ($o['transactions'] as $tx) {
                    $txRows[] = [
                        'order_id' => $orderId,
                        'payment_id' => $newPaymentIds[$o['order_code']] ?? null,
                        'reconciled_by' => $tx['manual'] ? $this->adminId : null,
                    ] + $tx['row'];
                }
            }
            foreach ($orphanTx as $tx) {
                $txRows[] = ['order_id' => null, 'payment_id' => null, 'reconciled_by' => null] + $tx;
            }
            $stats['payment_transactions'] = count(
                $this->insertIgnore('payment_transactions', $txRows, 'provider_transaction_id', 'provider_transaction_id')
            );

            // 2.7 product_reviews (đã mua hàng + vài đánh giá không xác thực)
            foreach ($customers as $c) {
                if (isset($newUserIds[$c['email']])) {
                    foreach ($c['unverified_reviews'] as $r) {
                        $reviewRows[] = ['user_id' => $newUserIds[$c['email']]] + $r;
                    }
                }
            }
            $stats['product_reviews'] = count($this->insertIgnore('product_reviews', $reviewRows));

            // 2.8 wishlists & cart_items (unique user_id + product_id)
            $wishRows = [];
            $cartRows = [];
            foreach ($customers as $c) {
                $uid = $newUserIds[$c['email']] ?? null;
                if ($uid === null) {
                    continue;
                }
                foreach ($c['wishlist'] as $w) {
                    $wishRows[] = ['user_id' => $uid] + $w;
                }
                foreach ($c['cart'] as $ci) {
                    $cartRows[] = ['user_id' => $uid] + $ci;
                }
            }
            $stats['wishlists'] = count($this->insertIgnore('wishlists', $wishRows, 'user_id, product_id'));
            $stats['cart_items'] = count($this->insertIgnore('cart_items', $cartRows, 'user_id, product_id'));

            // 2.9 chat_conversations → chat_messages
            $stats['chat_conversations'] = 0;
            $stats['chat_messages'] = 0;
            foreach ($chatScripts as $conv) {
                $uid = null;
                if ($conv['customer_email'] !== null) {
                    $uid = $newUserIds[$conv['customer_email']] ?? null;
                    if ($uid === null || DB::table('chat_conversations')->where('user_id', $uid)->exists()) {
                        continue;
                    }
                }
                $convRow = [
                    'user_id' => $uid,
                    'guest_token' => $conv['guest_token'],
                    'guest_name' => $conv['guest_name'],
                    'guest_email' => $conv['guest_email'],
                    'last_message_at' => $conv['last_message_at'],
                    'unread_admin_count' => $conv['unread_admin_count'],
                    'unread_user_count' => $conv['unread_user_count'],
                    'created_at' => $conv['created_at'],
                    'updated_at' => $conv['last_message_at'],
                ];
                $inserted = $uid === null
                    ? $this->insertIgnore('chat_conversations', [$convRow], 'guest_token', 'guest_token')
                    : $this->insertIgnore('chat_conversations', [$convRow]);
                $convId = $inserted ? (int) reset($inserted) : null;
                if ($convId === null) {
                    continue;
                }
                $msgRows = array_map(fn (array $m): array => [
                    'conversation_id' => $convId,
                    'sender_type' => $m['sender_type'],
                    'sender_id' => $m['sender_type'] === 'admin' ? $this->adminId : ($m['sender_type'] === 'user' ? $uid : null),
                    'sender_name' => $m['sender_name'],
                    'message' => $m['message'],
                    'is_read' => $m['is_read'],
                    'created_at' => $m['created_at'],
                    'updated_at' => $m['created_at'],
                ], $conv['messages']);
                $stats['chat_conversations']++;
                $stats['chat_messages'] += count($this->insertIgnore('chat_messages', $msgRows));
            }

            // 2.10 Đồng bộ lại sequence (phòng trường hợp DB từng import dữ liệu có id thủ công)
            foreach (['users', 'user_addresses', 'coupons', 'orders', 'order_items', 'payments',
                'payment_transactions', 'product_reviews', 'wishlists', 'cart_items',
                'chat_conversations', 'chat_messages'] as $table) {
                DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), GREATEST((SELECT COALESCE(MAX(id), 0) FROM {$table}), 1))");
            }

            if ($this->command) {
                $this->command->info('DemoDataSeeder — số bản ghi MỚI được chèn:');
                $this->command->table(['Bảng', 'Mới'], array_map(null, array_keys($stats), array_values($stats)));
            }
        });
    }

    // =====================================================================
    // Catalog & phân phối
    // =====================================================================

    private function loadCatalog(): void
    {
        $products = DB::table('products')
            ->select(['id', 'sku', 'name', 'price', 'sale_price', 'category_id', 'is_best_seller', 'is_active'])
            ->orderBy('sku')
            ->get();

        if ($products->isEmpty()) {
            throw new RuntimeException('Chưa có sản phẩm. Hãy chạy CosmeticsSeeder trước (php artisan db:seed --class=CosmeticsSeeder).');
        }

        $this->categorySlugs = DB::table('categories')->pluck('slug', 'id')->map(fn ($s) => (string) $s)->all();

        $admin = DB::table('users')->where('role', 'admin')->orderBy('id')->first(['id', 'name']);
        $this->adminId = $admin?->id !== null ? (int) $admin->id : null;
        $this->adminName = $admin?->name ?: 'Shine Beauty CSKH';

        // Trọng số độ phổ biến: best-seller ×3.5, giá rẻ bán chạy hơn, thêm "đuôi dài" Zipf theo hạng ngẫu nhiên.
        $ranks = range(0, $products->count() - 1);
        $this->shuffle($ranks);
        $i = 0;
        foreach ($products as $p) {
            if (!$p->is_active) {
                $i++;
                continue;
            }
            $price = (int) ($p->sale_price ?? $p->price);
            $this->products[(int) $p->id] = [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
                'price' => $price,
                'list_price' => (int) $p->price,
                'category_id' => (int) $p->category_id,
                'category' => $this->categorySlugs[(int) $p->category_id] ?? '',
                'best' => (bool) $p->is_best_seller,
            ];
            $w = ($p->is_best_seller ? 3.5 : 1.0)
                * (1 / (($ranks[$i] + 2) ** 0.55))
                * ((700_000 / max($price, 200_000)) ** 0.35);
            $this->productWeights[(int) $p->id] = $w;
            $i++;
        }
    }

    /** Phân phối ngày đặt hàng: tăng trưởng dần + đỉnh ngày đôi (6.6 … 11.11), Black Friday, mùa Giáng sinh. */
    private function buildDayDistribution(): void
    {
        $days = (int) $this->start->diffInDays($this->anchor->startOfDay()) + 1;
        $sum = 0.0;
        for ($d = 0; $d < $days; $d++) {
            $date = $this->start->addDays($d);
            $md = $date->format('n-j');
            $w = 1.0 + 1.6 * ($d / max(1, $days - 1));
            if (in_array($md, ['6-6', '7-7', '8-8', '9-9', '10-10'], true)) {
                $w *= 2.6;
            }
            if ($md === '11-11') {
                $w *= 4.5;
            }
            if ($date->between('2026-11-27', '2026-11-30 23:59:59')) {
                $w *= 2.4;
            }
            if ($date->month === 12) {
                $w *= 1.4;
            }
            if ($date->isWeekend()) {
                $w *= 1.2;
            }
            $sum += $w;
            $this->dayCdf[$d] = $sum;
        }
    }

    private function randomOrderTime(): CarbonImmutable
    {
        $total = end($this->dayCdf);
        $r = $this->rand() * $total;
        $day = 0;
        foreach ($this->dayCdf as $d => $c) {
            if ($r <= $c) {
                $day = $d;
                break;
            }
        }
        // Giờ đặt hàng: cao điểm trưa và tối 19h-23h
        $hour = $this->weighted([
            0 => 2, 1 => 1, 2 => 0.5, 3 => 0.3, 4 => 0.3, 5 => 0.5, 6 => 1, 7 => 2, 8 => 3, 9 => 4, 10 => 4.5,
            11 => 5, 12 => 6, 13 => 5, 14 => 4, 15 => 4, 16 => 4, 17 => 4, 18 => 5, 19 => 6.5, 20 => 8,
            21 => 8.5, 22 => 7, 23 => 4,
        ]);
        $t = $this->start->addDays($day)->setTime($hour, mt_rand(0, 59), mt_rand(0, 59));

        return $t->greaterThan($this->anchor) ? $this->anchor->subMinutes(mt_rand(5, 600)) : $t;
    }

    // =====================================================================
    // Coupons
    // =====================================================================

    /** @return array<int, array<string, mixed>> */
    private function couponDefinitions(): array
    {
        $now = $this->ts($this->start);
        $defs = [
            ['LUMINA20', 20, 'Giảm 20% cho đơn từ 300.000₫ — Chào hè rực rỡ', 300_000, '2027-05-04', false],
            ['FLASHSALE30', 30, 'Flash sale ngày đôi — Giảm 30% cho đơn từ 800.000₫', 800_000, '2027-02-04', false],
            ['SKINCARE15', 15, 'Giảm 15% cho đơn chăm sóc da từ 250.000₫', 250_000, '2027-05-04', false],
            ['NEWMEMBER10', 10, 'Giảm 10% cho đơn đầu tiên của thành viên mới', 0, '2027-11-04', false],
            ['SALE1111', 12, 'Siêu sale 11.11 — Giảm 12% cho đơn từ 350.000₫', 350_000, '2026-11-12', false],
            ['BLACKFRIDAY25', 25, 'Black Friday — Giảm 25% cho đơn từ 600.000₫', 600_000, '2026-11-30', false],
            ['GIANGSINH2026', 15, 'Mùa Giáng sinh — Giảm 15% cho đơn từ 200.000₫', 200_000, '2027-01-02', true],
        ];

        return array_map(static fn (array $d): array => [
            'code' => $d[0],
            'discount_percent' => $d[1],
            'description' => $d[2],
            'min_order_amount' => $d[3],
            'expires_at' => $d[4],
            'is_active' => $d[5],
            'created_at' => $now,
            'updated_at' => $now,
        ], $defs);
    }

    /** Chọn coupon hợp lệ theo chiến dịch tại thời điểm đặt hàng (null nếu không dùng). */
    private function pickCoupon(CarbonImmutable $at, int $subtotal, bool $isFirstMemberOrder, bool $hasSkincare): ?array
    {
        $md = $at->format('n-j');
        $candidates = [];
        if (in_array($md, ['6-6', '7-7', '8-8', '9-9', '10-10'], true) && $subtotal >= 800_000) {
            $candidates[] = ['FLASHSALE30', 30, 0.75];
        }
        if ($at->between('2026-11-09', '2026-11-12 23:59:59') && $subtotal >= 350_000) {
            $candidates[] = ['SALE1111', 12, 0.65];
        }
        if ($at->between('2026-11-26', '2026-11-30 23:59:59') && $subtotal >= 600_000) {
            $candidates[] = ['BLACKFRIDAY25', 25, 0.7];
        }
        if ($at->between('2026-12-01', '2027-01-02') && $subtotal >= 200_000) {
            $candidates[] = ['GIANGSINH2026', 15, 0.5];
        }
        if ($at->between('2026-05-01', '2026-08-31 23:59:59') && $subtotal >= 300_000) {
            $candidates[] = ['LUMINA20', 20, 0.3];
        }
        if ($hasSkincare && $at->between('2026-09-01', '2026-10-31 23:59:59') && $subtotal >= 250_000) {
            $candidates[] = ['SKINCARE15', 15, 0.3];
        }
        if ($isFirstMemberOrder) {
            $candidates[] = ['NEWMEMBER10', 10, 0.45];
        }
        foreach ($candidates as [$code, $pct, $p]) {
            if ($this->chance($p)) {
                return ['code' => $code, 'percent' => $pct];
            }
        }

        return null;
    }

    // =====================================================================
    // Customers
    // =====================================================================

    /** @return array<int, array<string, mixed>> */
    private function generateCustomers(): array
    {
        $customers = [];
        for ($i = 0; $i < self::CUSTOMER_COUNT; $i++) {
            $person = $this->randomPerson();
            // Phân khúc lệch thực tế: VIP mua rất nhiều, phần lớn chỉ 0-1 đơn
            $segment = $this->weighted(['vip' => 8, 'repeat' => 22, 'one' => 32, 'none' => 38]);
            $orderCount = match ($segment) {
                'vip' => mt_rand(6, 15),
                'repeat' => mt_rand(2, 5),
                'one' => 1,
                default => 0,
            };

            $orderTimes = [];
            for ($k = 0; $k < $orderCount; $k++) {
                $orderTimes[] = $this->randomOrderTime();
            }
            usort($orderTimes, static fn ($a, $b) => $a <=> $b);

            $createdAt = $orderTimes
                ? $orderTimes[0]->subMinutes(mt_rand(3, 60 * 24 * 45))
                : $this->randomOrderTime()->subMinutes(mt_rand(0, 60 * 24 * 20));
            $createdAt = $createdAt->max(CarbonImmutable::parse('2026-03-01 08:00:00'));

            // Sổ địa chỉ
            $addrCount = $orderCount > 0 ? $this->weighted([1 => 65, 2 => 25, 3 => 10]) : ($this->chance(0.4) ? 1 : 0);
            $labels = ['Nhà riêng', $this->pick(['Văn phòng', 'Công ty']), $this->pick(['Nhà bố mẹ', 'Địa chỉ người thân', 'Ký túc xá'])];
            $addresses = [];
            $homeLoc = $this->randomLocality();
            for ($a = 0; $a < $addrCount; $a++) {
                $loc = $a === 0 ? $homeLoc : ($this->chance(0.7) ? $this->sameProvinceLocality($homeLoc) : $this->randomLocality());
                $recipient = $person['name'];
                $phone = $person['phone'];
                if ($labels[$a] !== 'Văn phòng' && $labels[$a] !== 'Công ty' && $a > 0 && $this->chance(0.5)) {
                    $relative = $this->randomPerson(false);
                    $recipient = $relative['name'];
                    $phone = $relative['phone'];
                }
                $addresses[] = $this->buildAddress($loc, $labels[$a], $recipient, $phone, $a === 0, $createdAt->addMinutes($a * mt_rand(10, 5000)));
            }

            $customers[] = $person + [
                'segment' => $segment,
                'order_times' => $orderTimes,
                'created_at' => $this->ts($createdAt),
                'created' => $createdAt,
                'updated_at' => $this->ts($createdAt),
                'email_verified_at' => $this->chance(0.88) ? $this->ts($createdAt->addMinutes(mt_rand(1, 180))) : null,
                'addresses' => $addresses,
                'wishlist' => [],
                'cart' => [],
                'unverified_reviews' => [],
            ];
        }

        // Wishlist / giỏ hàng / đánh giá không xác thực (mua tại cửa hàng)
        foreach ($customers as &$c) {
            if ($this->chance($c['segment'] === 'vip' ? 0.8 : 0.42)) {
                foreach ($this->pickProducts(mt_rand(1, 7), true) as $pid) {
                    $at = $this->randomBetween($c['created'], $this->anchor);
                    $c['wishlist'][] = ['product_id' => $pid, 'created_at' => $this->ts($at), 'updated_at' => $this->ts($at)];
                }
            }
            if ($this->chance(0.22)) {
                $from = $c['created']->max($this->anchor->subDays(20));
                foreach ($this->pickProducts(mt_rand(1, 3)) as $pid) {
                    $at = $this->randomBetween($from, $this->anchor);
                    $c['cart'][] = [
                        'product_id' => $pid,
                        'quantity' => $this->weighted([1 => 80, 2 => 17, 3 => 3]),
                        'created_at' => $this->ts($at),
                        'updated_at' => $this->ts($at),
                    ];
                }
            }
            if ($c['segment'] === 'none' && $this->chance(0.1)) {
                $pid = $this->pickProducts(1)[0];
                $at = $this->randomBetween($c['created'], $this->anchor);
                $rating = $this->weighted([5 => 50, 4 => 30, 3 => 12, 2 => 5, 1 => 3]);
                $c['unverified_reviews'][] = [
                    'product_id' => $pid,
                    'rating' => $rating,
                    'comment' => $this->reviewComment($rating, $this->products[$pid]['category'], 'Mua tại showroom, ') ,
                    'is_verified_purchase' => false,
                    'created_at' => $this->ts($at),
                    'updated_at' => $this->ts($at),
                ];
            }
        }
        unset($c);

        return $customers;
    }

    // =====================================================================
    // Orders (+ items, payment, transactions, reviews)
    // =====================================================================

    /** @return array<int, array<string, mixed>> */
    private function generateOrders(array $customers): array
    {
        $orders = [];
        $memberOrderTotal = 0;

        foreach ($customers as $c) {
            $reviewed = [];
            foreach ($c['order_times'] as $idx => $at) {
                $memberOrderTotal++;
                // Đa số giao về địa chỉ mặc định
                $addr = (count($c['addresses']) > 1 && $this->chance(0.18))
                    ? $this->pick(array_slice($c['addresses'], 1))
                    : $c['addresses'][0];
                $order = $this->buildOrder(
                    $at,
                    $c['email'],
                    $addr,
                    $c['segment'],
                    $idx === 0,
                    false
                );
                // Đánh giá cho đơn hoàn thành (VIP chăm review hơn), không review trùng sản phẩm
                if ($order['status'] === 'COMPLETED') {
                    foreach ($order['items'] as $it) {
                        if (isset($reviewed[$it['product_id']]) || !$this->chance($c['segment'] === 'vip' ? 0.42 : 0.3)) {
                            continue;
                        }
                        $reviewAt = $order['completed_at']->addHours(mt_rand(24, 24 * 21));
                        if ($reviewAt->greaterThan($this->anchor)) {
                            continue;
                        }
                        $reviewed[$it['product_id']] = true;
                        $rating = $this->weighted([5 => 55, 4 => 28, 3 => 10, 2 => 4, 1 => 3]);
                        $order['reviews'][] = [
                            'product_id' => $it['product_id'],
                            'rating' => $rating,
                            'comment' => $this->reviewComment($rating, $this->products[$it['product_id']]['category']),
                            'is_verified_purchase' => true,
                            'created_at' => $this->ts($reviewAt),
                            'updated_at' => $this->ts($reviewAt),
                        ];
                    }
                }
                $orders[] = $order;
            }
        }

        // Đơn khách vãng lai: một số khách quay lại mua bằng cùng số điện thoại
        $guestCount = (int) round($memberOrderTotal * self::GUEST_ORDER_SHARE / (1 - self::GUEST_ORDER_SHARE));
        $guests = [];
        for ($g = 0; $g < $guestCount; $g++) {
            if ($guests && $this->chance(0.12)) {
                $guest = $this->pick($guests);
            } else {
                $person = $this->randomPerson(false);
                $guest = ['person' => $person, 'address' => $this->buildAddress(
                    $this->randomLocality(), 'Nhà riêng', $person['name'], $person['phone'], true, $this->start
                )];
                $guests[] = $guest;
            }
            $orders[] = $this->buildOrder($this->randomOrderTime(), null, $guest['address'], 'guest', false, true);
        }

        usort($orders, static fn ($a, $b) => $a['created_at'] <=> $b['created_at']);

        return $orders;
    }

    private function buildOrder(CarbonImmutable $at, ?string $email, array $addr, string $segment, bool $firstMemberOrder, bool $isGuest): array
    {
        // --- Sản phẩm ---
        $itemCount = $this->weighted($segment === 'vip' ? [1 => 30, 2 => 32, 3 => 22, 4 => 11, 5 => 5] : [1 => 47, 2 => 30, 3 => 14, 4 => 6, 5 => 3]);
        $items = [];
        $subtotal = 0;
        $hasSkincare = false;
        foreach ($this->pickProducts($itemCount) as $pid) {
            $p = $this->products[$pid];
            $qty = $this->weighted([1 => 76, 2 => 19, 3 => 5]);
            $items[] = ['product_id' => $pid, 'quantity' => $qty, 'price' => $p['price']];
            $subtotal += $p['price'] * $qty;
            $hasSkincare = $hasSkincare || $p['category'] === 'cham-soc-da';
        }

        // --- Tiền: giảm giá → VAT 10% → phí ship theo vùng (giống CheckoutService) ---
        $coupon = $isGuest ? null : $this->pickCoupon($at, $subtotal, $firstMemberOrder, $hasSkincare);
        $discount = $coupon ? (int) round($subtotal * $coupon['percent'] / 100) : 0;
        $afterDiscount = $subtotal - $discount;
        $vat = (int) round($afterDiscount * self::VAT_RATE);
        [$shipFee, $shipLabel] = $this->shippingFee($afterDiscount, $addr['province'], $addr['district']);
        $total = $afterDiscount + $vat + $shipFee;

        $note = $this->chance(0.3) ? $this->pick([
            'Giao giờ hành chính giúp mình nhé.',
            'Gọi trước khi giao 15 phút giúp em.',
            'Gói quà giúp mình, có thiệp chúc mừng sinh nhật.',
            'Giao sau 18h, ban ngày mình đi làm.',
            'Để hàng ở quầy lễ tân tòa nhà giúp mình.',
            'Không gọi giờ trưa 12h-13h30 giúp em.',
            'Hàng tặng, đừng để hóa đơn trong hộp nhé shop.',
            'Kiểm tra date giúp mình, cảm ơn shop!',
        ]) : null;
        if ($shipFee > 0) {
            $note = $note ? "{$note} [Ship: {$shipLabel}]" : "[Ship: {$shipLabel}]";
        }

        // --- Phương thức thanh toán ---
        $method = $this->weighted($isGuest
            ? ['COD' => 70, 'BANK_TRANSFER' => 24, 'MOMO_QR' => 6]
            : ($segment === 'vip' ? ['COD' => 35, 'BANK_TRANSFER' => 50, 'MOMO_QR' => 15] : ['COD' => 52, 'BANK_TRANSFER' => 36, 'MOMO_QR' => 12]));
        $isQr = $method !== 'COD';

        // --- Trạng thái theo tuổi đơn ---
        $ageHours = $at->diffInHours($this->anchor);
        $cancelBoost = ($isGuest && !$isQr) ? 6 : 0;
        $status = $this->weighted(match (true) {
            $ageHours < 24 => ['PENDING' => 60, 'CONFIRMED' => 30, 'CANCELLED' => 10],
            $ageHours < 72 => ['PENDING' => 8, 'CONFIRMED' => 35, 'SHIPPING' => 47, 'CANCELLED' => 10],
            $ageHours < 24 * 7 => ['CONFIRMED' => 5, 'SHIPPING' => 35, 'COMPLETED' => 50, 'CANCELLED' => 10],
            default => ['COMPLETED' => 86 - $cancelBoost, 'CANCELLED' => 14 + $cancelBoost],
        });

        // --- Dòng thời gian xử lý ---
        $isProvince = !str_contains($addr['province'], 'Hồ Chí Minh') && !str_contains($addr['province'], 'Hà Nội');
        $confirmedAt = $this->capAnchor($at->addMinutes(mt_rand(20, 360)));
        $shippedAt = $this->capAnchor($confirmedAt->addHours(mt_rand(4, 26)));
        $completedAt = $this->capAnchor($shippedAt->addHours($isProvince ? mt_rand(48, 120) : mt_rand(12, 48)));
        $cancelledAt = $this->capAnchor($at->addMinutes(mt_rand(30, 60 * 36)));

        // --- Thanh toán ---
        $paymentStatus = 'UNPAID';
        $paidAt = null;
        $txCode = null;
        $payment = null;
        $transactions = [];
        $expiresAt = $isQr ? $at->addMinutes(self::PAYMENT_TIMEOUT_MIN) : null;

        if (!$isQr) {
            if ($status === 'COMPLETED') {
                $paymentStatus = 'PAID';
                $paidAt = $completedAt;
            }
        } else {
            $variant = match (true) {
                $status === 'CANCELLED' => 'EXPIRED',
                $status === 'PENDING' => $this->weighted(['UNDERPAID' => 65, 'OVERPAID' => 35]),
                default => $this->chance(0.05) ? 'MANUAL' : 'PAID',
            };
            if ($variant === 'EXPIRED') {
                $cancelledAt = $expiresAt->addMinutes(mt_rand(1, 30));
            }
            [$paymentStatus, $paidAt, $txCode, $payment, $transactions] = $this->buildQrPayment(
                $variant, $method, $at, $expiresAt, $total, $afterDiscount + $shipFee, $addr['recipient_name']
            );
            if ($paidAt !== null && $confirmedAt->lessThan($paidAt)) {
                $confirmedAt = $this->capAnchor($paidAt->addMinutes(mt_rand(1, 20)));
            }
        }

        $updatedAt = match ($status) {
            'PENDING' => $paidAt ?? $at,
            'CONFIRMED' => $confirmedAt,
            'SHIPPING' => $shippedAt,
            'COMPLETED' => $completedAt,
            'CANCELLED' => $cancelledAt,
        };

        return [
            'customer_email' => $email,
            'customer_name' => $addr['recipient_name'],
            'phone' => $addr['recipient_phone'],
            'address' => $addr['address'],
            'note' => $note,
            'payment_method' => $method,
            'total_amount' => $total,
            'status' => $status,
            'coupon_code' => $coupon['code'] ?? null,
            'discount_amount' => $discount,
            'payment_status' => $paymentStatus,
            'transaction_code' => $txCode,
            'paid_at' => $paidAt ? $this->ts($paidAt) : null,
            'payment_expires_at' => $expiresAt ? $this->ts($expiresAt) : null,
            'created_at' => $at,
            'updated_at' => $this->ts($updatedAt),
            'completed_at' => $completedAt,
            'items' => $items,
            'payment' => $payment,
            'transactions' => $transactions,
            'reviews' => [],
            'order_code' => null, // gán sau khi sắp xếp theo thời gian
        ];
    }

    /**
     * Sinh payment + giao dịch SePay cho đơn QR.
     *
     * @return array{0:string,1:?CarbonImmutable,2:?string,3:array<string,mixed>,4:array<int,array<string,mixed>>}
     */
    private function buildQrPayment(string $variant, string $method, CarbonImmutable $at, CarbonImmutable $expiresAt, int $total, int $totalWithoutVat, string $payer): array
    {
        $history = [];
        $txs = [];
        $received = 0;
        $paidAt = null;
        $ref = null;
        $note = null;
        $verifiedBy = null;
        $status = $variant;

        $txAt = $at->addMinutes(mt_rand(1, 12))->addSeconds(mt_rand(0, 59));

        switch ($variant) {
            case 'PAID':
                $received = $total;
                $paidAt = $txAt;
                $ref = $this->referenceCode($txAt);
                $history[] = $this->historyEntry('PENDING_PAYMENT', 'PAID', "Xác nhận thanh toán tự động qua SePay Webhook (Mã GD: {$ref}, Số tiền: {$total}₫).", null, $txAt);
                $txs[] = ['manual' => false, 'row' => $this->txRow($txAt, $total, '__CODE__', $payer, 'MATCHED_PAID', $ref)];
                if ($this->chance(0.03)) { // khách bấm chuyển 2 lần
                    $dupAt = $txAt->addMinutes(mt_rand(2, 40));
                    $txs[] = ['manual' => false, 'row' => $this->txRow($dupAt, $total, '__CODE__', $payer, 'ALREADY_PAID', $this->referenceCode($dupAt))];
                }
                break;

            case 'MANUAL': // chuyển dư → admin đối soát thủ công → PAID
                $extra = $this->pick([10_000, 20_000, 50_000, 100_000]);
                $received = $total + $extra;
                $ref = $this->referenceCode($txAt);
                $paidAt = $this->capAnchor($txAt->addMinutes(mt_rand(30, 600)));
                $status = 'PAID';
                $verifiedBy = $this->adminId;
                $note = 'Khách chuyển dư ' . number_format($extra, 0, ',', '.') . '₫, đã liên hệ hoàn lại phần chênh lệch qua tài khoản ngân hàng.';
                $history[] = $this->historyEntry('PENDING_PAYMENT', 'OVERPAID', "Nhận {$received}₫ qua SePay (Mã GD: {$ref}) — lớn hơn số tiền cần thanh toán {$total}₫.", null, $txAt);
                $history[] = $this->historyEntry('OVERPAID', 'PAID', $note, $this->adminId, $paidAt);
                $txs[] = ['manual' => true, 'row' => $this->txRow($txAt, $received, '__CODE__', $payer, 'MANUAL_RECONCILED', $ref, $paidAt, $note)];
                break;

            case 'UNDERPAID': // thường do khách quên cộng VAT / phí ship
                $received = $this->chance(0.6) ? $totalWithoutVat : $total - $this->pick([5_000, 10_000, 15_000, 30_000]);
                $ref = $this->referenceCode($txAt);
                $history[] = $this->historyEntry('PENDING_PAYMENT', 'UNDERPAID', "Nhận {$received}₫ qua SePay (Mã GD: {$ref}) — thiếu " . ($total - $received) . "₫ so với đơn hàng.", null, $txAt);
                $txs[] = ['manual' => false, 'row' => $this->txRow($txAt, $received, '__CODE__', $payer, 'UNDERPAID', $ref)];
                $ref = null;
                break;

            case 'OVERPAID':
                $received = $total + $this->pick([1_000, 10_000, 50_000, 100_000]);
                $ref = $this->referenceCode($txAt);
                $history[] = $this->historyEntry('PENDING_PAYMENT', 'OVERPAID', "Nhận {$received}₫ qua SePay (Mã GD: {$ref}) — lớn hơn số tiền cần thanh toán {$total}₫, chờ đối soát.", null, $txAt);
                $txs[] = ['manual' => false, 'row' => $this->txRow($txAt, $received, '__CODE__', $payer, 'OVERPAID', $ref)];
                $ref = null;
                break;

            case 'EXPIRED':
                $history[] = $this->historyEntry('PENDING_PAYMENT', 'EXPIRED', 'Hết thời gian thanh toán ' . self::PAYMENT_TIMEOUT_MIN . ' phút, hệ thống tự động hủy đơn.', null, $expiresAt);
                if ($this->chance(0.08)) { // chuyển khoản muộn sau khi đơn đã hết hạn
                    $lateAt = $this->capAnchor($expiresAt->addMinutes(mt_rand(20, 240)));
                    $txs[] = ['manual' => false, 'row' => $this->txRow($lateAt, $total, '__CODE__', $payer, 'LATE_PAYMENT_EXPIRED', $this->referenceCode($lateAt))];
                }
                break;
        }

        $payment = [
            'amount' => $total,
            'received_amount' => $received,
            'payment_method' => $method,
            'transaction_code' => $ref,
            'transfer_content' => '__CODE__',
            'bank_code' => $this->bankCode,
            'bank_account' => $this->bankAccount,
            'status' => $status,
            'expires_at' => $this->ts($expiresAt),
            'paid_at' => $paidAt ? $this->ts($paidAt) : null,
            'verified_by' => $verifiedBy,
            'verification_note' => $note,
            'status_history' => $history,
            'created_at' => $this->ts($at),
            'updated_at' => $this->ts(end($history) ? CarbonImmutable::parse(end($history)['changed_at']) : $at),
        ];

        return [$status, $paidAt, $ref, $payment, $txs];
    }

    /** Gán mã đơn DH{ymd}{seq} theo ngày (tất định) và thay placeholder trong payment / giao dịch. */
    private function assignOrderCodes(array &$orders): void
    {
        $seqByDay = [];
        foreach ($orders as &$o) {
            $day = $o['created_at']->format('ymd');
            $seqByDay[$day] = ($seqByDay[$day] ?? self::ORDER_SEQ_START - 1) + 1;
            $code = 'DH' . $day . $seqByDay[$day];
            $o['order_code'] = $code;
            if ($o['payment'] !== null) {
                $o['payment']['transfer_content'] = $code;
            }
            foreach ($o['transactions'] as &$tx) {
                $tx['row'] = $this->replaceCode($tx['row'], $code);
            }
            unset($tx);
        }
        unset($o);
    }

    // =====================================================================
    // Payment transactions
    // =====================================================================

    private function txRow(CarbonImmutable $at, int $amount, string $code, string $payer, string $status, string $ref, ?CarbonImmutable $reconciledAt = null, ?string $note = null, string $type = 'in'): array
    {
        $this->providerTxSeq++;
        $providerId = (string) (self::PROVIDER_TX_BASE + $this->providerTxSeq * 7 + mt_rand(0, 6));
        $payerAscii = strtoupper(Str::ascii($payer));
        $content = $code !== ''
            ? $this->pick([
                "{$code} {$payerAscii} chuyen tien",
                'MBVCB.' . mt_rand(1_000_000_000, 9_999_999_999) . ".{$code}.CT tu " . mt_rand(100_000_000, 999_999_999) . " {$payerAscii} toi {$this->bankAccount}",
                "{$code}",
                "IBFT {$code} {$payerAscii}",
            ])
            : $payer;

        return [
            'provider_transaction_id' => $providerId,
            'reference_code' => $ref,
            'gateway' => 'Vietcombank',
            'account_number' => $this->bankAccount,
            'transfer_type' => $type,
            'amount' => $amount,
            'transfer_content' => $content,
            'transaction_date' => $this->ts($at),
            'status' => $status,
            'reconciled_at' => $reconciledAt ? $this->ts($reconciledAt) : null,
            'reconciliation_note' => $note,
            'raw_payload' => [
                'id' => (int) $providerId,
                'gateway' => 'Vietcombank',
                'transactionDate' => $this->ts($at),
                'accountNumber' => $this->bankAccount,
                'code' => $code !== '' ? $code : null,
                'content' => $content,
                'transferType' => $type,
                'transferAmount' => $amount,
                'accumulated' => mt_rand(80_000_000, 260_000_000),
                'subAccount' => null,
                'referenceCode' => $ref,
                'description' => "BankAPINotify {$content}",
            ],
            'created_at' => $this->ts($at),
            'updated_at' => $this->ts($reconciledAt ?? $at),
        ];
    }

    /** Giao dịch không gắn đơn: sai nội dung CK, tiền ra (phí ngân hàng). */
    private function generateStandaloneTransactions(): array
    {
        $rows = [];
        $unmatched = ['chuyen tien mua my pham', 'thanh toan don hang lumina', 'CK mua son', 'Chuyen tien', 'mua kem chong nang', 'tra tien hang'];
        for ($i = 0; $i < 7; $i++) {
            $at = $this->randomOrderTime();
            $person = $this->randomPerson(false);
            $row = $this->txRow($at, $this->pick([185_000, 320_000, 459_000, 612_000, 890_000, 1_250_000]), '', '', 'UNMATCHED_ORDER', $this->referenceCode($at));
            $content = strtoupper(Str::ascii($person['name'])) . ' ' . $this->pick($unmatched);
            $row['transfer_content'] = $content;
            $row['raw_payload']['content'] = $content;
            $row['raw_payload']['description'] = "BankAPINotify {$content}";
            $rows[] = $row;
        }
        foreach (['2026-07-25 09:12:00', '2026-08-25 09:10:00', '2026-09-25 09:15:00', '2026-10-25 09:08:00', '2026-11-25 09:11:00'] as $d) {
            $at = CarbonImmutable::parse($d);
            $row = $this->txRow($at, 22_000, '', '', 'IGNORED_OUTGOING', $this->referenceCode($at), null, null, 'out');
            $content = 'Thu phi duy tri dich vu SMS Banking thang ' . $at->format('m/Y');
            $row['transfer_content'] = $content;
            $row['raw_payload']['content'] = $content;
            $row['raw_payload']['description'] = "BankAPINotify {$content}";
            $rows[] = $row;
        }

        return $rows;
    }

    private function referenceCode(CarbonImmutable $at): string
    {
        return 'FT' . $at->format('y') . str_pad((string) $at->dayOfYear, 3, '0', STR_PAD_LEFT) . mt_rand(10000, 99999);
    }

    private function historyEntry(string $from, string $to, string $reason, ?int $actorId, CarbonImmutable $at): array
    {
        return [
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'actor_id' => $actorId,
            'actor_name' => $actorId ? $this->adminName : 'SePay Webhook / System',
            'changed_at' => $at->toIso8601String(),
        ];
    }

    private function replaceCode(array $row, string $code): array
    {
        array_walk_recursive($row, static function (&$v) use ($code): void {
            if (is_string($v)) {
                $v = str_replace('__CODE__', $code, $v);
            }
        });

        return $row;
    }

    // =====================================================================
    // Chat
    // =====================================================================

    private function generateChats(array $customers, array $orders): array
    {
        $scripts = [
            [['u', 'Shop ơi, da mình hỗn hợp thiên dầu, hay nổi mụn ẩn thì nên dùng serum nào ạ?'], ['a', 'Chào bạn {name}! Với da dầu mụn ẩn, bạn có thể tham khảo dòng Effaclar của La Roche-Posay, kết cấu mỏng nhẹ và kiểm soát dầu khá tốt ạ.'], ['u', 'Dùng chung với kem chống nắng được không shop?'], ['a', 'Được bạn nhé, bạn thoa serum trước, đợi 1-2 phút thấm rồi mới thoa kem chống nắng ạ.'], ['u', 'Ok cảm ơn shop, để mình đặt luôn.']],
            [['u', 'Đơn {order} của mình bao giờ giao vậy shop?'], ['a', 'Dạ đơn {order} đã bàn giao cho đơn vị vận chuyển, dự kiến 1-2 ngày nữa bạn nhận được ạ.'], ['u', 'Dạ cảm ơn shop.']],
            [['u', 'Mình chuyển khoản rồi mà đơn vẫn báo chưa thanh toán ạ?'], ['a', 'Bạn gửi giúp shop ảnh chụp giao dịch nhé, shop kiểm tra ngay ạ.'], ['u', 'Mình gửi rồi đó shop, nội dung có ghi mã đơn {order}.'], ['a', 'Shop đã đối soát xong, đơn của bạn đã được xác nhận thanh toán. Xin lỗi bạn vì sự bất tiện ạ!']],
            [['u', 'Sản phẩm có phải hàng chính hãng không shop? Có tem phụ không ạ?'], ['a', 'Dạ toàn bộ sản phẩm tại Shine Beauty đều nhập khẩu chính hãng, có tem phụ tiếng Việt và hóa đơn VAT đầy đủ ạ.']],
            [['u', 'Mình muốn đổi địa chỉ giao cho đơn vừa đặt được không ạ?'], ['a', 'Dạ được bạn ơi, bạn gửi giúp shop địa chỉ mới nhé.'], ['u', 'Giao giúp mình về công ty: tầng 8, 72 Lê Thánh Tôn, Quận 1 nha.'], ['a', 'Shop đã cập nhật địa chỉ mới cho đơn của bạn rồi ạ.']],
            [['u', 'Shop có gói quà và viết thiệp không ạ? Mình mua tặng mẹ.'], ['a', 'Dạ có ạ, shop gói quà miễn phí, bạn ghi lời chúc vào phần ghi chú đơn hàng giúp shop nhé.'], ['u', 'Tuyệt quá, cảm ơn shop nhiều!']],
            [['u', 'Mã GIANGSINH2026 áp dụng cho nước hoa không shop?'], ['a', 'Dạ mã áp dụng cho toàn bộ sản phẩm, đơn từ 200.000₫ là dùng được ạ.']],
            [['u', 'Hộp sản phẩm mình nhận bị móp một góc, shop hỗ trợ đổi được không?'], ['a', 'Shop rất xin lỗi bạn! Bạn gửi giúp shop vài ảnh sản phẩm nhé, shop sẽ gửi sản phẩm mới thay thế ạ.'], ['u', 'Mình gửi ảnh rồi nha.'], ['a', 'Shop đã tạo đơn đổi hàng, bên vận chuyển sẽ qua lấy hàng cũ và giao hàng mới trong 2-3 ngày ạ.'], ['u', 'Ok shop, cảm ơn nhé.']],
            [['u', 'Kem chống nắng này dùng cho bà bầu được không ạ?']],
            [['u', 'Shop ơi bao giờ có hàng lại cushion Lancôme tone 01 vậy?'], ['a', 'Dạ dự kiến cuối tuần này hàng về ạ, bạn bấm yêu thích sản phẩm để nhận thông báo nhé.'], ['u', 'Dạ, nhớ báo mình nha shop.']],
        ];

        // Ưu tiên khách có đơn (để tham chiếu mã đơn thật)
        $ordersByEmail = [];
        foreach ($orders as $o) {
            if ($o['customer_email'] !== null) {
                $ordersByEmail[$o['customer_email']][] = $o['order_code'];
            }
        }
        $withOrders = array_values(array_filter($customers, static fn ($c) => isset($ordersByEmail[$c['email']])));
        $this->shuffle($withOrders);

        $convs = [];
        $userConvCount = min(12, count($withOrders));
        for ($i = 0; $i < $userConvCount + 6; $i++) {
            $isGuest = $i >= $userConvCount;
            $c = $isGuest ? null : $withOrders[$i];
            $person = $isGuest ? $this->randomPerson(false) : $c;
            $script = $this->pick($isGuest ? [$scripts[0], $scripts[3], $scripts[5], $scripts[6], $scripts[8], $scripts[9]] : $scripts);
            $orderCode = $isGuest ? '' : $this->pick($ordersByEmail[$c['email']]);
            $t = $this->randomBetween($this->anchor->subDays(60), $this->anchor->subMinutes(30));
            $created = $t;
            $messages = [];
            $displayName = $isGuest ? $person['name'] : $c['name'];
            foreach ($script as [$who, $text]) {
                $t = $t->addMinutes($who === 'a' ? mt_rand(2, 90) : mt_rand(1, 15));
                $messages[] = [
                    'sender_type' => $who === 'a' ? 'admin' : ($isGuest ? 'guest' : 'user'),
                    'sender_name' => $who === 'a' ? $this->adminName : $displayName,
                    'message' => strtr($text, ['{name}' => Str::afterLast($displayName, ' '), '{order}' => $orderCode]),
                    'is_read' => true,
                    'created_at' => $this->ts($t),
                ];
            }
            // Tin nhắn cuối của khách gần đây → admin chưa đọc; tin cuối của admin gần đây → khách chưa đọc
            $unreadAdmin = 0;
            $unreadUser = 0;
            if ($t->greaterThan($this->anchor->subDays(2))) {
                for ($m = count($messages) - 1; $m >= 0; $m--) {
                    $isAdminMsg = $messages[$m]['sender_type'] === 'admin';
                    $lastIsAdmin = end($messages)['sender_type'] === 'admin';
                    if ($isAdminMsg !== $lastIsAdmin) {
                        break;
                    }
                    $messages[$m]['is_read'] = false;
                    $lastIsAdmin ? $unreadUser++ : $unreadAdmin++;
                }
            }
            $convs[] = [
                'customer_email' => $isGuest ? null : $c['email'],
                'guest_token' => $isGuest ? hash('sha256', 'lumina-guest-' . self::SEED . '-' . $i) : null,
                'guest_name' => $displayName,
                'guest_email' => $isGuest ? ($this->chance(0.6) ? $person['email'] : null) : $c['email'],
                'last_message_at' => $this->ts($t),
                'unread_admin_count' => $unreadAdmin,
                'unread_user_count' => $unreadUser,
                'created_at' => $this->ts($created),
                'messages' => $messages,
            ];
        }

        return $convs;
    }

    // =====================================================================
    // Review text
    // =====================================================================

    private function reviewComment(int $rating, string $categorySlug, string $prefix = ''): string
    {
        $details = [
            'cham-soc-da' => [
                'Da mình hỗn hợp thiên dầu, dùng không bị bí hay nổi mụn.',
                'Thấm nhanh, sáng ra da mềm và căng hơn hẳn.',
                'Kết cấu mỏng nhẹ, mùi dễ chịu, dùng dưới lớp trang điểm rất ổn.',
                'Dùng khoảng 3 tuần thấy vết thâm mờ đi rõ.',
                'Da nhạy cảm như mình dùng vẫn không bị đỏ rát.',
            ],
            'trang-diem' => [
                'Màu lên chuẩn như hình, bám tốt cả ngày đi làm.',
                'Lớp nền mỏng mà che phủ khá, 7-8 tiếng chưa bị xuống tông.',
                'Son mềm môi, không làm khô hay lộ vân.',
                'Mascara không lem dù trời nóng, tẩy trang cũng dễ.',
            ],
            'cham-soc-co-the' => [
                'Mùi thơm nhẹ, lưu hương trên da khá lâu.',
                'Dưỡng ẩm tốt, da tay chân hết khô ráp sau vài ngày.',
                'Tắm xong da mềm, không bị khô căng.',
            ],
            'nuoc-hoa' => [
                'Mùi sang, lưu hương tầm 6-8 tiếng trên da.',
                'Hương đầu hơi gắt nhưng về sau rất dịu và cuốn.',
                'Mua làm quà tặng, người nhận rất thích.',
            ],
        ];
        $positiveOpeners = ['Hàng chính hãng, date xa, đóng gói cẩn thận.', 'Mua lần thứ 2 rồi, vẫn rất ưng.', 'Rất đáng tiền.', 'Đúng như mô tả.', ''];
        $closers = ['Shop tư vấn nhiệt tình.', 'Sẽ ủng hộ shop dài dài.', 'Giao nhanh, 2 ngày là nhận được.', ''];
        $neutral = ['Sản phẩm ổn nhưng giá hơi cao so với hiệu quả.', 'Dùng tạm được, sau 1 tháng chưa thấy khác biệt nhiều.', 'Giao hàng hơi chậm, sản phẩm thì bình thường.', 'Chất lượng ổn, nhưng mùi không hợp với mình lắm.'];
        $negative = ['Da mình bị kích ứng nhẹ sau vài lần dùng nên phải ngưng.', 'Mùi không giống mô tả, khá nồng.', 'Hộp bị móp khi nhận, shop có hỗ trợ đổi nhưng mất thời gian.', 'Chai bị rỉ một ít khi giao, hơi thất vọng.'];

        $detail = $this->pick($details[$categorySlug] ?? ['Sản phẩm dùng ổn, đúng như mô tả.']);
        $text = match (true) {
            $rating >= 4 => trim($this->pick($positiveOpeners) . ' ' . $detail . ' ' . ($rating === 5 ? $this->pick($closers) : '')),
            $rating === 3 => $this->pick($neutral),
            default => $this->pick($negative),
        };

        return $prefix !== '' ? $prefix . mb_strtolower(mb_substr($text, 0, 1)) . mb_substr($text, 1) : $text;
    }

    // =====================================================================
    // Người & địa chỉ Việt Nam
    // =====================================================================

    private function randomPerson(bool $withAccount = true): array
    {
        $female = $this->chance(0.84);
        $surname = $this->weighted([
            'Nguyễn' => 31, 'Trần' => 11, 'Lê' => 9, 'Phạm' => 7, 'Hoàng' => 5, 'Huỳnh' => 5, 'Phan' => 4, 'Vũ' => 4,
            'Võ' => 4, 'Đặng' => 3, 'Bùi' => 3, 'Đỗ' => 3, 'Hồ' => 2, 'Ngô' => 2, 'Dương' => 2, 'Trương' => 2,
            'Lý' => 1, 'Đinh' => 1, 'Mai' => 1, 'Lâm' => 1,
        ]);
        $middle = $female
            ? $this->pick(['Thị', 'Ngọc', 'Thanh', 'Thu', 'Minh', 'Bảo', 'Kim', 'Phương', 'Hoài', 'Mỹ', 'Khánh', 'Diệu', 'Quỳnh', 'Gia', 'Hồng'])
            : $this->pick(['Văn', 'Minh', 'Quốc', 'Hoàng', 'Đức', 'Gia', 'Thành', 'Tuấn', 'Anh']);
        $given = $female
            ? $this->pick(['Anh', 'Trang', 'Linh', 'Hương', 'Ngân', 'Vy', 'Thảo', 'Hà', 'Nhi', 'Hân', 'Mai', 'Trâm', 'Uyên', 'Hạnh', 'Yến', 'Phương', 'Quyên', 'Tiên', 'My', 'Giang', 'Châu', 'Ly', 'Nhung', 'Duyên', 'Thư', 'Hằng', 'Loan', 'Oanh'])
            : $this->pick(['Huy', 'Khang', 'Nam', 'Phúc', 'Long', 'Bảo', 'Đạt', 'Tùng', 'Khoa', 'Quân', 'Sơn', 'Hiếu', 'Minh', 'Thắng']);
        $name = "{$surname} {$middle} {$given}";

        // Số điện thoại di động hợp lệ, không trùng
        do {
            $phone = $this->pick(['090', '093', '089', '070', '076', '077', '078', '079', '091', '094', '088', '081', '083', '084', '085', '096', '097', '098', '086', '032', '033', '034', '035', '036', '037', '038', '039'])
                . str_pad((string) mt_rand(0, 9_999_999), 7, '0', STR_PAD_LEFT);
        } while (isset($this->usedPhones[$phone]));
        $this->usedPhones[$phone] = true;

        $person = ['name' => $name, 'phone' => $phone, 'email' => null, 'username' => null];
        $g = Str::slug($given, '');
        $s = Str::slug($surname, '');
        $m = Str::slug($middle, '');

        // Email kiểu người dùng thật: ngocanh.tran97@gmail.com, linhpham.2201@yahoo.com ...
        do {
            $local = $this->pick([
                "{$m}{$g}.{$s}" . mt_rand(88, 99 + 6) % 100,
                "{$g}{$s}" . mt_rand(1, 9999),
                "{$s}{$m}{$g}" . mt_rand(90, 99),
                "{$g}.{$s}.{$m}",
                "{$g}{$m}" . mt_rand(1995, 2006),
            ]);
            $domain = $this->weighted(['gmail.com' => 76, 'yahoo.com' => 8, 'outlook.com' => 7, 'icloud.com' => 5, 'hotmail.com' => 4]);
            $email = strtolower("{$local}@{$domain}");
        } while (isset($this->usedEmails[$email]));
        $this->usedEmails[$email] = true;
        $person['email'] = $email;

        if ($withAccount) {
            do {
                $username = strtolower($g . $s . mt_rand(10, 9999));
            } while (isset($this->usedUsernames[$username]));
            $this->usedUsernames[$username] = true;
            $person['username'] = $username;
        }

        return $person;
    }

    /** [tỉnh, quận/huyện, [phường/xã], [đường], trọng số] */
    private function localities(): array
    {
        return [
            ['TP. Hồ Chí Minh', 'Quận 1', ['Phường Bến Nghé', 'Phường Đa Kao', 'Phường Tân Định', 'Phường Nguyễn Thái Bình'], ['Lê Thánh Tôn', 'Hai Bà Trưng', 'Pasteur', 'Đinh Tiên Hoàng', 'Nguyễn Đình Chiểu'], 7],
            ['TP. Hồ Chí Minh', 'Quận 3', ['Phường Võ Thị Sáu', 'Phường 9', 'Phường 12'], ['Cách Mạng Tháng Tám', 'Nam Kỳ Khởi Nghĩa', 'Trần Quốc Thảo', 'Lý Chính Thắng'], 6],
            ['TP. Hồ Chí Minh', 'Quận 7', ['Phường Tân Phong', 'Phường Tân Phú', 'Phường Tân Hưng'], ['Nguyễn Thị Thập', 'Huỳnh Tấn Phát', 'Nguyễn Lương Bằng'], 6],
            ['TP. Hồ Chí Minh', 'Quận Bình Thạnh', ['Phường 25', 'Phường 22', 'Phường 13'], ['Xô Viết Nghệ Tĩnh', 'Điện Biên Phủ', 'Nguyễn Gia Trí', 'Bạch Đằng'], 6],
            ['TP. Hồ Chí Minh', 'Quận Phú Nhuận', ['Phường 7', 'Phường 9', 'Phường 15'], ['Phan Xích Long', 'Hoàng Văn Thụ', 'Nguyễn Văn Trỗi'], 4],
            ['TP. Hồ Chí Minh', 'Quận Tân Bình', ['Phường 2', 'Phường 4', 'Phường 13'], ['Cộng Hòa', 'Trường Chinh', 'Bàu Cát', 'Hoàng Hoa Thám'], 5],
            ['TP. Hồ Chí Minh', 'Quận Gò Vấp', ['Phường 5', 'Phường 10', 'Phường 14'], ['Quang Trung', 'Phan Văn Trị', 'Nguyễn Oanh', 'Phạm Văn Chiêu'], 5],
            ['TP. Hồ Chí Minh', 'TP. Thủ Đức', ['Phường Thảo Điền', 'Phường An Phú', 'Phường Linh Trung', 'Phường Hiệp Phú'], ['Quốc Hương', 'Xa Lộ Hà Nội', 'Võ Văn Ngân', 'Lê Văn Việt'], 5],
            ['TP. Hồ Chí Minh', 'Huyện Bình Chánh', ['Xã Bình Hưng', 'Xã Vĩnh Lộc A'], ['Quốc lộ 50', 'Nguyễn Văn Linh'], 2],
            ['Hà Nội', 'Quận Hoàn Kiếm', ['Phường Hàng Bạc', 'Phường Tràng Tiền'], ['Hàng Bạc', 'Tràng Tiền', 'Lý Thường Kiệt'], 3],
            ['Hà Nội', 'Quận Cầu Giấy', ['Phường Dịch Vọng', 'Phường Trung Hòa', 'Phường Nghĩa Đô'], ['Trần Duy Hưng', 'Xuân Thủy', 'Cầu Giấy', 'Hoàng Quốc Việt'], 6],
            ['Hà Nội', 'Quận Đống Đa', ['Phường Láng Hạ', 'Phường Ô Chợ Dừa', 'Phường Trung Liệt'], ['Láng Hạ', 'Thái Hà', 'Xã Đàn', 'Chùa Bộc'], 5],
            ['Hà Nội', 'Quận Tây Hồ', ['Phường Quảng An', 'Phường Xuân La'], ['Xuân Diệu', 'Lạc Long Quân', 'Tô Ngọc Vân'], 3],
            ['Hà Nội', 'Quận Thanh Xuân', ['Phường Nhân Chính', 'Phường Khương Trung'], ['Nguyễn Trãi', 'Lê Văn Lương', 'Khuất Duy Tiến'], 4],
            ['Hà Nội', 'Huyện Gia Lâm', ['Thị trấn Trâu Quỳ', 'Xã Đa Tốn'], ['Ngô Xuân Quảng', 'Nguyễn Đức Thuận'], 2],
            ['Đà Nẵng', 'Quận Hải Châu', ['Phường Thạch Thang', 'Phường Hòa Cường Bắc'], ['Bạch Đằng', 'Nguyễn Văn Linh', 'Lê Duẩn'], 3],
            ['Đà Nẵng', 'Quận Sơn Trà', ['Phường An Hải Bắc', 'Phường Phước Mỹ'], ['Võ Nguyên Giáp', 'Hồ Nghinh'], 2],
            ['Cần Thơ', 'Quận Ninh Kiều', ['Phường Tân An', 'Phường Xuân Khánh'], ['Hai Bà Trưng', 'Ba Tháng Hai', 'Nguyễn Văn Cừ'], 2],
            ['Hải Phòng', 'Quận Lê Chân', ['Phường An Biên', 'Phường Dư Hàng Kênh'], ['Tô Hiệu', 'Lạch Tray'], 2],
            ['Khánh Hòa', 'TP. Nha Trang', ['Phường Lộc Thọ', 'Phường Tân Lập'], ['Trần Phú', 'Nguyễn Thiện Thuật'], 1.5],
            ['Thừa Thiên Huế', 'TP. Huế', ['Phường Vĩnh Ninh', 'Phường Phú Hội'], ['Lê Lợi', 'Hùng Vương'], 1],
            ['Đồng Nai', 'TP. Biên Hòa', ['Phường Tân Phong', 'Phường Quyết Thắng'], ['Phạm Văn Thuận', 'Đồng Khởi'], 2],
            ['Bình Dương', 'TP. Thủ Dầu Một', ['Phường Phú Cường', 'Phường Hiệp Thành'], ['Đại lộ Bình Dương', 'Yersin'], 2],
            ['Lâm Đồng', 'TP. Đà Lạt', ['Phường 1', 'Phường 8'], ['Phan Đình Phùng', 'Ba Tháng Hai'], 1],
            ['Đắk Lắk', 'TP. Buôn Ma Thuột', ['Phường Tân Lợi', 'Phường Thắng Lợi'], ['Lê Duẩn', 'Phan Bội Châu'], 1],
            ['Kiên Giang', 'TP. Phú Quốc', ['Phường Dương Đông', 'Phường An Thới'], ['Trần Hưng Đạo', 'Nguyễn Trung Trực'], 0.7],
        ];
    }

    private function randomLocality(): array
    {
        $all = $this->localities();
        $weights = [];
        foreach ($all as $i => $l) {
            $weights[$i] = $l[4];
        }

        return $all[$this->weighted($weights)];
    }

    private function sameProvinceLocality(array $loc): array
    {
        $same = array_values(array_filter($this->localities(), static fn ($l) => $l[0] === $loc[0]));

        return $this->pick($same);
    }

    private function buildAddress(array $loc, string $label, string $recipient, string $phone, bool $default, CarbonImmutable $at): array
    {
        [$province, $district, $wards, $streets] = $loc;
        $street = $this->pick($streets);
        $num = mt_rand(2, 420);
        $streetAddress = match (true) {
            in_array($label, ['Văn phòng', 'Công ty'], true) => 'Tầng ' . mt_rand(2, 18) . ', ' . $this->pick(['Tòa nhà', 'Cao ốc']) . ' ' . $this->pick(['Sun Wah', 'Vincom', 'Pearl Plaza', 'Saigon Centre', 'Times Tower', 'Lotte Center', 'Indochina Plaza']) . ", {$num} {$street}",
            $label === 'Ký túc xá' => 'Phòng ' . mt_rand(1, 9) . str_pad((string) mt_rand(1, 30), 2, '0', STR_PAD_LEFT) . ', KTX ' . $this->pick(['Khu A', 'Khu B']) . ", {$num} {$street}",
            $province === 'Hà Nội' && $this->chance(0.5) => "Số {$num} ngõ " . mt_rand(2, 180) . " {$street}",
            $province === 'TP. Hồ Chí Minh' && $this->chance(0.45) => "{$num}/" . mt_rand(1, 60) . " {$street}",
            $this->chance(0.15) => 'Căn hộ ' . mt_rand(3, 30) . '.' . str_pad((string) mt_rand(1, 20), 2, '0', STR_PAD_LEFT) . ', chung cư ' . $this->pick(['Vinhomes', 'Masteri', 'Sunrise City', 'The Sun Avenue', 'Times City']) . ", {$num} {$street}",
            default => "{$num} {$street}",
        };
        $ward = $this->pick($wards);

        return [
            'label' => $label,
            'recipient_name' => $recipient,
            'recipient_phone' => $phone,
            'street_address' => $streetAddress,
            'ward' => $ward,
            'district' => $district,
            'province' => $province,
            'address' => "{$streetAddress}, {$ward}, {$district}, {$province}",
            'is_default' => $default,
            'created_at' => $this->ts($at),
        ];
    }

    /** Phí ship ZONE_BASED — khớp CheckoutService::calculateShippingDetails(). */
    private function shippingFee(int $afterDiscount, string $province, string $district): array
    {
        if ($afterDiscount >= self::FREE_SHIP_THRESHOLD) {
            return [0, ''];
        }
        $p = mb_strtolower($province);
        $d = mb_strtolower($district);
        if (str_contains($p, 'hồ chí minh') || str_contains($p, 'hà nội')) {
            return (str_contains($d, 'huyện') || str_contains($d, 'thị xã'))
                ? [25_000, 'Khu vực Ngoại thành TP.HCM / Hà Nội: 25.000₫']
                : [15_000, 'Khu vực Nội thành TP.HCM / Hà Nội: 15.000₫'];
        }
        if (str_contains($p, 'đắk lắk') || str_contains($d, 'phú quốc')) {
            return [50_000, 'Khu vực Vùng sâu vùng xa / Miền núi & Hải đảo: 50.000₫'];
        }

        return [35_000, 'Khu vực Liên tỉnh (Tỉnh / Thành phố khác): 35.000₫'];
    }

    // =====================================================================
    // Tiện ích: random tất định, chèn dữ liệu
    // =====================================================================

    /** Chọn n sản phẩm khác nhau theo trọng số phổ biến (luxury=true: ưu tiên hàng đắt cho wishlist). */
    private function pickProducts(int $n, bool $luxury = false): array
    {
        $weights = $this->productWeights;
        if ($luxury) {
            foreach ($weights as $id => $w) {
                $weights[$id] = $w * (($this->products[$id]['price'] / 500_000) ** 0.8);
            }
        }
        $n = min($n, count($weights));
        $picked = [];
        while (count($picked) < $n) {
            $id = $this->weighted($weights);
            $picked[] = $id;
            unset($weights[$id]);
        }

        return $picked;
    }

    private function rand(): float
    {
        return mt_rand() / mt_getrandmax();
    }

    private function chance(float $p): bool
    {
        return $this->rand() < $p;
    }

    private function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[mt_rand(0, count($items) - 1)];
    }

    /** @param array<int|string, float|int> $weights */
    private function weighted(array $weights): int|string
    {
        $r = $this->rand() * array_sum($weights);
        foreach ($weights as $value => $w) {
            $r -= $w;
            if ($r <= 0) {
                return $value;
            }
        }

        return array_key_last($weights);
    }

    private function shuffle(array &$arr): void
    {
        for ($i = count($arr) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$arr[$i], $arr[$j]] = [$arr[$j], $arr[$i]];
        }
    }

    private function randomBetween(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        if ($to->lessThanOrEqualTo($from)) {
            return $from;
        }

        return $from->addSeconds(mt_rand(0, (int) $from->diffInSeconds($to)));
    }

    private function capAnchor(CarbonImmutable $t): CarbonImmutable
    {
        return $t->greaterThan($this->anchor) ? $this->anchor : $t;
    }

    private function ts(CarbonImmutable $t): string
    {
        return $t->format('Y-m-d H:i:s');
    }

    /**
     * INSERT nhiều dòng với ON CONFLICT DO NOTHING; trả về [returnCol => id] của các dòng THỰC SỰ được chèn.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<string|int, int>
     */
    private function insertIgnore(string $table, array $rows, ?string $conflict = null, ?string $keyColumn = null): array
    {
        if ($rows === []) {
            return [];
        }
        $columns = array_keys($rows[0]);
        $colSql = implode(', ', array_map(static fn ($c) => "\"{$c}\"", $columns));
        $returning = $keyColumn !== null ? "id, \"{$keyColumn}\" AS k" : 'id, id AS k';
        $conflictSql = $conflict !== null ? "ON CONFLICT ({$conflict}) DO NOTHING" : 'ON CONFLICT DO NOTHING';
        $result = [];

        foreach (array_chunk($rows, 300) as $chunk) {
            $bindings = [];
            $tuples = [];
            foreach ($chunk as $row) {
                $ph = [];
                foreach ($columns as $c) {
                    $v = $row[$c];
                    $bindings[] = match (true) {
                        is_bool($v) => $v ? 'true' : 'false',
                        is_array($v) => json_encode($v, JSON_UNESCAPED_UNICODE),
                        default => $v,
                    };
                    $ph[] = '?';
                }
                $tuples[] = '(' . implode(', ', $ph) . ')';
            }
            $sql = "INSERT INTO \"{$table}\" ({$colSql}) VALUES " . implode(', ', $tuples) . " {$conflictSql} RETURNING {$returning}";
            foreach (DB::select($sql, $bindings) as $r) {
                $result[$r->k] = (int) $r->id;
            }
        }

        return $result;
    }
}
