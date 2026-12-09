<?php
require_once __DIR__ . '/core/App.php';
echo '<pre>';
print_r((new App())->checkAllDomains());