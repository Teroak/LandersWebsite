<?php
/**
 * Firebase Realtime Database access layer (REST API).
 * Returns MySQL-shaped rows so existing PHP templates keep working.
 */
class FirebaseDB
{
    private const BASE_URL = 'https://landers2-811e6-default-rtdb.asia-southeast1.firebasedatabase.app';

    private ?array $cache = [];

    // ── HTTP ─────────────────────────────────────────────────────────────────

    private function url(string $path): string
    {
        $path = ltrim($path, '/');
        return self::BASE_URL . '/' . $path . '.json';
    }

    private function request(string $method, string $path, $body = null)
    {
        $opts = [
            'http' => [
                'method'  => $method,
                'header'  => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'timeout' => 30,
                'ignore_errors' => true,
            ],
        ];
        if ($body !== null) {
            $opts['http']['content'] = json_encode($body);
        }
        $ctx = stream_context_create($opts);
        $raw = @file_get_contents($this->url($path), false, $ctx);
        if ($raw === false) {
            throw new RuntimeException('Firebase request failed: ' . $method . ' ' . $path);
        }
        $decoded = json_decode($raw, true);
        if ($decoded === null && $raw !== 'null' && trim($raw) !== '') {
            throw new RuntimeException('Invalid Firebase response at ' . $path);
        }
        if (isset($decoded['error'])) {
            throw new RuntimeException('Firebase error: ' . $decoded['error'] . ' at ' . $path);
        }
        return $decoded;
    }

    public function getValue(string $path)
    {
        return $this->request('GET', $path);
    }

    public function setValue(string $path, $data): void
    {
        $this->request('PUT', $path, $data);
        unset($this->cache[$path]);
    }

    public function updateValue(string $path, array $data): void
    {
        $this->request('PATCH', $path, $data);
        unset($this->cache[$path]);
    }

    public function deleteValue(string $path): void
    {
        $this->request('DELETE', $path);
        unset($this->cache[$path]);
    }

    private function getNode(string $path): array
    {
        if (!isset($this->cache[$path])) {
            $val = $this->getValue($path);
            $this->cache[$path] = is_array($val) ? $val : [];
        }
        return $this->cache[$path];
    }

    public function nextCounter(string $name): int
    {
        $path = 'meta/counters/' . $name;
        $current = (int)($this->getValue($path) ?? 0);
        $next = $current + 1;
        $this->setValue($path, $next);
        return $next;
    }

    // ── ID helpers ───────────────────────────────────────────────────────────

    public static function productKeyFromId($id): string
    {
        if (is_string($id) && strpos($id, 'prod_') === 0) {
            return $id;
        }
        return 'prod_' . str_pad((string)(int)$id, 3, '0', STR_PAD_LEFT);
    }

    public static function productIdFromKey(string $key): int
    {
        if (preg_match('/prod_(\d+)/', $key, $m)) {
            return (int)$m[1];
        }
        return (int)$key;
    }

    public static function isAvailable($val): bool
    {
        return $val === true || $val === 'Yes' || $val === 1 || $val === '1';
    }

    // ── Mappers ──────────────────────────────────────────────────────────────

    public function productToRow(string $key, array $data): array
    {
        $id = isset($data['id']) ? (int)$data['id'] : self::productIdFromKey($key);
        return [
            'Prod_ID'          => $id,
            '_firebase_key'    => $key,
            'Prod_Name'        => $data['name'] ?? $data['Prod_Name'] ?? '',
            'Prod_Desc'        => $data['description'] ?? $data['desc'] ?? $data['Prod_Desc'] ?? '',
            'Prod_Category'    => $data['category'] ?? $data['Prod_Category'] ?? '',
            'Prod_Brand'       => $data['brand'] ?? $data['Prod_Brand'] ?? '',
            'Prod_Price'       => (float)($data['price'] ?? $data['Prod_Price'] ?? 0),
            'Prod_StockQty'    => (int)($data['stockQty'] ?? $data['Prod_StockQty'] ?? 0),
            'Prod_IsAvailable' => self::isAvailable($data['isAvailable'] ?? $data['Prod_IsAvailable'] ?? true) ? 'Yes' : 'No',
            'Prod_ImageURL'    => $data['imageUrl'] ?? $data['Prod_ImageURL'] ?? '',
            'Prod_LastUpdated' => $data['lastUpdated'] ?? date('Y-m-d H:i:s'),
        ];
    }

    public function branchToRow(string $key, array $data, ?int $fallbackLegacyId = null): array
    {
        $legacyId = (int)($data['legacyBranchId'] ?? $data['Branch_ID'] ?? $fallbackLegacyId ?? 0);
        return [
            'Branch_ID'        => $legacyId,
            '_firebase_key'    => $key,
            'Branch_Name'      => $data['name'] ?? $data['Branch_Name'] ?? '',
            'Branch_Address'   => $data['address'] ?? $data['Branch_Address'] ?? '',
            'Branch_City'      => $data['city'] ?? $data['Branch_City'] ?? '',
            'Branch_Region'    => $data['region'] ?? $data['Branch_Region'] ?? '',
            'Branch_ContactNo' => $data['contact'] ?? $data['contactNo'] ?? $data['Branch_ContactNo'] ?? '',
            'Branch_IsActive'  => ($data['isActive'] ?? $data['Branch_IsActive'] ?? 'Yes') === 'No' ? 'No' : 'Yes',
        ];
    }

