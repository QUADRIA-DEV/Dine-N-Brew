<?php
require_once __DIR__ . '/../../src/auth.php';

requireAdministrator();
http_response_code(404);
