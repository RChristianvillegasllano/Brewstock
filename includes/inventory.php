<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notifications.php';

function inventoryJsonFile(): string
{
    return dirname(__DIR__) . '/data/inventory.json';
}

function loadInventoryJson(): array
{
    $file = inventoryJsonFile();

    if (!file_exists($file)) {
        return [];
    }

    $data = json_decode(file_get_contents($file), true);

    return is_array($data) ? $data : [];
}

function saveInventoryJson(array $rows): bool
{
    $dir = dirname(inventoryJsonFile());

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return file_put_contents(
        inventoryJsonFile(),
        json_encode(array_values($rows), JSON_PRETTY_PRINT)
    ) !== false;
}

function normalizeBatchRow(array $row): array
{
    $expiry = $row['expiry_date'] ?? $row['expiry'] ?? null;
    if ($expiry === '' || $expiry === null) {
        $expiry = null;
    } elseif (strlen($expiry) > 10) {
        $expiry = substr($expiry, 0, 10);
    }

    $updated = $row['updated_at'] ?? $row['updatedAt'] ?? $row['created_at'] ?? date('c');

    $created = $row['created_at'] ?? $row['createdAt'] ?? $updated;

    return [
        'id' => (string) ($row['batch_record_id'] ?? $row['id'] ?? uniqid('batch_', true)),
        'ownerId' => $row['owner_id'] ?? $row['ownerId'] ?? '',
        'sku' => trim($row['sku'] ?? ''),
        'name' => trim($row['product_name'] ?? $row['name'] ?? ''),
        'category' => trim($row['category'] ?? ''),
        'batch' => trim($row['batch_code'] ?? $row['batch'] ?? ''),
        'quantity' => max(0, (int) ($row['quantity'] ?? 0)),
        'unit' => trim($row['unit'] ?? 'units') ?: 'units',
        'expiry' => $expiry,
        'createdAt' => date('c', strtotime($created) ?: time()),
        'updatedAt' => date('c', strtotime($updated) ?: time()),
    ];
}

function rowFromDb(array $row): array
{
    return normalizeBatchRow([
        'batch_record_id' => $row['batch_record_id'],
        'owner_id' => $row['owner_id'],
        'sku' => $row['sku'],
        'product_name' => $row['product_name'],
        'category' => $row['category'],
        'batch_code' => $row['batch_code'],
        'quantity' => $row['quantity'],
        'unit' => $row['unit'],
        'expiry_date' => $row['expiry_date'],
        'created_at' => $row['created_at'] ?? null,
        'updated_at' => $row['updated_at'],
    ]);
}

function getInventoryForOwner(string $ownerId): array
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return [];
    }

    $pdo = getDb();

    if ($pdo) {
        $stmt = $pdo->prepare(
            'SELECT batch_record_id, owner_id, sku, product_name, category, batch_code,
                    quantity, unit, expiry_date, updated_at
             FROM INVENTORY_BATCHES
             WHERE owner_id = :owner
             ORDER BY expiry_date IS NULL, expiry_date ASC, updated_at DESC'
        );
        $stmt->execute(['owner' => $ownerId]);

        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = rowFromDb($row);
        }

        return $items;
    }

    $items = [];
    foreach (loadInventoryJson() as $row) {
        if (($row['ownerId'] ?? '') === $ownerId) {
            $items[] = normalizeBatchRow($row);
        }
    }

    usort($items, function (array $a, array $b): int {
        $expA = $a['expiry'] ?? '9999-12-31';
        $expB = $b['expiry'] ?? '9999-12-31';
        if ($expA !== $expB) {
            return strcmp($expA, $expB);
        }

        return strcmp($b['updatedAt'], $a['updatedAt']);
    });

    return $items;
}

function getAllInventoryBatches(): array
{
    $pdo = getDb();

    if ($pdo) {
        $stmt = $pdo->query(
            'SELECT batch_record_id, owner_id, sku, product_name, category, batch_code,
                    quantity, unit, expiry_date, updated_at
             FROM INVENTORY_BATCHES
             ORDER BY updated_at DESC'
        );

        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = rowFromDb($row);
        }

        return $items;
    }

    return array_map('normalizeBatchRow', loadInventoryJson());
}

