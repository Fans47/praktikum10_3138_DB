<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$organizer_users = DB::table('users')->where('role', 'organizer')->get();
echo "Organizer users: " . count($organizer_users) . "\n";
foreach ($organizer_users as $u) {
    echo "  - {$u->name} (ID: {$u->id}, organizer_id: {$u->organizer_id})\n";
}

$organizers = DB::table('organizers')->get();
echo "\nOrganizers: " . count($organizers) . "\n";
foreach ($organizers as $o) {
    echo "  - {$o->name} (ID: {$o->id}, status: {$o->status})\n";
}
?>
