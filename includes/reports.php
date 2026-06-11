<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/inventory.php';
require_once __DIR__ . '/suppliers.php';

function reportsJsonFile(): string
{
    return dirname(__DIR__) . '/data/reports.json';
}

function loadReportsJson(): array
{
    $file = reportsJsonFile();
    if (!file_exists($file)) {
        return [];
    }
    $data = json_decode(file_get_contents($file), true);

    return is_array($data) ? $data : [];
}

function saveReportsJson(array $rows): bool
{
    $dir = dirname(reportsJsonFile());
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return file_put_contents(
        reportsJsonFile(),
        json_encode(array_values($rows), JSON_PRETTY_PRINT)
    ) !== false;
}

function normalizeReportRow(array $row): array
{
    return [
        'id' => (string) ($row['report_record_id'] ?? $row['id'] ?? uniqid('rep_', true)),
        'ownerId' => $row['owner_id'] ?? $row['ownerId'] ?? '',
        'type' => strtolower(trim($row['report_type'] ?? $row['type'] ?? 'inventory')),
        'title' => trim($row['title'] ?? ''),
        'periodLabel' => trim($row['period_label'] ?? $row['periodLabel'] ?? ''),
        'format' => strtoupper(trim($row['format'] ?? 'PDF')),
        'periodKey' => trim($row['period_key'] ?? $row['periodKey'] ?? 'month'),
        'generatedAt' => date('c', strtotime($row['generated_at'] ?? $row['generatedAt'] ?? 'now') ?: time()),
    ];
}

function getReportsForOwner(string $ownerId): array
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return [];
    }

    $pdo = getDb();

    if ($pdo) {
        $stmt = $pdo->prepare(
            'SELECT report_record_id, owner_id, report_type, title, period_label, format, period_key, generated_at
             FROM USER_REPORTS
             WHERE owner_id = :owner
             ORDER BY generated_at DESC'
        );
        $stmt->execute(['owner' => $ownerId]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = normalizeReportRow($row);
        }

        return $items;
    }

    $items = [];
    foreach (loadReportsJson() as $row) {
        if (($row['ownerId'] ?? '') === $ownerId) {
            $items[] = normalizeReportRow($row);
        }
    }

    usort($items, fn ($a, $b) => strcmp($b['generatedAt'], $a['generatedAt']));

    return $items;
}

function reportTypeLabel(string $type): string
{
    return match ($type) {
        'fifo' => 'FIFO',
        'supplier' => 'Supplier',
        'expiry' => 'Expiry',
        default => 'Inventory',
    };
}

function currentPeriodLabel(): string
{
    return date('F Y');
}

function currentPeriodKey(): string
{
    return 'month';
}

/**
 * @return array{success: bool, error?: string, report?: array}
 */
function generateReport(string $ownerId, string $type): array
{
    $type = strtolower(trim($type));
    $allowed = ['inventory', 'fifo', 'supplier', 'expiry'];

    if (!in_array($type, $allowed, true)) {
        return ['success' => false, 'error' => 'Invalid report type.'];
    }

    $inventory = getInventoryForOwner($ownerId);
    $suppliers = getSuppliersForOwner($ownerId);

    if ($type === 'supplier' && $suppliers === []) {
        return ['success' => false, 'error' => 'Add suppliers before generating a supplier report.'];
    }

    if ($type !== 'supplier' && $inventory === []) {
        return ['success' => false, 'error' => 'Add inventory before generating this report.'];
    }

    $periodLabel = currentPeriodLabel();
    $periodKey = currentPeriodKey();
    $format = $type === 'fifo' ? 'CSV' : 'PDF';

    $title = match ($type) {
        'fifo' => $periodLabel . ' FIFO Compliance',
        'supplier' => 'Supplier Performance — ' . $periodLabel,
        'expiry' => 'Expiry & Waste — ' . $periodLabel,
        default => $periodLabel . ' Inventory Summary',
    };

    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO USER_REPORTS (owner_id, report_type, title, period_label, format, period_key)
                 VALUES (:owner, :type, :title, :period, :format, :period_key)'
            );
            $stmt->execute([
                'owner' => $ownerId,
                'type' => $type,
                'title' => $title,
                'period' => $periodLabel,
                'format' => $format,
                'period_key' => $periodKey,
            ]);

            $row = normalizeReportRow([
                'report_record_id' => $pdo->lastInsertId(),
                'owner_id' => $ownerId,
                'report_type' => $type,
                'title' => $title,
                'period_label' => $periodLabel,
                'format' => $format,
                'period_key' => $periodKey,
            ]);

            return ['success' => true, 'report' => $row];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Could not save report.'];
        }
    }

    $rows = loadReportsJson();
    $row = normalizeReportRow([
        'id' => uniqid('rep_', true),
        'ownerId' => $ownerId,
        'report_type' => $type,
        'title' => $title,
        'period_label' => $periodLabel,
        'format' => $format,
        'period_key' => $periodKey,
    ]);
    $rows[] = $row;

    if (!saveReportsJson($rows)) {
        return ['success' => false, 'error' => 'Could not save reports file.'];
    }

    return ['success' => true, 'report' => $row];
}

