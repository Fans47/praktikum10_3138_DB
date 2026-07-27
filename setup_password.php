<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Update password user organizer
$password = 'password123';
DB::table('users')->where('id', 4)->update([
    'password' => Hash::make($password),
    'updated_at' => now(),
]);

echo "✓ Organizer password updated\n";
echo "Email: organizer@amikom.ac.id\n";
echo "Password: {$password}\n";
?>
