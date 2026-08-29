<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$inv = App\Models\Invoice::create([
    'file_path' => 'test', 
    'file_hash' => 'hash1', 
    'original_filename' => 'test.pdf', 
    'status' => App\Enums\InvoiceStatus::Uploaded, 
    'total_amount' => 0
]);

App\Jobs\ProcessInvoiceJob::dispatch($inv);

echo "Success: Created invoice ID " . $inv->id . "\n";
