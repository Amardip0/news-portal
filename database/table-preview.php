<?php
session_start();
require_once __DIR__ . '/../config/database.php';

require_admin_auth($conn, '../admin/login.php', false, true);

$allowedTables = [];
$tablesRes = $conn->query('SHOW TABLES');
while ($tablesRes && ($row = $tablesRes->fetch_row())) {
    $allowedTables[] = $row[0];
}

$requested = $_GET['table'] ?? ($allowedTables[0] ?? '');
$table = in_array($requested, $allowedTables, true) ? $requested : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview: <?= e($table ?: 'Select Table') ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl font-bold text-[#134E5E]">
                <i class="fas fa-table mr-2"></i>
                Preview: <?= e($table ?: 'Select a Table') ?>
            </h1>
            <div class="flex items-center gap-3">
                <form method="GET" class="flex items-center gap-2">
                    <select name="table" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm">
                        <?php foreach ($allowedTables as $t): ?>
                            <option value="<?= e($t) ?>" <?= $t === $table ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <a href="schema-viewer.php" class="px-4 py-2 bg-[#134E5E] text-white rounded-lg text-sm hover:opacity-90">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Schema
                </a>
            </div>
        </div>

        <?php
        if ($table !== '') {
            $result = $conn->query("SELECT * FROM `{$table}` LIMIT 50");
            if ($result && $result->num_rows > 0) {
                echo '<div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">';
                echo '<table class="min-w-full divide-y divide-gray-200">';
                echo '<thead class="bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white"><tr>';
                $hiddenCols = ['password', 'reset_token', 'otp_code'];
                $fields = [];
                while ($field = $result->fetch_field()) {
                    $fields[] = $field->name;
                    echo '<th class="px-6 py-3 text-left text-xs font-semibold uppercase">' . e($field->name) . '</th>';
                }
                echo '</tr></thead><tbody class="divide-y divide-gray-200">';
                while ($row = $result->fetch_assoc()) {
                    echo '<tr class="hover:bg-gray-50">';
                    foreach ($fields as $colName) {
                        $val = in_array($colName, $hiddenCols, true) && !empty($row[$colName]) ? '[REDACTED]' : ($row[$colName] ?? 'NULL');
                        echo '<td class="px-6 py-4 text-sm text-gray-800 border">' . e($val) . '</td>';
                    }
                    echo '</tr>';
                }
                echo '</tbody></table></div>';
            } else {
                echo '<div class="text-center py-12 bg-white rounded-lg border border-gray-200">';
                echo '<i class="fas fa-database text-5xl text-gray-300 mb-4"></i>';
                echo '<p class="text-gray-600">No data found in table: ' . e($table) . '</p>';
                echo '</div>';
            }
        } else {
            echo '<div class="bg-white p-8 rounded-lg border border-red-200 text-red-700">Invalid or unknown table selected.</div>';
        }
        ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>
