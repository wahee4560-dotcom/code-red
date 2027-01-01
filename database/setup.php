<?php
require __DIR__ . '/../src/db.php';
setup(connect(), env('STAFF_PASSWORD', ''));
echo "Database ready\n";
