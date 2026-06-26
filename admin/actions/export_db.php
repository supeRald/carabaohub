<?php
// admin/actions/export_db.php
require_once '../../config/db_connect.php';

$filename = "carabaohub_backup_" . date('Y-m-d_H-i-s') . ".sql";
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename=' . $filename);

// Ito ay simple export (Tables structure and data)
// Sa local (XAMPP), mas mabilis kung gagamit ka ng mysqldump kung may access ka.
// Pero heto ang pure PHP fallback:

$tables = array();
$result = $pdo->query("SHOW TABLES");
while ($row = $result->fetch(PDO::FETCH_NUM)) {
    $tables[] = $row[0];
}

$return = "";
foreach ($tables as $table) {
    $result = $pdo->query("SELECT * FROM $table");
    $num_fields = $result->columnCount();

    $return .= "DROP TABLE IF EXISTS $table;";
    $row2 = $pdo->query("SHOW CREATE TABLE $table")->fetch(PDO::FETCH_NUM);
    $return .= "\n\n" . $row2[1] . ";\n\n";

    while ($row = $result->fetch(PDO::FETCH_NUM)) {
        $return .= "INSERT INTO $table VALUES(";
        for ($j = 0; $j < $num_fields; $j++) {
            $row[$j] = addslashes($row[$j]);
            if (isset($row[$j])) { $return .= '"' . $row[$j] . '"'; } else { $return .= '""'; }
            if ($j < ($num_fields - 1)) { $return .= ','; }
        }
        $return .= ");\n";
    }
    $return .= "\n\n\n";
}

echo $return;
exit;