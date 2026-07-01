<?php

require __DIR__.'/../vendor/autoload.php';

if (extension_loaded('pdo_sqlite')) {
    return;
}

Dotenv\Dotenv::createMutable(dirname(__DIR__), '.env.testing')->safeLoad();
