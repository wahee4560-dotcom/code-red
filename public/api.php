<?php
/** Web entry point: session, CSRF check and JSON replies. */
require __DIR__ . '/../src/app.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'campus360') { http_response_code(403); exit('{"error":"Forbidden"}'); }
try {
    $user = $_SESSION['user'] ?? [];
    $route = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';
    [$code, $data] = handle(connect(), $method, $route, $method === 'POST' ? $_POST : $_GET, $user, $_FILES['photo'] ?? null);
    if ($route === 'login' && $code === 200) session_regenerate_id(true);
    $_SESSION['user'] = $user;
} catch (Throwable $e) {
    error_log($e->getMessage()); $code = 500; $data = ['error' => 'Something went wrong'];
}
http_response_code($code);
echo json_encode($data);
