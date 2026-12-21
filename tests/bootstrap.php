<?php

// PHPUnit and its standalone recovery workers use the same public, test-only fixture.
// Override both sources Laravel reads, without changing database or release settings.
$_SERVER['APP_KEY'] = $_ENV['APP_KEY'] = str_repeat('test', 8);
$_SERVER['APP_PREVIOUS_KEYS'] = $_ENV['APP_PREVIOUS_KEYS'] = '';

require_once dirname(__DIR__).'/vendor/autoload.php';
