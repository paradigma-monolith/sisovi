<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Antrian;

$antrians = Antrian::orderBy('id_antrian', 'desc')->take(10)->get();
echo "Antrian sample count: " . $antrians->count() . "\n";
foreach ($antrians as $a) {
    echo "- [ID: {$a->id_antrian}] No: {$a->no_antrian} | Status: '{$a->status}' | Dilayani Oleh: '{$a->dilayani_oleh}' | Tanggal: {$a->tanggal_pelayanan}\n";
}
