<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'slug' => 'room-service',
                'name' => [
                    'ar' => 'خدمات الغرف',
                    'en' => 'Room Service',
                    'fr' => 'Service en chambre',
                    'id' => 'Layanan Kamar',
                    'tr' => 'Oda Servisi',
                    'uz' => 'Xona xizmati',
                ],
                'description' => [
                    'ar' => 'خدمات وطلبات الغرف',
                    'en' => 'Room services and requests',
                    'fr' => 'Services et demandes en chambre',
                    'id' => 'Layanan dan permintaan kamar',
                    'tr' => 'Oda hizmetleri ve talepleri',
                    'uz' => 'Xona xizmatlari va so‘rovlari',
                ],
                'sort_order' => 1,
            ],
            [
                'slug' => 'cafe',
                'name' => [
                    'ar' => 'الكافيه',
                    'en' => 'Cafe',
                    'fr' => 'Café',
                    'id' => 'Kafe',
                    'tr' => 'Kafe',
                    'uz' => 'Kafe',
                ],
                'description' => [
                    'ar' => 'المشروبات والأطعمة',
                    'en' => 'Drinks and food',
                    'fr' => 'Boissons et repas',
                    'id' => 'Minuman dan makanan',
                    'tr' => 'İçecekler ve yiyecekler',
                    'uz' => 'Ichimliklar va taomlar',
                ],
                'sort_order' => 2,
            ],
            [
                'slug' => 'laundry',
                'name' => [
                    'ar' => 'المغسلة',
                    'en' => 'Laundry',
                    'fr' => 'Blanchisserie',
                    'id' => 'Laundry',
                    'tr' => 'Çamaşırhane',
                    'uz' => 'Kir yuvish xizmati',
                ],
                'description' => [
                    'ar' => 'خدمات غسل وكي الملابس',
                    'en' => 'Washing and ironing services',
                    'fr' => 'Services de lavage et de repassage',
                    'id' => 'Layanan cuci dan setrika',
                    'tr' => 'Yıkama ve ütü hizmetleri',
                    'uz' => 'Yuvish va dazmollash xizmatlari',
                ],
                'sort_order' => 3,
            ],
            [
                'slug' => 'wifi',
                'name' => [
                    'ar' => 'خدمة الإنترنت',
                    'en' => 'Wi-Fi',
                    'fr' => 'Wi-Fi',
                    'id' => 'Wi-Fi',
                    'tr' => 'Wi-Fi',
                    'uz' => 'Wi-Fi',
                ],
                'description' => [
                    'ar' => 'معلومات الاتصال بشبكة الفندق',
                    'en' => 'Hotel network information',
                    'fr' => 'Informations sur le réseau de l’hôtel',
                    'id' => 'Informasi jaringan hotel',
                    'tr' => 'Otel ağı bilgileri',
                    'uz' => 'Mehmonxona tarmog‘i ma’lumotlari',
                ],
                'sort_order' => 4,
            ],
            [
                'slug' => 'hotel-services',
                'name' => [
                    'ar' => 'خدمات الفندق',
                    'en' => 'Hotel Services',
                    'fr' => 'Services de l’hôtel',
                    'id' => 'Layanan Hotel',
                    'tr' => 'Otel Hizmetleri',
                    'uz' => 'Mehmonxona xizmatlari',
                ],
                'description' => [
                    'ar' => 'الخدمات والمرافق العامة للفندق',
                    'en' => 'General hotel services and facilities',
                    'fr' => 'Services et installations de l’hôtel',
                    'id' => 'Layanan dan fasilitas umum hotel',
                    'tr' => 'Genel otel hizmetleri ve olanakları',
                    'uz' => 'Mehmonxonaning umumiy xizmatlari',
                ],
                'sort_order' => 5,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['slug' => $service['slug']],
                [
                    'name' => $service['name'],
                    'description' => $service['description'],
                    'is_active' => true,
                    'sort_order' => $service['sort_order'],
                ]
            );
        }
    }
}
