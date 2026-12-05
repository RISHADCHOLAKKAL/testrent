<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$dashSection = 'tenant';
require_once ROOT_PATH . '/includes/inspections_view.php';

