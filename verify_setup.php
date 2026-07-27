<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Organizer Data ===\n";
$organizer = DB::table('organizers')->find(1);
echo "Name: {$organizer->name}\n";
echo "Status: {$organizer->status}\n\n";

echo "=== User Data ===\n";
$user = DB::table('users')->find(4);
echo "Name: {$user->name}\n";
echo "Email: {$user->email}\n";
echo "Role: {$user->role}\n";
echo "Organizer ID: {$user->organizer_id}\n";
echo "Organizer Role: {$user->organizer_role}\n\n";

echo "=== Events from Organizer ===\n";
$events = DB::table('events')->where('organizer_id', 1)->get();
echo "Total events: " . count($events) . "\n";
if (count($events) == 0) {
    echo "⚠ No events yet. Creating sample event...\n";
    
    $eventId = DB::table('events')->insertGetId([
        'category_id' => 1,
        'organizer_id' => 1,
        'title' => 'Sample Event from Organizer',
        'description' => 'This is a sample event',
        'date' => now()->addDays(7),
        'location' => 'Jakarta',
        'price' => 50000,
        'stock' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    echo "✓ Event created with ID: {$eventId}\n";
}

echo "\n=== Database Connection Test ===\n";
try {
    $result = DB::select('SELECT 1 as test');
    echo "✓ Database connection OK\n";
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}
?>
