<?php
session_start();

require_once dirname(__DIR__) . '/app/config/config.php';
require_once APP_ROOT . '/core/Database.php';
require_once APP_ROOT . '/core/Controller.php';
require_once APP_ROOT . '/core/App.php';

$app = new App();