function formatRelativeTime(string $iso): string
{
    $timestamp = strtotime($iso);

    if ($timestamp === false) {
        return 'Just now';
    }

    $diff = time() - $timestamp;

    if ($diff < 60) {
        return 'Just now';
    }

    if ($diff < 3600) {
        $mins = (int) floor($diff / 60);

        return $mins . ' min' . ($mins === 1 ? '' : 's') . ' ago';
    }

    if ($diff < 86400) {
        $hours = (int) floor($diff / 3600);

        return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
    }

    $days = (int) floor($diff / 86400);

    return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
}

function daysUntilExpiry(?string $expiryDate): int
{
    if ($expiryDate === null || $expiryDate === '') {
        return 9999;
    }

    $expiry = strtotime($expiryDate . ' 23:59:59');
    $today = strtotime('today');

    if ($expiry === false) {
        return 9999;
    }

    return (int) floor(($expiry - $today) / 86400);
}

/**
 * @return array{label: string, priority: string}
 */
function fifoStatusForItem(array $item): array
{
    $days = daysUntilExpiry($item['expiry'] ?? null);

    if ($days <= 7) {
        return ['label' => 'FIFO Priority', 'priority' => 'critical'];
    }

    if ($days <= 30) {
        return ['label' => 'Release Soon', 'priority' => 'warning'];
    }

    return ['label' => 'In Good Standing', 'priority' => 'normal'];
}

function stockStatusForQuantity(int $quantity, int $lowThreshold = 20): string
{
    if ($quantity <= 0) {
        return 'out';
    }

    if ($quantity < $lowThreshold) {
        return 'low';
    }

    return 'in-stock';
}

function stockStatusLabel(string $status): string
{
    return match ($status) {
        'out' => 'Out of Stock',
        'low' => 'Low Stock',
        default => 'In Stock',
    };
}

function categorySlug(string $category): string
{
    $map = [
        'Coffee Beans' => 'beans',
        'Dairy' => 'dairy',
        'Syrups' => 'syrups',
        'Dry Goods' => 'dry',
        'Packaging' => 'packaging',
    ];

    if (isset($map[$category])) {
        return $map[$category];
    }

    return preg_replace('/[^a-z0-9]+/', '-', strtolower($category)) ?: 'other';
}

function formatExpiryDisplay(?string $expiryDate): string
{
    if ($expiryDate === null || $expiryDate === '') {
        return '—';
    }

    $timestamp = strtotime($expiryDate);

    return $timestamp ? date('M d, Y', $timestamp) : '—';
}

function formatExpiryShort(?string $expiryDate): string
{
    if ($expiryDate === null || $expiryDate === '') {
        return 'No expiry';
    }

    $timestamp = strtotime($expiryDate);

    return $timestamp ? ('Exp: ' . date('M Y', $timestamp)) : 'No expiry';
}

function formatQuantityLabel(array $item): string
{
    $qty = (int) ($item['quantity'] ?? 0);
    $unit = trim($item['unit'] ?? 'units');

    return $qty . ' ' . $unit;
}

/**
 * @return list<array<string, mixed>>
 */
function inventoryToLandingCards(array $items, int $limit = 0): array
{
    $cards = [];

    foreach ($items as $item) {
        $fifo = fifoStatusForItem($item);

        $cards[] = [
            'id' => $item['id'],
            'name' => $item['name'],
            'batch' => 'Batch #' . $item['batch'],
            'time' => formatRelativeTime($item['updatedAt']),
            'qty' => formatQuantityLabel($item),
            'exp' => formatExpiryShort($item['expiry']),
            'tag' => $fifo['label'],
            'priority' => $fifo['priority'],
            'searchText' => strtolower(implode(' ', [
                $item['name'],
                $item['batch'],
                $item['sku'],
                $fifo['label'],
            ])),
        ];
    }

    if ($limit > 0) {
        return array_slice($cards, 0, $limit);
    }

    return $cards;
}

/**
 * @return array<string, mixed>
 */
