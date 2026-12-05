<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$dashSection = 'owner';
require_once ROOT_PATH . '/includes/chat_view.php';

