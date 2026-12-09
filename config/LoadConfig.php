<?php

//load .env file
require_once realpath(__DIR__ . "/../vendor/autoload.php");
use Dotenv\Dotenv;
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();


//get app name from .env file
$appName = $_ENV['APP_NAME'];
$DB_CONNECTION = $_ENV['DB_CONNECTION'];
$DB_HOST = $_ENV['DB_HOST'];
$DB_PORT = $_ENV['DB_PORT'];
$DB_DATABASE = $_ENV['DB_DATABASE'];
$DB_USERNAME = $_ENV['DB_USERNAME'];
$DB_PASSWORD = $_ENV['DB_PASSWORD'];
$DB_CHARSET = $_ENV['DB_CHARSET'];


?>