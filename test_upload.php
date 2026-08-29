<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Using the valid dummy PDF
$file = new Illuminate\Http\UploadedFile(__DIR__.'/dummy.pdf', 'dummy.pdf', 'application/pdf', null, true);
$req = Illuminate\Http\Request::create('/invoices', 'POST', [], [], ['files' => [$file]]);
app()->instance('request', $req);

$ctrl = app()->make(App\Http\Controllers\InvoiceController::class);
try {
    $ctrl->store($req);
    echo "Success!\n";
} catch (\Illuminate\Validation\ValidationException $e) {
    echo "Validation Error:\n";
    print_r($e->errors());
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