function computeInventoryStats(array $items): array
{
    $batchCount = count($items);
    $totalUnits = 0;
    $expiringSoon = 0;
    $safeBatches = 0;
    $lowStock = 0;
    $outOfStock = 0;
    $inStock = 0;
    $lastUpdated = null;

    foreach ($items as $item) {
        $qty = (int) $item['quantity'];
        $totalUnits += $qty;
        $days = daysUntilExpiry($item['expiry'] ?? null);

        if ($days <= 7) {
            $expiringSoon++;
        }

        if ($days > 30 || $item['expiry'] === null) {
            $safeBatches++;
        }

        $status = stockStatusForQuantity($qty);
        if ($status === 'out') {
            $outOfStock++;
        } elseif ($status === 'low') {
            $lowStock++;
        } else {
            $inStock++;
        }

        $ts = strtotime($item['updatedAt'] ?? '');
        if ($ts !== false && ($lastUpdated === null || $ts > $lastUpdated)) {
            $lastUpdated = $ts;
        }
    }

    $wasteReduction = $batchCount > 0
        ? (int) round(($safeBatches / $batchCount) * 100)
        : 0;

    return [
        'batchCount' => $batchCount,
        'totalUnits' => $totalUnits,
        'expiringSoon' => $expiringSoon,
        'lowStock' => $lowStock,
        'outOfStock' => $outOfStock,
        'inStock' => $inStock,
        'wasteReduction' => $wasteReduction,
        'lastUpdatedLabel' => $lastUpdated ? date('M j, g:i A', $lastUpdated) : '—',
    ];
}

/**
 * @return array{success: bool, error?: string, batch?: array}
 */
function addInventoryBatch(string $ownerId, array $input): array
{
    $ownerId = trim($ownerId);
    $name = trim($input['productName'] ?? $input['name'] ?? '');
    $sku = trim($input['sku'] ?? '');
    $category = trim($input['category'] ?? '');
    $batch = trim($input['batch'] ?? $input['batchCode'] ?? '');
    $quantity = (int) ($input['quantity'] ?? 0);
    $unit = trim($input['unit'] ?? 'units') ?: 'units';
    $expiry = trim($input['expiry'] ?? '');

    if ($ownerId === '') {
        return ['success' => false, 'error' => 'You must be logged in to add inventory.'];
    }

    if ($name === '' || $sku === '' || $category === '' || $batch === '') {
        return ['success' => false, 'error' => 'Product name, SKU, category, and batch ID are required.'];
    }

    if ($quantity < 1) {
        return ['success' => false, 'error' => 'Quantity must be at least 1.'];
    }

    $expiryDate = $expiry !== '' ? $expiry : null;

    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO INVENTORY_BATCHES
                 (owner_id, sku, product_name, category, batch_code, quantity, unit, expiry_date)
                 VALUES (:owner, :sku, :name, :category, :batch, :qty, :unit, :expiry)'
            );
            $stmt->execute([
                'owner' => $ownerId,
                'sku' => $sku,
                'name' => $name,
                'category' => $category,
                'batch' => $batch,
                'qty' => $quantity,
                'unit' => $unit,
                'expiry' => $expiryDate,
            ]);

            $id = (string) $pdo->lastInsertId();
            $row = normalizeBatchRow([
                'batch_record_id' => $id,
                'owner_id' => $ownerId,
                'sku' => $sku,
                'product_name' => $name,
                'category' => $category,
                'batch_code' => $batch,
                'quantity' => $quantity,
                'unit' => $unit,
                'expiry_date' => $expiryDate,
                'updated_at' => date('c'),
            ]);

            createNotification($ownerId, 'product_added', 'Product added', "$name (Batch $batch) added to inventory with $quantity $unit.");

            return ['success' => true, 'batch' => $row];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Could not save to database. Please try again.'];
        }
    }

    $rows = loadInventoryJson();
    $row = normalizeBatchRow([
        'id' => uniqid('batch_', true),
        'ownerId' => $ownerId,
        'sku' => $sku,
        'name' => $name,
        'category' => $category,
        'batch' => $batch,
        'quantity' => $quantity,
        'unit' => $unit,
        'expiry' => $expiryDate,
        'updatedAt' => date('c'),
    ]);
    $rows[] = $row;

    if (!saveInventoryJson($rows)) {
        return ['success' => false, 'error' => 'Could not save inventory file. Check folder permissions.'];
    }

    return ['success' => true, 'batch' => $row];
}

