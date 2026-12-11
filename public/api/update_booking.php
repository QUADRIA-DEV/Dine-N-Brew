<?php
require_once __DIR__ . '/../../src/auth.php';

startAdminSession();
http_response_code(isset($_SESSION['administrator']) ? 404 : 401);
