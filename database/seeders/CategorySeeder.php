<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'cafe' => [
                [
                    'ar' => 'المشروبات الساخنة',
                    'en' => 'Hot Drinks',
                    'fr' => 'Boissons chaudes',
                    'id' => 'Minuman Panas',
                    'tr' => 'Sıcak İçecekler',
                    'uz' => 'Issiq ichimliklar',
                ],
                [
                    'ar' => 'المشروبات الباردة',
                    'en' => 'Cold Drinks',
                    'fr' => 'Boissons froides',
                    'id' => 'Minuman Dingin',
                    'tr' => 'Soğuk İçecekler',
                    'uz' => 'Sovuq ichimliklar',
                ],
                [
                    'ar' => 'الأطعمة والوجبات',
                    'en' => 'Food and Meals',
                    'fr' => 'Repas et nourriture',
                    'id' => 'Makanan',
                    'tr' => 'Yiyecekler',
                    'uz' => 'Taomlar',
                ],
            ],

            'laundry' => [
                [
                    'ar' => 'الغسيل',
                    'en' => 'Washing',
                    'fr' => 'Lavage',
                    'id' => 'Pencucian',
                    'tr' => 'Yıkama',
                    'uz' => 'Yuvish',
                ],
                [
                    'ar' => 'الكي',
                    'en' => 'Ironing',
                    'fr' => 'Repassage',
                    'id' => 'Menyetrika',
                    'tr' => 'Ütüleme',
                    'uz' => 'Dazmollash',
                ],
            ],

            'room-service' => [
                [
                    'ar' => 'مستلزمات الغرف',
                    'en' => 'Room Supplies',
                    'fr' => 'Fournitures de chambre',
                    'id' => 'Perlengkapan Kamar',
                    'tr' => 'Oda Malzemeleri',
                    'uz' => 'Xona jihozlari',
                ],
                [
                    'ar' => 'طلبات إضافية',
                    'en' => 'Additional Requests',
                    'fr' => 'Demandes supplémentaires',
                    'id' => 'Permintaan Tambahan',
                    'tr' => 'Ek Talepler',
                    'uz' => 'Qo‘shimcha so‘rovlar',
                ],
            ],

            'hotel-services' => [
                [
                    'ar' => 'المساعدة والاستقبال',
                    'en' => 'Assistance and Reception',
                    'fr' => 'Assistance et réception',
                    'id' => 'Bantuan dan Resepsionis',
                    'tr' => 'Yardım ve Resepsiyon',
                    'uz' => 'Yordam va qabulxona',
                ],
                [
                    'ar' => 'الصيانة',
                    'en' => 'Maintenance',
                    'fr' => 'Maintenance',
                    'id' => 'Pemeliharaan',
                    'tr' => 'Bakım',
                    'uz' => 'Ta’mirlash',
                ],
            ],
        ];

        foreach ($categories as $serviceSlug => $items) {
            $service = Service::where('slug', $serviceSlug)->firstOrFail();

            foreach ($items as $index => $name) {
                Category::updateOrCreate(
                    [
                        'service_id' => $service->id,
                        'sort_order' => $index + 1,
                    ],
                    [
                        'name' => $name,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}