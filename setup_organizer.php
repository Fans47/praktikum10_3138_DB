<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Buat Organizer baru
$organizer = DB::table('organizers')->insertGetId([
    'name' => 'Organizer Contoh',
    'slug' => Str::slug('Organizer Contoh'),
    'description' => 'Organizer untuk testing',
    'email' => 'organizer@example.com',
    'phone' => '081234567890',
    'address' => 'Jalan Contoh No. 1',
    'status' => 'active',
    'verified_at' => now(),
    'created_at' => now(),
    'updated_at' => now(),
]);

echo "✓ Organizer created with ID: {$organizer}\n";

// Link user ke organizer
DB::table('users')->where('id', 4)->update([
    'organizer_id' => $organizer,
    'organizer_role' => 'owner',
    'updated_at' => now(),
]);

echo "✓ User (ID: 4) linked to organizer (ID: {$organizer}) as owner\n";

$user = DB::table('users')->find(4);
echo "\nUser now: {$user->name} (organizer_id: {$user->organizer_id}, organizer_role: {$user->organizer_role})\n";
?>
