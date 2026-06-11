<?php

require_once __DIR__ . '/db.php';

function suppliersJsonFile(): string
{
    return dirname(__DIR__) . '/data/suppliers.json';
}

function loadSuppliersJson(): array
{
    $file = suppliersJsonFile();
    if (!file_exists($file)) {
        return [];
    }
    $data = json_decode(file_get_contents($file), true);

    return is_array($data) ? $data : [];
}

function saveSuppliersJson(array $rows): bool
{
    $dir = dirname(suppliersJsonFile());
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return file_put_contents(
        suppliersJsonFile(),
        json_encode(array_values($rows), JSON_PRETTY_PRINT)
    ) !== false;
}

function normalizeSupplierRow(array $row): array
{
    $status = strtolower(trim($row['status'] ?? 'active'));
    if (!in_array($status, ['active', 'pending', 'inactive'], true)) {
        $status = 'active';
    }

    $lastOrder = $row['last_order_date'] ?? $row['lastOrderDate'] ?? null;
    if ($lastOrder === '') {
        $lastOrder = null;
    }

    return [
        'id' => (string) ($row['supplier_record_id'] ?? $row['id'] ?? uniqid('sup_', true)),
        'ownerId' => $row['owner_id'] ?? $row['ownerId'] ?? '',
        'name' => trim($row['supplier_name'] ?? $row['name'] ?? ''),
        'contactName' => trim($row['contact_name'] ?? $row['contactName'] ?? ''),
        'email' => trim($row['email'] ?? ''),
        'phone' => trim($row['phone'] ?? ''),
        'category' => trim($row['category'] ?? ''),
        'leadTimeDays' => max(0, (int) ($row['lead_time_days'] ?? $row['leadTimeDays'] ?? 0)),
        'status' => $status,
        'notes' => trim($row['notes'] ?? ''),
        'lastOrderDate' => $lastOrder,
        'updatedAt' => date('c', strtotime($row['updated_at'] ?? $row['updatedAt'] ?? 'now') ?: time()),
    ];
}

function rowSupplierFromDb(array $row): array
{
    return normalizeSupplierRow($row);
}

function getSuppliersForOwner(string $ownerId): array
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return [];
    }

    $pdo = getDb();

    if ($pdo) {
        $stmt = $pdo->prepare(
            'SELECT supplier_record_id, owner_id, supplier_name, contact_name, email, phone,
                    category, lead_time_days, status, notes, last_order_date, updated_at
             FROM USER_SUPPLIERS
             WHERE owner_id = :owner
             ORDER BY supplier_name ASC'
        );
        $stmt->execute(['owner' => $ownerId]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = rowSupplierFromDb($row);
        }

        return $items;
    }

    $items = [];
    foreach (loadSuppliersJson() as $row) {
        if (($row['ownerId'] ?? '') === $ownerId) {
            $items[] = normalizeSupplierRow($row);
        }
    }

    usort($items, fn ($a, $b) => strcmp($a['name'], $b['name']));

    return $items;
}

function countInventoryByCategory(string $ownerId, string $category): int
{
    require_once __DIR__ . '/inventory.php';
    $count = 0;
    foreach (getInventoryForOwner($ownerId) as $item) {
        if (strcasecmp($item['category'], $category) === 0) {
            $count++;
        }
    }

    return $count;
}

function supplierInitials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts) {
        return '??';
    }
    $first = strtoupper(substr($parts[0], 0, 1));
    $second = isset($parts[1]) ? strtoupper(substr($parts[1], 0, 1)) : '';

    return $first . ($second !== '' ? $second : strtoupper(substr($parts[0], 1, 1)));
}

function formatLastOrder(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $ts = strtotime($date);

    return $ts ? date('M d, Y', $ts) : '—';
}

function supplierStatusLabel(string $status): string
{
    return match ($status) {
        'pending' => 'Pending Order',
        'inactive' => 'Inactive',
        default => 'Active',
    };
}

