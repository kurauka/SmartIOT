<?php
header('Content-Type: application/json');
try { require_once __DIR__.'/../app/config/database.php'; db()->query('SELECT 1'); echo json_encode(['status'=>'ok']); } catch (Throwable $e) { http_response_code(503); echo json_encode(['status'=>'unavailable']); }
