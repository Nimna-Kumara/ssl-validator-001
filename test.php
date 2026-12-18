<?php

$cssPath = __DIR__ . '/views/css/header.css';

echo "Expected path: " . $cssPath . "<br>";

if (file_exists($cssPath)) {
    echo "CSS file exists!";
} else {
    echo "CSS file NOT found!";
}