    public function userToMemberRow(string $uid, array $data): array
    {
        return [
            'Mem_ID'           => $uid,
            'Mem_FirstName'    => $data['firstName'] ?? $data['first_name'] ?? $data['Mem_FirstName'] ?? '',
            'Mem_LastName'     => $data['lastName'] ?? $data['last_name'] ?? $data['Mem_LastName'] ?? '',
            'Mem_Email'        => $data['email'] ?? $data['Mem_Email'] ?? '',
            'Mem_PhoneNumber'  => $data['phone'] ?? $data['phoneNumber'] ?? $data['phone_number'] ?? $data['Mem_PhoneNumber'] ?? '',
            'Mem_DOB'          => $data['dob'] ?? $data['Mem_DOB'] ?? '',
            'Mem_Address'      => $data['address'] ?? $data['Mem_Address'] ?? '',
            'Mem_Type'         => $data['memType'] ?? $data['Mem_Type'] ?? 'Premium',
            'Mem_JoinDate'     => $data['joinDate'] ?? $data['Mem_JoinDate'] ?? date('Y-m-d'),
            'Mem_ExpiryDate'   => $data['expiryDate'] ?? $data['Mem_ExpiryDate'] ?? date('Y-m-d', strtotime('+1 year')),
            'Mem_Status'       => $data['status'] ?? $data['Mem_Status'] ?? 'Active',
        ];
    }

    public function userToEmployeeRow(string $uid, array $data): array
    {
        $rawBranchId = $data['branchId'] ?? $data['legacyBranchId'] ?? 1;
        $branchId = 1;
        
        if (is_numeric($rawBranchId)) {
            $branchId = (int)$rawBranchId;
        } else {
            // Resolve Firebase key to legacy ID
            $branch = $this->getValue('branches/' . $rawBranchId);
            if (is_array($branch)) {
                $branchId = (int)($branch['legacyBranchId'] ?? $branch['Branch_ID'] ?? 0);
                
                // Fallback by name if legacy ID is missing
                if ($branchId === 0) {
                    $name = strtolower($branch['name'] ?? $branch['Branch_Name'] ?? '');
                    if (strpos($name, 'cebu') !== false) $branchId = 1;
                    elseif (strpos($name, 'davao') !== false) $branchId = 3;
                    else $branchId = 2; // Default to Alabang
                }
            }
        }

        return [
            'Emp_ID'           => $uid,
            'Branch_ID'        => $branchId,
            'Emp_FirstName'    => $data['firstName'] ?? '',
            'Emp_LastName'     => $data['lastName'] ?? '',
            'Emp_Email'        => $data['email'] ?? '',
            'Emp_PhoneNumber'  => $data['phone'] ?? '',
            'Emp_Role'         => $data['role'] ?? 'Staff',
            'Emp_Status'       => $data['status'] ?? 'Active',
            'Emp_DateHired'    => $data['dateHired'] ?? '',
            'Branch_Name'      => $data['branchName'] ?? '',
        ];
    }

    public function voucherToRow(string $key, array $data): array
    {
        $id = (int)($data['Vou_ID'] ?? $data['id'] ?? preg_replace('/\D/', '', $key));
        return [
            'Vou_ID'           => $id,
            '_firebase_key'    => $key,
            'Vou_Code'         => $data['Vou_Code'] ?? $data['code'] ?? '',
            'Vou_DisType'      => $data['Vou_DisType'] ?? $data['disType'] ?? 'Fixed',
            'Vou_DisValue'     => (float)($data['Vou_DisValue'] ?? $data['disValue'] ?? 0),
            'Vou_MinOrderAmt'  => (float)($data['Vou_MinOrderAmt'] ?? $data['minOrderAmt'] ?? 0),
            'Vou_ExpiryDate'   => $data['Vou_ExpiryDate'] ?? $data['expiryDate'] ?? '',
            'Vou_IsActive'     => ($data['Vou_IsActive'] ?? $data['isActive'] ?? 'Yes') === 'No' ? 'No' : 'Yes',
            'Vou_UsageLimit'   => (int)($data['Vou_UsageLimit'] ?? $data['usageLimit'] ?? 1),
            'times_used'       => (int)($data['times_used'] ?? 0),
        ];
    }

    // ── Products ─────────────────────────────────────────────────────────────

    public function getAllProductsRaw(): array
    {
        return $this->getNode('products');
    }

    public function getProducts(array $filters = []): array
    {
        $rows = [];
        foreach ($this->getAllProductsRaw() as $key => $data) {
            if (!is_array($data)) {
                continue;
            }
            $row = $this->productToRow($key, $data);
            if (!empty($filters['category']) && $row['Prod_Category'] !== $filters['category']) {
                continue;
            }
            if (!empty($filters['avail']) && $row['Prod_IsAvailable'] !== $filters['avail']) {
                continue;
            }
            if (!empty($filters['search'])) {
                $s = strtolower($filters['search']);
                $hay = strtolower($row['Prod_Name'] . ' ' . $row['Prod_Brand']);
                if (strpos($hay, $s) === false) {
                    continue;
                }
            }
            $rows[] = $row;
        }
        usort($rows, fn($a, $b) => strcmp($b['Prod_LastUpdated'], $a['Prod_LastUpdated']));
        return $rows;
    }