/**
 * @return array<string, mixed>
 */
function computeSupplierStats(array $suppliers): array
{
    $active = 0;
    $pending = 0;
    $inactive = 0;
    $leadTotal = 0;

    foreach ($suppliers as $supplier) {
        if ($supplier['status'] === 'active') {
            $active++;
        } elseif ($supplier['status'] === 'pending') {
            $pending++;
        } else {
            $inactive++;
        }
        $leadTotal += (int) $supplier['leadTimeDays'];
    }

    $count = count($suppliers);
    $avgLead = $count > 0 ? round($leadTotal / $count, 1) : 0;

    return [
        'total' => $count,
        'active' => $active,
        'pending' => $pending,
        'inactive' => $inactive,
        'avgLeadTime' => $avgLead,
    ];
}

/**
 * @return array{success: bool, error?: string, supplier?: array}
 */
function addSupplier(string $ownerId, array $input): array
{
    $name = trim($input['supplierName'] ?? $input['name'] ?? '');
    $contact = trim($input['contactName'] ?? '');
    $email = trim($input['email'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $category = trim($input['category'] ?? '');
    $leadTime = max(0, (int) ($input['leadTimeDays'] ?? 0));
    $status = strtolower(trim($input['status'] ?? 'active'));
    $notes = trim($input['notes'] ?? '');
    $lastOrder = trim($input['lastOrderDate'] ?? '');

    if ($ownerId === '') {
        return ['success' => false, 'error' => 'You must be logged in.'];
    }

    if ($name === '' || $category === '') {
        return ['success' => false, 'error' => 'Supplier name and category are required.'];
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Please enter a valid email address.'];
    }

    if (!in_array($status, ['active', 'pending', 'inactive'], true)) {
        $status = 'active';
    }

    $lastOrderDate = $lastOrder !== '' ? $lastOrder : null;

    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO USER_SUPPLIERS
                 (owner_id, supplier_name, contact_name, email, phone, category, lead_time_days, status, notes, last_order_date)
                 VALUES (:owner, :name, :contact, :email, :phone, :category, :lead, :status, :notes, :last_order)'
            );
            $stmt->execute([
                'owner' => $ownerId,
                'name' => $name,
                'contact' => $contact,
                'email' => $email,
                'phone' => $phone,
                'category' => $category,
                'lead' => $leadTime,
                'status' => $status,
                'notes' => $notes,
                'last_order' => $lastOrderDate,
            ]);

            $id = (string) $pdo->lastInsertId();
            $row = normalizeSupplierRow([
                'supplier_record_id' => $id,
                'owner_id' => $ownerId,
                'supplier_name' => $name,
                'contact_name' => $contact,
                'email' => $email,
                'phone' => $phone,
                'category' => $category,
                'lead_time_days' => $leadTime,
                'status' => $status,
                'notes' => $notes,
                'last_order_date' => $lastOrderDate,
            ]);

            return ['success' => true, 'supplier' => $row];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Could not save supplier.'];
        }
    }

    $rows = loadSuppliersJson();
    $row = normalizeSupplierRow([
        'id' => uniqid('sup_', true),
        'ownerId' => $ownerId,
        'supplier_name' => $name,
        'contact_name' => $contact,
        'email' => $email,
        'phone' => $phone,
        'category' => $category,
        'lead_time_days' => $leadTime,
        'status' => $status,
        'notes' => $notes,
        'last_order_date' => $lastOrderDate,
    ]);
    $rows[] = $row;

    if (!saveSuppliersJson($rows)) {
        return ['success' => false, 'error' => 'Could not save suppliers file.'];
    }

    return ['success' => true, 'supplier' => $row];
}

function handleSupplierPost(string $ownerId): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    if (($_POST['action'] ?? '') !== 'add') {
        return;
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(addSupplier($ownerId, $_POST));
    exit;
}
