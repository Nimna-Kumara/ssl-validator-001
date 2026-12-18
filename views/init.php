<?php
// Load Main class
require_once dirname(__DIR__) . '/core/Main.php';

try {

    $main = new Main();
    $main->refreshDB();

} catch (Throwable $e) {

    error_log("Database refresh failed: " . $e->getMessage());

}

require_once __DIR__ . '/home.php';

?>