function fifoPrioritySlug(array $item): string
{
    $days = daysUntilExpiry($item['expiry'] ?? null);

    if ($days <= 7) {
        return 'critical';
    }

    if ($days <= 30) {
        return 'urgent';
    }

    return 'normal';
}

function fifoPriorityLabel(string $slug): string
{
    return match ($slug) {
        'critical' => 'Critical',
        'urgent' => 'Urgent',
        default => 'Normal',
    };
}

function formatDaysLeftLabel(int $days): string
{
    if ($days <= 0) {
        return 'expires today';
    }

    if ($days === 1) {
        return '1 day left';
    }

    return $days . ' days left';
}

/**
 * @return array{label: string, class: string}
 */
function expiryAlertBadge(int $days): array
{
    if ($days <= 1) {
        return ['label' => 'Critical', 'class' => 'urgent'];
    }

    if ($days <= 7) {
        return ['label' => 'Urgent', 'class' => 'urgent'];
    }

    if ($days <= 14) {
        return ['label' => 'Soon', 'class' => ''];
    }

    return ['label' => 'Watch', 'class' => ''];
}

/**
 * Batches with expiry within N days, soonest first.
 *
 * @return list<array<string, mixed>>
 */
function getExpirationAlertsForOwner(string $ownerId, int $withinDays = 30, int $limit = 5): array
{
    $alerts = [];

    foreach (getInventoryForOwner($ownerId) as $item) {
        if ((int) ($item['quantity'] ?? 0) <= 0) {
            continue;
        }

        if ($item['expiry'] === null || $item['expiry'] === '') {
            continue;
        }

        $days = daysUntilExpiry($item['expiry']);
        if ($days > $withinDays) {
            continue;
        }

        $badge = expiryAlertBadge($days);
        $alerts[] = [
            'name' => $item['name'],
            'batch' => $item['batch'],
            'days' => $days,
            'daysLabel' => formatDaysLeftLabel($days),
            'badge' => $badge['label'],
            'badgeClass' => $badge['class'],
        ];
    }

    usort($alerts, fn (array $a, array $b): int => $a['days'] <=> $b['days']);

    return array_slice($alerts, 0, $limit);
}

/**
 * @return list<array{name: string, quantity: int, unit: string}>
 */
function getRecentInventoryRows(string $ownerId, int $limit = 3): array
{
    $items = getInventoryForOwner($ownerId);

    usort($items, fn (array $a, array $b): int => strcmp($b['updatedAt'], $a['updatedAt']));

    $rows = [];
    foreach (array_slice($items, 0, $limit) as $item) {
        $rows[] = [
            'name' => $item['name'],
            'quantity' => (int) $item['quantity'],
            'unit' => $item['unit'],
        ];
    }

    return $rows;
}

function fifoDashboardSubtitle(array $row, bool $isFirst): string
{
    if ($isFirst) {
        return 'Oldest · release first';
    }

    if (($row['expiry'] ?? '—') === '—') {
        return 'Queued · no expiry set';
    }

    return 'Queued · ' . $row['expiry'];
}

/**
 * Active batches only, sorted for FIFO release (earliest expiry first).
 *
 * @return list<array<string, mixed>>
 */
