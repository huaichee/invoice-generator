<?php

namespace Database\Seeders;

use App\Models\Invoice;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with a few sample invoices.
     */
    public function run(): void
    {
        Invoice::factory()->count(3)->withItems(3)->create();
    }
}
