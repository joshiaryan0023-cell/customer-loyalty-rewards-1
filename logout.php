<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
start_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); session_destroy(); }
redirect('index.php');