function getFifoQueueForOwner(string $ownerId): array
{
    $items = array_values(array_filter(
        getInventoryForOwner($ownerId),
        fn (array $item): bool => (int) ($item['quantity'] ?? 0) > 0
    ));

    $queue = [];
    $rank = 1;

    foreach ($items as $item) {
        $priority = fifoPrioritySlug($item);
        $days = daysUntilExpiry($item['expiry'] ?? null);
        $createdDate = substr($item['createdAt'], 0, 10);

        $queue[] = [
            'rank' => $rank++,
            'id' => $item['id'],
            'batch' => $item['batch'],
            'sku' => $item['sku'],
            'name' => $item['name'],
            'category' => $item['category'],
            'categorySlug' => categorySlug($item['category']),
            'received' => formatExpiryDisplay($createdDate),
            'receivedTs' => strtotime($createdDate) ?: time(),
            'expiry' => formatExpiryDisplay($item['expiry']),
            'quantity' => (int) $item['quantity'],
            'priority' => $priority,
            'priorityLabel' => fifoPriorityLabel($priority),
            'daysUntilExpiry' => $days,
            'expiryCaption' => $days <= 9998
                ? ($days <= 0 ? 'expires today' : $days . ' day' . ($days === 1 ? '' : 's') . ' to expiry')
                : 'no expiry set',
        ];
    }

    return $queue;
}

/**
 * @return array<string, mixed>
 */
function computeFifoStats(array $queue): array
{
    $batchCount = count($queue);
    $productNames = [];
    $readyToRelease = 0;
    $expiringThisWeek = 0;
    $totalQueueDays = 0;

    foreach ($queue as $row) {
        $productNames[$row['name']] = true;

        if ($row['priority'] === 'critical' || $row['priority'] === 'urgent') {
            $readyToRelease++;
        }

        if ($row['daysUntilExpiry'] <= 7) {
            $expiringThisWeek++;
        }

        $receivedTs = (int) ($row['receivedTs'] ?? time());
        $totalQueueDays += max(0, (int) floor((time() - $receivedTs) / 86400));
    }

    $avgDays = $batchCount > 0 ? (int) round($totalQueueDays / $batchCount) : 0;
    $releasedEstimate = $batchCount > 0
        ? (int) round((($batchCount - $expiringThisWeek) / $batchCount) * 100)
        : 0;

    return [
        'queuedBatches' => $batchCount,
        'uniqueProducts' => count($productNames),
        'readyToRelease' => $readyToRelease,
        'expiringThisWeek' => $expiringThisWeek,
        'avgQueueDays' => $avgDays,
        'fifoProgress' => $releasedEstimate,
    ];
}

/**
 * @return array{success: bool, error?: string, released?: array}
 */
function releaseNextFifoBatch(string $ownerId): array
{
    $queue = getFifoQueueForOwner($ownerId);

    if ($queue === []) {
        return ['success' => false, 'error' => 'No batches in the queue to release. Add inventory first.'];
    }

    $next = $queue[0];
    $result = deleteInventoryBatch($ownerId, (string) $next['id']);

    if (!$result['success']) {
        return $result;
    }

    return [
        'success' => true,
        'released' => $next,
        'message' => 'Released batch ' . $next['batch'] . ' (' . $next['name'] . ').',
    ];
}

/**
 * @return array{success: bool, error?: string}
 */
function deleteInventoryBatch(string $ownerId, string $batchId): array
{
    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'DELETE FROM INVENTORY_BATCHES WHERE owner_id = :owner AND batch_record_id = :id'
            );
            $stmt->execute(['owner' => $ownerId, 'id' => $batchId]);

            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'error' => 'Batch not found.'];
            }

            return ['success' => true];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Could not release batch.'];
        }
    }

    $rows = loadInventoryJson();
    $found = false;
    $filtered = [];

    foreach ($rows as $row) {
        $id = (string) ($row['id'] ?? $row['batch_record_id'] ?? '');
        if (($row['ownerId'] ?? '') === $ownerId && $id === $batchId) {
            $found = true;
            continue;
        }
        $filtered[] = $row;
    }

    if (!$found) {
        return ['success' => false, 'error' => 'Batch not found.'];
    }

    if (!saveInventoryJson($filtered)) {
        return ['success' => false, 'error' => 'Could not update inventory file.'];
    }

    return ['success' => true];
}

function handleInventoryPost(string $ownerId): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $jsonActions = ['add', 'release'];

    if (!in_array($action, $jsonActions, true)) {
        return;
    }

    header('Content-Type: application/json; charset=utf-8');

    if ($action === 'release') {
        echo json_encode(releaseNextFifoBatch($ownerId));
        exit;
    }

    echo json_encode(addInventoryBatch($ownerId, $_POST));
    exit;
}
