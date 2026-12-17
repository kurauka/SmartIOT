<?php
declare(strict_types=1);
require_once __DIR__.'/../app/config/database.php';
$sql=file_get_contents(__DIR__.'/../database/migrations/001_initial_schema.sql');
if($sql===false) throw new RuntimeException('Migration missing');
db()->exec($sql);
echo "Database migration completed.\n";
