<?php
require_once __DIR__ . '/../config/config.php';
require_role('owner');
redirect('auth/verification.php');