/**
 * @return array<string, mixed>
 */
function computeReportStats(string $ownerId, array $reports): array
{
    $inventory = getInventoryForOwner($ownerId);
    $invStats = computeInventoryStats($inventory);
    $fifoStats = computeFifoStats(getFifoQueueForOwner($ownerId));

    $thisMonth = date('Y-m');
    $reportsThisMonth = 0;
    foreach ($reports as $report) {
        if (str_starts_with(substr($report['generatedAt'], 0, 7), $thisMonth)) {
            $reportsThisMonth++;
        }
    }

    return [
        'reportsGenerated' => count($reports),
        'reportsThisMonth' => $reportsThisMonth,
        'wasteReduction' => $invStats['wasteReduction'],
        'stockTurnover' => $invStats['batchCount'] > 0
            ? round($invStats['totalUnits'] / max(1, $invStats['batchCount']), 1)
            : 0,
        'fifoProgress' => $fifoStats['fifoProgress'],
    ];
}

/**
 * Last 6 months of batch intake counts for chart.
 *
 * @return list<array{label: string, count: int, height: int}>
 */
function buildStockMovementChart(string $ownerId): array
{
    $months = [];
    for ($i = 5; $i >= 0; $i--) {
        $key = date('Y-m', strtotime("-{$i} months"));
        $months[$key] = [
            'label' => date('M', strtotime($key . '-01')),
            'count' => 0,
        ];
    }

    foreach (getInventoryForOwner($ownerId) as $item) {
        $key = substr($item['createdAt'], 0, 7);
        if (isset($months[$key])) {
            $months[$key]['count']++;
        }
    }

    $max = 1;
    foreach ($months as $m) {
        $max = max($max, $m['count']);
    }

    $chart = [];
    foreach ($months as $m) {
        $chart[] = [
            'label' => $m['label'],
            'count' => $m['count'],
            'height' => (int) round(($m['count'] / $max) * 100),
        ];
    }

    return $chart;
}

/**
 * @return list<array{strong: string, span: string, badge: string, badgeClass: string}>
 */
function buildReportHighlights(string $ownerId): array
{
    $inventory = getInventoryForOwner($ownerId);
    $invStats = computeInventoryStats($inventory);
    $fifoStats = computeFifoStats(getFifoQueueForOwner($ownerId));
    $supplierStats = computeSupplierStats(getSuppliersForOwner($ownerId));

    if ($inventory === [] && $supplierStats['total'] === 0) {
        return [[
            'strong' => 'No data yet',
            'span' => 'Add inventory and suppliers to unlock report insights',
            'badge' => 'Start',
            'badgeClass' => '',
        ]];
    }

    $highlights = [];

    if ($inventory !== []) {
        $highlights[] = [
            'strong' => 'FIFO health: ' . $invStats['wasteReduction'] . '% outside 30-day risk',
            'span' => $fifoStats['expiringThisWeek'] . ' batch(es) expiring within 7 days',
            'badge' => $fifoStats['expiringThisWeek'] > 0 ? 'Action' : 'Good',
            'badgeClass' => $fifoStats['expiringThisWeek'] > 0 ? 'urgent' : '',
        ];
        $highlights[] = [
            'strong' => $invStats['lowStock'] . ' low-stock batch(es)',
            'span' => $invStats['outOfStock'] . ' out of stock · ' . $invStats['totalUnits'] . ' total units',
            'badge' => $invStats['lowStock'] > 0 ? 'Action' : 'Good',
            'badgeClass' => $invStats['lowStock'] > 0 ? 'urgent' : '',
        ];
    }

    if ($supplierStats['total'] > 0) {
        $highlights[] = [
            'strong' => $supplierStats['active'] . ' active supplier(s)',
            'span' => 'Avg lead time ' . $supplierStats['avgLeadTime'] . ' days · ' . $supplierStats['pending'] . ' pending',
            'badge' => 'Info',
            'badgeClass' => '',
        ];
    }

    return $highlights;
}

function handleReportPost(string $ownerId): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    if (($_POST['action'] ?? '') !== 'generate') {
        return;
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(generateReport($ownerId, $_POST['reportType'] ?? 'inventory'));
    exit;
}