    public function getProduct($id): ?array
    {
        if (!$id) {
            return null;
        }
        $key = self::productKeyFromId($id);
        $data = $this->getValue('products/' . $key);
        if (!is_array($data)) {
            // Search by numeric id field
            foreach ($this->getAllProductsRaw() as $k => $d) {
                if (!is_array($d)) {
                    continue;
                }
                $pid = (int)($d['id'] ?? self::productIdFromKey($k));
                if ($pid === (int)$id || $k === (string)$id) {
                    return $this->productToRow($k, $d);
                }
            }
            return null;
        }
        return $this->productToRow($key, $data);
    }

    public function getProductCategories(): array
    {
        $cats = [];
        foreach ($this->getProducts() as $p) {
            if ($p['Prod_Category'] && !in_array($p['Prod_Category'], $cats, true)) {
                $cats[] = $p['Prod_Category'];
            }
        }
        sort($cats);
        return $cats;
    }

    public function getRelatedProducts(string $category, $excludeId, int $limit = 4): array
    {
        $out = [];
        foreach ($this->getProducts(['category' => $category, 'avail' => 'Yes']) as $p) {
            if ((int)$p['Prod_ID'] === (int)$excludeId) {
                continue;
            }
            $out[] = $p;
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    public function saveProduct(array $fields, ?int $id = null): int
    {
        $payload = [
            'name'        => $fields['name'],
            'description' => $fields['desc'] ?? '',
            'category'    => $fields['category'],
            'brand'       => $fields['brand'] ?? '',
            'price'       => (float)$fields['price'],
            'stockQty'    => (int)$fields['stock'],
            'isAvailable' => ($fields['avail'] ?? 'Yes') === 'Yes',
            'imageUrl'    => $fields['image_url'] ?? '',
            'lastUpdated' => date('c'),
        ];

        if ($id) {
            $key = self::productKeyFromId($id);
            $payload['id'] = (int)$id;
            $this->updateValue('products/' . $key, $payload);
            return (int)$id;
        }

        $newId = $this->nextCounter('product');
        $key = self::productKeyFromId($newId);
        $payload['id'] = $newId;
        $this->setValue('products/' . $key, $payload);
        return $newId;
    }

    public function deactivateProduct(int $id): void
    {
        $key = self::productKeyFromId($id);
        $this->updateValue('products/' . $key, ['isAvailable' => false, 'lastUpdated' => date('c')]);
    }

    public function toggleProductAvailability(int $id): void
    {
        $p = $this->getProduct($id);
        if (!$p) {
            return;
        }
        $new = $p['Prod_IsAvailable'] === 'Yes' ? false : true;
        $key = $p['_firebase_key'] ?? self::productKeyFromId($id);
        $this->updateValue('products/' . $key, ['isAvailable' => $new, 'lastUpdated' => date('c')]);
    }

    public function reduceProductStock($prodId, int $qty): void
    {
        $p = $this->getProduct($prodId);
        if (!$p) {
            return;
        }
        $key = $p['_firebase_key'] ?? self::productKeyFromId($prodId);
        $newStock = max(0, (int)$p['Prod_StockQty'] - $qty);
        $this->updateValue('products/' . $key, [
            'stockQty'    => $newStock,
            'isAvailable' => $newStock > 0,
            'lastUpdated' => date('c'),
        ]);
    }

    // ── Branches ─────────────────────────────────────────────────────────────

    public function updateBranch(string $key, array $data): void
    {
        $this->updateValue('branches/' . $key, $data);
    }

    public function getAllBranchesRaw(): array
    {
        return $this->getNode('branches');
    }

    public function getActiveBranches(): array
    {
        $rows = [];
        $i = 1;
        foreach ($this->getAllBranchesRaw() as $key => $data) {
            if (!is_array($data)) {
                continue;
            }
            $row = $this->branchToRow($key, $data, $i);
            if ($row['Branch_IsActive'] !== 'Yes') {
                continue;
            }
            if (!$row['Branch_ID']) {
                $row['Branch_ID'] = $i;
            }
            $rows[] = $row;
            $i++;
        }
        usort($rows, fn($a, $b) => strcmp($a['Branch_Name'], $b['Branch_Name']));
        return $rows;
    }

    public function getBranchByLegacyId(int $legacyId): ?array
    {
        foreach ($this->getAllBranchesRaw() as $key => $data) {
            if (!is_array($data)) {
                continue;
            }
            $row = $this->branchToRow($key, $data);
            if ((int)$row['Branch_ID'] === $legacyId) {
                return $row;
            }
        }
        return null;
    }

    // ── Members (users) ────────────────────────────────────────────────────

    public function getMember(string $uid): ?array
    {
        if (empty($uid)) {
            return null;
        }
        $data = $this->getValue('users/' . $uid);
        if (!is_array($data)) {
            return null;
        }
        $role = $data['role'] ?? $data['user_type'] ?? null;
        if ($role !== null && strcasecmp((string)$role, 'Member') !== 0) {
            return null;
        }
        return $this->userToMemberRow($uid, $data);
    }

    public function listMembers(string $search = '', string $status = ''): array
    {
        $rows = [];
        foreach ($this->getNode('users') as $uid => $data) {
            if (!is_array($data)) {
                continue;
            }
            $role = $data['role'] ?? $data['user_type'] ?? null;
            if ($role !== null && strcasecmp((string)$role, 'Member') !== 0) {
                continue;
            }
            $row = $this->userToMemberRow($uid, $data);
            if ($status && ($row['Mem_Status'] ?? '') !== $status) {
                continue;
            }
            if ($search) {
                $hay = strtolower($row['Mem_FirstName'] . ' ' . $row['Mem_LastName'] . ' ' . $row['Mem_Email']);
                if (strpos($hay, strtolower($search)) === false) {
                    continue;
                }
            }
            $rows[] = $row;
        }
        return $rows;
    }

    public function updateMemberStatus(string $uid, string $status): void
    {
        $this->updateValue('users/' . $uid, ['status' => $status]);
    }

    // ── Vouchers ─────────────────────────────────────────────────────────────

    public function getAllVouchersRaw(): array
    {
        return $this->getNode('vouchers');
    }

    private function countVoucherUsage(int $vouId): int
    {
        $count = 0;
        foreach ($this->getNode('orders') as $order) {
            if (is_array($order) && (int)($order['Vou_ID'] ?? 0) === $vouId) {
                $count++;
            }
        }
        return $count;
    }

    public function getVoucherByCode(string $code): ?array
    {
        $code = strtoupper(trim($code));
        foreach ($this->getAllVouchersRaw() as $key => $data) {
            if (!is_array($data)) {
                continue;
            }
            $row = $this->voucherToRow($key, $data);
            if (strtoupper($row['Vou_Code']) === $code) {
                return $row;
            }
        }
        return null;
    }

    public function getActiveVouchers(): array
    {
        $today = date('Y-m-d');
        $out = [];
        foreach ($this->getAllVouchersRaw() as $key => $data) {
            if (!is_array($data)) {
                continue;
            }
            $row = $this->voucherToRow($key, $data);
            if ($row['Vou_IsActive'] === 'Yes' && $row['Vou_ExpiryDate'] >= $today) {
                $out[] = $row;
            }
        }
        return $out;
    }

    public function getAllVouchersWithUsage(): array
    {
        $rows = [];
        foreach ($this->getAllVouchersRaw() as $key => $data) {
            if (!is_array($data)) {
                continue;
            }
            $row = $this->voucherToRow($key, $data);
            $row['times_used'] = $this->countVoucherUsage((int)$row['Vou_ID']);
            $rows[] = $row;
        }
        usort($rows, fn($a, $b) => strcmp($a['Vou_ExpiryDate'], $b['Vou_ExpiryDate']));
        return $rows;
    }

    public function saveVoucher(array $fields, ?int $id = null): int
    {
        $payload = [
            'Vou_Code'        => strtoupper($fields['code']),
            'Vou_DisType'     => $fields['disType'],
            'Vou_DisValue'    => (float)$fields['disValue'],
            'Vou_MinOrderAmt' => (float)$fields['minAmt'],
            'Vou_ExpiryDate'  => $fields['expiry'],
            'Vou_UsageLimit'  => (int)$fields['limit'],
            'Vou_IsActive'    => $fields['active'] ?? 'Yes',
        ];

        if ($id) {
            $key = 'vou_' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
            $payload['Vou_ID'] = $id;
            $this->updateValue('vouchers/' . $key, $payload);
            return $id;
        }

        $newId = $this->nextCounter('voucher');
        $key = 'vou_' . str_pad((string)$newId, 3, '0', STR_PAD_LEFT);
        $payload['Vou_ID'] = $newId;
        $this->setValue('vouchers/' . $key, $payload);
        return $newId;
    }

    public function deleteVoucher(int $id): void
    {
        $this->deleteValue('vouchers/vou_' . str_pad((string)$id, 3, '0', STR_PAD_LEFT));
    }

    public function toggleVoucher(int $id): void
    {
        $key = 'vou_' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
        $data = $this->getValue('vouchers/' . $key);
        if (!is_array($data)) {
            return;
        }
        $new = ($data['Vou_IsActive'] ?? 'Yes') === 'Yes' ? 'No' : 'Yes';
        $this->updateValue('vouchers/' . $key, ['Vou_IsActive' => $new]);
    }

    // ── Orders / payments / deliveries ───────────────────────────────────────

    public function getAllOrdersRaw(): array
    {
        return $this->getNode('orders');
    }

    private function orderKey(int $orderId): string
    {
        return 'order_' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
    }

    public function createOrder(array $params): int
    {
        $orderId = $this->nextCounter('order');
        $key = $this->orderKey($orderId);
        $now = date('Y-m-d H:i:s');

        $items = [];
        foreach ($params['cart'] as $prodId => $item) {
            $sub = $item['price'] * $item['qty'];
            $items[(string)$prodId] = [
                'Prod_ID'           => (int)$prodId,
                'OrdItem_Qty'       => (int)$item['qty'],
                'OrdItem_UnitPrice' => (float)$item['price'],
                'OrdItem_Subtotal'  => (float)$sub,
            ];
            $this->reduceProductStock($prodId, (int)$item['qty']);
        }

        $order = [
            'Order_ID'             => $orderId,
            'Mem_ID'               => $params['mem_id'],
            'Vou_ID'               => $params['vou_id'],
            'Order_Date'           => $now,
            'Order_DeliveryAddr'   => $params['delivery_addr'],
            'Order_DeliverySched'  => $params['delivery_sched'],
            'Order_DeliveryMethod' => $params['delivery_method'],
            'Order_Status'         => 'Pending',
            'Order_TotalAmount'    => (float)$params['total_amount'],
            'Order_DeliveryFee'    => (float)$params['delivery_fee'],
            'Order_PaymentMethod'  => $params['payment_method'],
            'items'                => $items,
        ];

        $payId = $this->nextCounter('payment');
        $order['payment'] = [
            'Pay_ID'          => $payId,
            'Order_ID'        => $orderId,
            'Pay_Date'        => $now,
            'Pay_Method'      => $params['payment_method'],
            'Pay_Amount'      => (float)$params['total_amount'],
            'Pay_Status'      => 'Pending',
            'Pay_TransRefNo'  => $params['trans_ref'],
        ];

        $delId = $this->nextCounter('delivery');
        $schedParts = explode('T', $params['delivery_sched']);
        $order['delivery'] = [
            'Del_ID'         => $delId,
            'Order_ID'       => $orderId,
            'Branch_ID'      => (int)$params['branch_id'],
            'Emp_ID'         => null,
            'Del_Type'       => $params['delivery_method'] === 'Pickup' ? 'Standard' : $params['delivery_method'],
            'Del_SchedDate'  => $schedParts[0] ?: date('Y-m-d'),
            'Del_SchedTime'  => isset($schedParts[1]) ? $schedParts[1] : date('H:i:s'),
            'Del_ActualDate' => null,
            'Del_Status'     => 'Pending',
            'Del_FeeCharged' => (float)$params['delivery_fee'],
        ];

        $this->setValue('orders/' . $key, $order);
        return $orderId;
    }

    private function flattenOrderRow(array $order): array
    {
        $payment = $order['payment'] ?? [];
        $row = $order;
        $row['Pay_ID'] = $payment['Pay_ID'] ?? null;
        $row['Pay_Status'] = $payment['Pay_Status'] ?? null;
        $row['Pay_Amount'] = $payment['Pay_Amount'] ?? null;
        $row['Pay_TransRefNo'] = $payment['Pay_TransRefNo'] ?? null;
        $row['Pay_Method'] = $payment['Pay_Method'] ?? null;
        return $row;
    }

    public function getOrder(int $orderId, ?string $memId = null): ?array
    {
        $data = $this->getValue('orders/' . $this->orderKey($orderId));
        if (!is_array($data)) {
            return null;
        }
        if ($memId !== null && (string)$data['Mem_ID'] !== (string)$memId) {
            return null;
        }
        return $this->flattenOrderRow($data);
    }

    public function getOrderWithVoucher(int $orderId, ?string $memId = null): ?array
    {
        $order = $this->getOrder($orderId, $memId);
        if (!$order) {
            return null;
        }
        $vouId = (int)($order['Vou_ID'] ?? 0);
        if ($vouId) {
            foreach ($this->getAllVouchersRaw() as $key => $v) {
                if (!is_array($v)) {
                    continue;
                }
                $row = $this->voucherToRow($key, $v);
                if ((int)$row['Vou_ID'] === $vouId) {
                    $order['Vou_Code'] = $row['Vou_Code'];
                    $order['Vou_DisValue'] = $row['Vou_DisValue'];
                    $order['Vou_DisType'] = $row['Vou_DisType'];
                    break;
                }
            }
        }
        return $order;
    }

    public function getOrderItems(int $orderId): array
    {
        $order = $this->getValue('orders/' . $this->orderKey($orderId));
        if (!is_array($order) || empty($order['items'])) {
            return [];
        }
        $rows = [];
        foreach ($order['items'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $prod = $this->getProduct($item['Prod_ID']);
            $rows[] = array_merge($item, [
                'Prod_Name'     => $prod['Prod_Name'] ?? 'Product',
                'Prod_ImageURL' => $prod['Prod_ImageURL'] ?? '',
                'Prod_Brand'    => $prod['Prod_Brand'] ?? '',
            ]);
        }
        return $rows;
    }

    public function getDeliveryForOrder(int $orderId): ?array
    {
        $order = $this->getValue('orders/' . $this->orderKey($orderId));
        if (!is_array($order) || empty($order['delivery'])) {
            return null;
        }
        $d = $order['delivery'];
        $branch = $this->getBranchByLegacyId((int)($d['Branch_ID'] ?? 0));
        $d['Branch_Name'] = $branch['Branch_Name'] ?? '';
        $d['Branch_City'] = $branch['Branch_City'] ?? '';

        if (!empty($d['Emp_ID'])) {
            $emp = $this->getValue('users/' . $d['Emp_ID']);
            if (is_array($emp)) {
                $d['Emp_FirstName'] = $emp['firstName'] ?? '';
                $d['Emp_LastName'] = $emp['lastName'] ?? '';
                $d['Emp_PhoneNumber'] = $emp['phone'] ?? '';
            }
        }
        return $d;
    }

    public function getOrdersForMember(string $memId): array
    {
        $rows = [];
        foreach ($this->getAllOrdersRaw() as $data) {
            if (!is_array($data) || empty($data['Order_ID']) || (string)($data['Mem_ID'] ?? '') !== (string)$memId) {
                continue;
            }
            $rows[] = $this->flattenOrderRow($data);
        }
        usort($rows, fn($a, $b) => strcmp($b['Order_Date'], $a['Order_Date']));
        return $rows;
    }

    private function memberNameForOrder(string $memId): array
    {
        $m = $this->getMember($memId);
        return [
            'Mem_FirstName' => $m['Mem_FirstName'] ?? 'Member',
            'Mem_LastName'  => $m['Mem_LastName'] ?? '',
            'Mem_PhoneNumber' => $m['Mem_PhoneNumber'] ?? '',
        ];
    }

    public function listOrders(?int $branchId, string $status = '', string $search = ''): array
    {
        $rows = [];
        foreach ($this->getAllOrdersRaw() as $data) {
            if (!is_array($data) || empty($data['Order_ID'])) {
                continue;
            }
            $delivery = $data['delivery'] ?? [];
            if ($branchId !== null && (int)($delivery['Branch_ID'] ?? 0) !== $branchId) {
                continue;
            }
            if ($status && ($data['Order_Status'] ?? '') !== $status) {
                continue;
            }
            $names = $this->memberNameForOrder((string)$data['Mem_ID']);
            $row = array_merge($this->flattenOrderRow($data), $names);
            if ($search) {
                $s = strtolower($search);
                $matchName = strpos(strtolower($row['Mem_FirstName'] . ' ' . $row['Mem_LastName']), $s) !== false;
                $matchId = (string)($data['Order_ID'] ?? '') === trim($search);
                if (!$matchName && !$matchId) {
                    continue;
                }
            }
            $rows[] = $row;
        }
        usort($rows, fn($a, $b) => strcmp($b['Order_Date'], $a['Order_Date']));
        return $rows;
    }

    public function getOrderStatusCounts(?int $branchId): array
    {
        $counts = [];
        foreach ($this->listOrders($branchId) as $o) {
            $st = $o['Order_Status'] ?? 'Pending';
            $counts[$st] = ($counts[$st] ?? 0) + 1;
        }
        return $counts;
    }

    public function updateOrderStatus(int $orderId, string $status): void
    {
        $this->updateValue('orders/' . $this->orderKey($orderId), ['Order_Status' => $status]);
    }

    public function updatePaymentByOrderId(int $orderId, array $fields): void
    {
        $path = 'orders/' . $this->orderKey($orderId) . '/payment';
        $this->updateValue($path, $fields);
    }

    public function updateDeliveryByOrderId(int $orderId, array $fields): void
    {
        $path = 'orders/' . $this->orderKey($orderId) . '/delivery';
        $this->updateValue($path, $fields);
    }

    public function getDelivery(int $delId): ?array
    {
        foreach ($this->getAllOrdersRaw() as $data) {
            if (!is_array($data) || empty($data['delivery'])) {
                continue;
            }
            if ((int)($data['delivery']['Del_ID'] ?? 0) === $delId) {
                $d = $data['delivery'];
                $d['Order_ID'] = $data['Order_ID'];
                return $d;
            }
        }
        return null;
    }

    public function updateDeliveryStatus(int $delId, string $status, ?string $riderUid = null): bool
    {
        foreach ($this->getAllOrdersRaw() as $key => $data) {
            if (!is_array($data) || empty($data['delivery'])) {
                continue;
            }
            if ((int)($data['delivery']['Del_ID'] ?? 0) !== $delId) {
                continue;
            }
            $empId = $data['delivery']['Emp_ID'] ?? null;
            if ($riderUid !== null && $empId && (string)$empId !== (string)$riderUid) {
                return false;
            }
            $orderId = (int)$data['Order_ID'];
            $this->updateValue('orders/' . $key . '/delivery', ['Del_Status' => $status]);
            if ($status === 'Delivered') {
                $this->updateValue('orders/' . $key . '/delivery', [
                    'Del_Status'     => 'Delivered',
                    'Del_ActualDate' => date('Y-m-d H:i:s'),
                ]);
                $this->updateOrderStatus($orderId, 'Delivered');
                $this->updatePaymentByOrderId($orderId, ['Pay_Status' => 'Completed']);
            } elseif ($status === 'Out for Delivery') {
                $this->updateOrderStatus($orderId, 'Out for Delivery');
            }
            return true;
        }
        return false;
    }

    public function listDeliveries(?int $branchId, string $status = ''): array
    {
        $rows = [];
        foreach ($this->getAllOrdersRaw() as $order) {
            if (!is_array($order) || empty($order['Order_ID']) || empty($order['delivery'])) {
                continue;
            }
            $d = $order['delivery'];
            if ($branchId !== null && (int)($d['Branch_ID'] ?? 0) !== $branchId) {
                continue;
            }
            if ($status && ($d['Del_Status'] ?? '') !== $status) {
                continue;
            }
            $names = $this->memberNameForOrder((string)$order['Mem_ID']);
            $branch = $this->getBranchByLegacyId((int)($d['Branch_ID'] ?? 0));
            $drvFirst = '';
            $drvLast = '';
            if (!empty($d['Emp_ID'])) {
                $emp = $this->getValue('users/' . $d['Emp_ID']);
                if (is_array($emp)) {
                    $drvFirst = $emp['firstName'] ?? '';
                    $drvLast = $emp['lastName'] ?? '';
                }
            }
            $rows[] = array_merge($d, [
                'Order_DeliveryAddr'   => $order['Order_DeliveryAddr'] ?? '',
                'Order_TotalAmount'    => $order['Order_TotalAmount'] ?? 0,
                'Order_DeliveryMethod' => $order['Order_DeliveryMethod'] ?? '',
                'Order_PaymentMethod'  => $order['Order_PaymentMethod'] ?? '',
                'Order_Status'         => $order['Order_Status'] ?? '',
                'Mem_FirstName'        => $names['Mem_FirstName'],
                'Mem_LastName'         => $names['Mem_LastName'],
                'Branch_Name'          => $branch['Branch_Name'] ?? '',
                'DrvFirst'             => $drvFirst,
                'DrvLast'              => $drvLast,
            ]);
        }
        return $rows;
    }

    public function getOrderForAdmin(int $orderId): ?array
    {
        $order = $this->getOrderWithVoucher($orderId);
        if (!$order) {
            return null;
        }
        $m = $this->getMember((string)$order['Mem_ID']);
        if ($m) {
            $order['Mem_FirstName'] = $m['Mem_FirstName'];
            $order['Mem_LastName'] = $m['Mem_LastName'];
            $order['Mem_Email'] = $m['Mem_Email'];
            $order['Mem_PhoneNumber'] = $m['Mem_PhoneNumber'];
        }
        $order['Pay_MethodUsed'] = $order['Pay_Method'] ?? $order['Order_PaymentMethod'] ?? '';
        return $order;
    }

    public function assignDelivery(int $delId, ?string $empUid, string $status): void
    {
        foreach ($this->getAllOrdersRaw() as $key => $order) {
            if (!is_array($order) || empty($order['delivery'])) {
                continue;
            }
            if ((int)($order['delivery']['Del_ID'] ?? 0) !== $delId) {
                continue;
            }
            $patch = ['Del_Status' => $status, 'Emp_ID' => $empUid];
            if ($status === 'Delivered') {
                $patch['Del_ActualDate'] = date('Y-m-d H:i:s');
                $this->updateOrderStatus((int)$order['Order_ID'], 'Delivered');
                $this->updatePaymentByOrderId((int)$order['Order_ID'], ['Pay_Status' => 'Completed']);
            }
            $this->updateValue('orders/' . $key . '/delivery', $patch);
            return;
        }
    }

    public function orderBelongsToBranch(int $orderId, int $branchId): bool
    {
        $d = $this->getDeliveryForOrder($orderId);
        return $d && (int)($d['Branch_ID'] ?? 0) === $branchId;
    }

    public function getDeliveriesForRider(string $riderUid): array
    {
        $rows = [];
        foreach ($this->getAllOrdersRaw() as $order) {
            if (!is_array($order) || empty($order['delivery'])) {
                continue;
            }
            $d = $order['delivery'];
            if ((string)($d['Emp_ID'] ?? '') !== (string)$riderUid) {
                continue;
            }
            if (in_array($d['Del_Status'] ?? '', ['Delivered', 'Failed'], true)) {
                continue;
            }
            $names = $this->memberNameForOrder((string)$order['Mem_ID']);
            $branch = $this->getBranchByLegacyId((int)($d['Branch_ID'] ?? 0));
            $rows[] = array_merge($d, [
                'Order_DeliveryAddr'  => $order['Order_DeliveryAddr'] ?? '',
                'Order_TotalAmount'   => $order['Order_TotalAmount'] ?? 0,
                'Order_PaymentMethod' => $order['Order_PaymentMethod'] ?? '',
                'Mem_FirstName'       => $names['Mem_FirstName'],
                'Mem_LastName'        => $names['Mem_LastName'],
                'Mem_PhoneNumber'     => $names['Mem_PhoneNumber'],
                'Branch_Name'         => $branch['Branch_Name'] ?? '',
            ]);
        }
        usort($rows, fn($a, $b) => strcmp(($a['Del_SchedDate'] ?? '') . ($a['Del_SchedTime'] ?? ''), ($b['Del_SchedDate'] ?? '') . ($b['Del_SchedTime'] ?? '')));
        return $rows;
    }

    public function countRiderDeliveriesToday(string $riderUid): int
    {
        $today = date('Y-m-d');
        $count = 0;
        foreach ($this->getAllOrdersRaw() as $order) {
            if (!is_array($order) || empty($order['delivery'])) {
                continue;
            }
            $d = $order['delivery'];
            if ((string)($d['Emp_ID'] ?? '') !== (string)$riderUid) {
                continue;
            }
            if (($d['Del_Status'] ?? '') !== 'Delivered') {
                continue;
            }
            $actual = $d['Del_ActualDate'] ?? '';
            if ($actual && strpos($actual, $today) === 0) {
                $count++;
            }
        }
        return $count;
    }

    public function getDeliveryHistoryForRider(string $riderUid): array
    {
        $rows = [];
        foreach ($this->getAllOrdersRaw() as $order) {
            if (!is_array($order) || empty($order['delivery'])) {
                continue;
            }
            $d = $order['delivery'];
            if ((string)($d['Emp_ID'] ?? '') !== (string)$riderUid) {
                continue;
            }
            if (!in_array($d['Del_Status'] ?? '', ['Delivered', 'Failed'], true)) {
                continue;
            }
            $names = $this->memberNameForOrder((string)$order['Mem_ID']);
            $rows[] = array_merge($d, [
                'Order_DeliveryAddr' => $order['Order_DeliveryAddr'] ?? '',
                'Order_TotalAmount'  => $order['Order_TotalAmount'] ?? 0,
                'Mem_FirstName'      => $names['Mem_FirstName'],
                'Mem_LastName'       => $names['Mem_LastName'],
            ]);
        }
        usort($rows, fn($a, $b) => strcmp($b['Del_ActualDate'] ?? '', $a['Del_ActualDate'] ?? ''));
        return $rows;
    }

    // ── Refunds ──────────────────────────────────────────────────────────────

    public function getAllRefundsRaw(): array
    {
        return $this->getNode('refunds');
    }

    public function createRefund(int $orderId, int $payId, string $memId, float $amount, string $reason): int
    {
        $refId = $this->nextCounter('refund');
        $key = 'ref_' . str_pad((string)$refId, 5, '0', STR_PAD_LEFT);
        $this->setValue('refunds/' . $key, [
            'Ref_ID'     => $refId,
            'Order_ID'   => $orderId,
            'Pay_ID'     => $payId,
            'Mem_ID'     => $memId,
            'Ref_Amount' => $amount,
            'Ref_Reason' => $reason,
            'Ref_Date'   => date('Y-m-d H:i:s'),
            'Ref_Status' => 'Requested',
            'Emp_ID'     => null,
        ]);
        return $refId;
    }

    public function hasActiveRefund(int $orderId): bool
    {
        foreach ($this->getAllRefundsRaw() as $data) {
            if (!is_array($data)) {
                continue;
            }
            if ((int)($data['Order_ID'] ?? 0) === $orderId && in_array($data['Ref_Status'] ?? '', ['Requested', 'Approved'], true)) {
                return true;
            }
        }
        return false;
    }

    public function listRefunds(?int $branchId, string $status = ''): array
    {
        $rows = [];
        foreach ($this->getAllRefundsRaw() as $key => $data) {
            if (!is_array($data) || empty($data['Order_ID'])) {
                continue;
            }
            $order = $this->getOrder((int)$data['Order_ID']);
            if (!$order) {
                continue;
            }
            if ($branchId !== null && !$this->orderBelongsToBranch((int)$data['Order_ID'], $branchId)) {
                continue;
            }
            if ($status && ($data['Ref_Status'] ?? '') !== $status) {
                continue;
            }
            $names = $this->memberNameForOrder((string)$order['Mem_ID']);
            $delivery = $order['delivery'] ?? [];
            $branch = $this->getBranchByLegacyId((int)($delivery['Branch_ID'] ?? 0));
            $handledFirst = '';
            if (!empty($data['Emp_ID'])) {
                $emp = $this->getValue('users/' . $data['Emp_ID']);
                if (is_array($emp)) {
                    $handledFirst = $emp['firstName'] ?? '';
                }
            }
            $rows[] = array_merge($data, [
                'Mem_FirstName'     => $names['Mem_FirstName'],
                'Mem_LastName'      => $names['Mem_LastName'],
                'Order_TotalAmount' => $order['Order_TotalAmount'] ?? 0,
                'Pay_Amount'        => $order['payment']['Pay_Amount'] ?? $order['Order_TotalAmount'] ?? 0,
                'Branch_Name'       => $branch['Branch_Name'] ?? '',
                'HandledByFirst'    => $handledFirst,
            ]);
        }
        return $rows;
    }

    public function updateRefundStatus(int $refId, string $status, ?string $empUid = null): void
    {
        foreach ($this->getAllRefundsRaw() as $key => $data) {
            if (!is_array($data) || (int)($data['Ref_ID'] ?? 0) !== $refId) {
                continue;
            }
            $patch = ['Ref_Status' => $status];
            if ($empUid) {
                $patch['Emp_ID'] = $empUid;
            }
            $this->updateValue('refunds/' . $key, $patch);
            if ($status === 'Processed') {
                $this->updatePaymentByOrderId((int)$data['Order_ID'], ['Pay_Status' => 'Refunded']);
            }
            return;
        }
    }

    public function refundBelongsToBranch(int $refId, int $branchId): bool
    {
        foreach ($this->getAllRefundsRaw() as $data) {
            if (!is_array($data) || (int)($data['Ref_ID'] ?? 0) !== $refId) {
                continue;
            }
            return $this->orderBelongsToBranch((int)$data['Order_ID'], $branchId);
        }
        return false;
    }

    // ── Employees ────────────────────────────────────────────────────────────

    public function getEmployee(string $uid): ?array
    {
        $data = $this->getValue('users/' . $uid);
        if (!is_array($data) || ($data['role'] ?? '') === 'Member') {
            return null;
        }
        return $this->userToEmployeeRow($uid, $data);
    }

    public function listDeliveryEmployees(?int $branchId): array
    {
        $rows = [];
        foreach ($this->getNode('users') as $uid => $data) {
            if (!is_array($data) || ($data['role'] ?? '') !== 'Delivery') {
                continue;
            }
            if (($data['status'] ?? 'Active') !== 'Active') {
                continue;
            }
            $row = $this->userToEmployeeRow($uid, $data);
            if ($branchId !== null && (int)$row['Branch_ID'] !== $branchId) {
                continue;
            }
            $rows[] = $row;
        }
        return $rows;
    }

    // ── Dashboard stats ──────────────────────────────────────────────────────

    public function getDashboardStats(?int $branchId): array
    {
        $orders = $this->listOrders($branchId);
        $pending = count(array_filter($orders, fn($o) => ($o['Order_Status'] ?? '') === 'Pending'));
        $revenue = array_sum(array_map(fn($o) => (float)($o['Order_TotalAmount'] ?? 0), array_filter($orders, fn($o) => ($o['Order_Status'] ?? '') === 'Delivered')));
        $products = count($this->getProducts());
        $members = count($this->listMembers());
        return [
            'total_orders'   => count($orders),
            'pending_orders' => $pending,
            'revenue'        => $revenue,
            'products'       => $products,
            'members'        => $members,
        ];
    }
}
