<?php
require_once __DIR__ . '/config/db.php';

$q = trim((string)($_GET['q'] ?? ''));
$results = [
    'products' => [],
    'pages' => [],
    'jobs' => [],
];

function pgTableExists(PDO $pdo, string $tableName): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1
         FROM information_schema.tables
         WHERE table_schema = 'public' AND table_name = :table_name
         LIMIT 1"
    );
    $stmt->execute([':table_name' => $tableName]);
    return (bool)$stmt->fetchColumn();
}

function pgColumnExists(PDO $pdo, string $tableName, string $columnName): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1
         FROM information_schema.columns
         WHERE table_schema = 'public'
           AND table_name = :table_name
           AND column_name = :column_name
         LIMIT 1"
    );
    $stmt->execute([
        ':table_name' => $tableName,
        ':column_name' => $column_name,
    ]);
    return (bool)$stmt->fetchColumn();
}

if ($q !== '') {
    $like = '%' . $q . '%';

    if (pgTableExists($pdo, 'products')) {
        $hasBarcode = pgColumnExists($pdo, 'products', 'barcode');
        $hasDesc = pgColumnExists($pdo, 'products', 'description');

        $whereParts = ["title ILIKE :q"];
        if ($hasBarcode) {
            $whereParts[] = "barcode ILIKE :q";
        }
        if ($hasDesc) {
            $whereParts[] = "description ILIKE :q";
        }

        $sql = "SELECT * FROM products WHERE (" . implode(' OR ', $whereParts) . ") ORDER BY id DESC LIMIT 50";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':q' => $like]);
        $results['products'] = $stmt->fetchAll();
    }

    if (pgTableExists($pdo, 'pages')) {
        $sql = "SELECT * FROM pages
                WHERE (status = 'published' OR status IS NULL)
                  AND (title ILIKE :q OR content ILIKE :q)
                ORDER BY id DESC LIMIT 50";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':q' => $like]);
        $results['pages'] = $stmt->fetchAll();
    }

    if (pgTableExists($pdo, 'job_positions')) {
        $sql = "SELECT * FROM job_positions
                WHERE (is_open = 1 OR is_open IS NULL)
                  AND (title ILIKE :q OR department ILIKE :q OR description ILIKE :q)
                ORDER BY id DESC LIMIT 50";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':q' => $like]);
        $results['jobs'] = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ค้นหา - BCatMart</title>
</head>
<body>
    <form method="get" action="search.php">
        <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="ค้นหาสินค้า บทความ ตำแหน่งงาน">
        <button type="submit">ค้นหา</button>
    </form>

    <?php if ($q !== ''): ?>
        <h2>สินค้า (<?= count($results['products']) ?>)</h2>
        <ul>
            <?php foreach ($results['products'] as $item): ?>
                <li><?= htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>

        <h2>หน้าข้อมูล / บทความ (<?= count($results['pages']) ?>)</h2>
        <ul>
            <?php foreach ($results['pages'] as $item): ?>
                <li><?= htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>

        <h2>ตำแหน่งงาน (<?= count($results['jobs']) ?>)</h2>
        <ul>
            <?php foreach ($results['jobs'] as $item): ?>
                <li><?= htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>