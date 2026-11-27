<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Room;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            // الطابق الأول
            '101', '102', '103', '104',
            '105', '106',

            // الطابق الثاني
            '201', '202', '203', '204',
            '205', '206',
        ];

        foreach ($rooms as $roomNumber) {
            Room::updateOrCreate(
                ['room_number' => $roomNumber],
                [
                    'floor' => substr($roomNumber, 0, 1),
                    'room_type' => 'standard',
                    'is_active' => true,
                ]
            );
        }
    }
}
