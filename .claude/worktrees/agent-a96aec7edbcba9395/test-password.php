<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$users = User::all();

echo "=== PASSWORD DEBUG ===\n\n";
echo "Total Users: {$users->count()}\n\n";

foreach ($users as $user) {
    echo "User ID: {$user->id}\n";
    echo "Email: {$user->email}\n";
    echo "Name: {$user->name}\n";
    echo "Hash: {$user->password}\n\n";
}

echo "\n--- Testing current logged-in user ---\n";
$user = User::first();

echo "Testing passwords for {$user->email}:\n";
foreach ($testPasswords as $pwd) {
    $match = Hash::check($pwd, $user->password);
    echo "  '$pwd': " . ($match ? '✅ MATCH' : '❌ NO MATCH') . "\n";
}

echo "\n--- Testing ADMIN user ---\n";
$admin = User::where('email', 'admin@khogach.vn')->first();

$testPasswords = [
    'Admin@123456',
    'admin@123456',
    'password',
    'Admin123456',
    '12345678',
    'tomvo360',
];

echo "Testing passwords for {$admin->email}:\n";
foreach ($testPasswords as $pwd) {
    $match = Hash::check($pwd, $admin->password);
    echo "  '$pwd': " . ($match ? '✅ MATCH' : '❌ NO MATCH') . "\n";
}

echo "\n";