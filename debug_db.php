<?php
require_once "includes/db_connect.php";

echo "<h2>Detailed Database Debug Information</h2>";

try {
    // Get server info
    $port = $pdo->query("SELECT @@port")->fetchColumn();
    $version = $pdo->query("SELECT VERSION()")->fetchColumn();
    $user = $pdo->query("SELECT USER()")->fetchColumn();

    echo "Connected to: <b>" . $db . "</b><br>";
    echo "Host used in config: <b>" . $host . "</b><br>";
    echo "Actual MySQL Port: <b style='color: blue; font-size: 1.2em;'>" . $port . "</b><br>";
    echo "MySQL Version: <b>" . $version . "</b><br>";
    echo "Logged in as: <b>" . $user . "</b><br>";

    // Check tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<h3>Tables in database:</h3><ul>";
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "<li>Table: <b>$table</b> - Rows: <b>$count</b></li>";
    }
    echo "</ul>";

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
