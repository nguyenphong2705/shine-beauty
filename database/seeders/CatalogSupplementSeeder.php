<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class CatalogSupplementSeeder extends Seeder
{
    public function run(): void
    {
        Product::ensureUnder500kProductsSeeded();
    }
}
