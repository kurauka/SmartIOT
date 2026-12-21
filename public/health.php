<?php
header('Content-Type: application/json');
try { require_once __DIR__.'/../app/config/database.php'; db()->query('SELECT 1'); echo json_encode(['status'=>'ok']); } catch (Throwable $e) { error_log('Health check database connection failed: '.$e->getMessage()); http_response_code(503); echo json_encode(['status'=>'unavailable']); }
