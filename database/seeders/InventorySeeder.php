<?php

namespace Database\Seeders;

use App\Models\Inventory;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        // Data placeholder dummy — silakan ubah melalui menu Admin > Inventaris
        $items = [
            ['equipment_code' => 'EQ-001', 'equipment_name' => 'Drum Set Acoustic [Placeholder]', 'quantity' => 1, 'status' => 'Available', 'notes' => 'Data dummy sementara'],
            ['equipment_code' => 'EQ-002', 'equipment_name' => 'Ampli Gitar Marshall [Placeholder]', 'quantity' => 2, 'status' => 'Available', 'notes' => 'Data dummy sementara'],
            ['equipment_code' => 'EQ-003', 'equipment_name' => 'Ampli Bass [Placeholder]', 'quantity' => 1, 'status' => 'Available', 'notes' => 'Data dummy sementara'],
            ['equipment_code' => 'EQ-004', 'equipment_name' => 'Keyboard Stage [Placeholder]', 'quantity' => 1, 'status' => 'Available', 'notes' => 'Data dummy sementara'],
            ['equipment_code' => 'EQ-005', 'equipment_name' => 'Mixer Audio & Mic Set [Placeholder]', 'quantity' => 1, 'status' => 'Available', 'notes' => 'Data dummy sementara'],
        ];

        foreach ($items as $item) {
            Inventory::updateOrCreate(['equipment_code' => $item['equipment_code']], $item);
        }
    }
}
