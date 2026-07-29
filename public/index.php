<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/routes.php';

http_response_code(404);
view('errors/404');
exit;
