<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTranslation;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // 1. ربط صور الخدمات بنفس صور الواجهة الرئيسية
        $serviceImages = [
            'room-service'   => '/images/rooms.jpg',
            'laundry'        => '/images/laundry.jpg',
            'cafe'           => '/images/cafe.jpg',
            'hotel-services' => '/images/hotel.jpg',
        ];

        foreach ($serviceImages as $slug => $imagePath) {
            Service::where('slug', $slug)->update(['image' => $imagePath]);
        }

        // 2. المنتجات والخدمات مصنفة حسب الخدمة
        $itemsByService = [
            // الكافيه (cafe) - كما هو تماماً بدون أي تغيير
            'cafe' => [
                // المشروبات الساخنة
                [
                    'category_order' => 1,
                    'sku' => 'HOT-001',
                    'price' => 10,
                    'names' => [
                        'ar' => 'قهوة أمريكية',
                        'en' => 'Americano Coffee',
                        'fr' => 'Café Americano',
                        'id' => 'Kopi Americano',
                        'tr' => 'Americano Kahve',
                        'uz' => 'Amerikano qahvasi',
                    ],
                ],
                [
                    'category_order' => 1,
                    'sku' => 'HOT-002',
                    'price' => 6,
                    'names' => [
                        'ar' => 'شاي',
                        'en' => 'Tea',
                        'fr' => 'Thé',
                        'id' => 'Teh',
                        'tr' => 'Çay',
                        'uz' => 'Choy',
                    ],
                ],
                [
                    'category_order' => 1,
                    'sku' => 'HOT-003',
                    'price' => 14,
                    'names' => [
                        'ar' => 'كابتشينو',
                        'en' => 'Cappuccino',
                        'fr' => 'Cappuccino',
                        'id' => 'Cappuccino',
                        'tr' => 'Cappuccino',
                        'uz' => 'Kappuchino',
                    ],
                ],

                // المشروبات الباردة
                [
                    'category_order' => 2,
                    'sku' => 'COLD-001',
                    'price' => 3,
                    'names' => [
                        'ar' => 'مياه معدنية',
                        'en' => 'Mineral Water',
                        'fr' => 'Eau minérale',
                        'id' => 'Air Mineral',
                        'tr' => 'Maden Suyu',
                        'uz' => 'Mineral suv',
                    ],
                ],
                [
                    'category_order' => 2,
                    'sku' => 'COLD-002',
                    'price' => 5,
                    'names' => [
                        'ar' => 'مشروب غازي',
                        'en' => 'Soft Drink',
                        'fr' => 'Boisson gazeuse',
                        'id' => 'Minuman Soda',
                        'tr' => 'Gazlı İçecek',
                        'uz' => 'Gazlangan ichimlik',
                    ],
                ],
                [
                    'category_order' => 2,
                    'sku' => 'COLD-003',
                    'price' => 8,
                    'names' => [
                        'ar' => 'عصير برتقال',
                        'en' => 'Orange Juice',
                        'fr' => 'Jus d’orange',
                        'id' => 'Jus Jeruk',
                        'tr' => 'Portakal Suyu',
                        'uz' => 'Apelsin sharbati',
                    ],
                ],

                // الأطعمة والوجبات
                [
                    'category_order' => 3,
                    'sku' => 'FOOD-001',
                    'price' => 18,
                    'names' => [
                        'ar' => 'ساندويتش جبن',
                        'en' => 'Cheese Sandwich',
                        'fr' => 'Sandwich au fromage',
                        'id' => 'Sandwich Keju',
                        'tr' => 'Peynirli Sandviç',
                        'uz' => 'Pishloqli sendvich',
                    ],
                ],
                [
                    'category_order' => 3,
                    'sku' => 'FOOD-002',
                    'price' => 25,
                    'names' => [
                        'ar' => 'برجر دجاج',
                        'en' => 'Chicken Burger',
                        'fr' => 'Burger au poulet',
                        'id' => 'Burger Ayam',
                        'tr' => 'Tavuk Burger',
                        'uz' => 'Tovuqli burger',
                    ],
                ],
                [
                    'category_order' => 3,
                    'sku' => 'FOOD-003',
                    'price' => 28,
                    'names' => [
                        'ar' => 'ساندويتش كلوب',
                        'en' => 'Club Sandwich',
                        'fr' => 'Club Sandwich',
                        'id' => 'Club Sandwich',
                        'tr' => 'Kulüp Sandviç',
                        'uz' => 'Klub sendvich',
                    ],
                ],
            ],

            // المغسلة (laundry)
            'laundry' => [
                // الغسيل (category_order = 1)
                [
                    'category_order' => 1,
                    'sku' => 'LAUN-001',
                    'price' => 15,
                    'names' => [
                        'ar' => 'غسيل ثوب / قميص',
                        'en' => 'Thobe / Shirt Wash',
                        'fr' => 'Lavage Thobe / Chemise',
                        'id' => 'Cuci Thobe / Kemeja',
                        'tr' => 'Thobe / Gömlek Yıkama',
                        'uz' => 'Kiyim / Ko‘ylak yuvish',
                    ],
                ],
                [
                    'category_order' => 1,
                    'sku' => 'LAUN-003',
                    'price' => 20,
                    'names' => [
                        'ar' => 'غسيل عباية',
                        'en' => 'Abaya Wash',
                        'fr' => 'Lavage Abaya',
                        'id' => 'Cuci Abaya',
                        'tr' => 'Abaya Yıkama',
                        'uz' => 'Abaya yuvish',
                    ],
                ],
                [
                    'category_order' => 1,
                    'sku' => 'LAUN-004',
                    'price' => 8,
                    'names' => [
                        'ar' => 'غسيل ملابس داخلية',
                        'en' => 'Underwear Wash',
                        'fr' => 'Lavage sous-vêtements',
                        'id' => 'Cuci Pakaian Dalam',
                        'tr' => 'İç Çamaşırı Yıkama',
                        'uz' => 'Ichki kiyim yuvish',
                    ],
                ],

                // الكي (category_order = 2)
                [
                    'category_order' => 2,
                    'sku' => 'LAUN-002',
                    'price' => 10,
                    'names' => [
                        'ar' => 'كي بدلة كاملة',
                        'en' => 'Full Suit Ironing',
                        'fr' => 'Repassage costume complet',
                        'id' => 'Setrika Setelan Lengkap',
                        'tr' => 'Takım Elbise Ütüleme',
                        'uz' => 'Kostyum dazmollash',
                    ],
                ],
                [
                    'category_order' => 2,
                    'sku' => 'LAUN-005',
                    'price' => 12,
                    'names' => [
                        'ar' => 'كي عباية',
                        'en' => 'Abaya Ironing',
                        'fr' => 'Repassage Abaya',
                        'id' => 'Setrika Abaya',
                        'tr' => 'Abaya Ütüleme',
                        'uz' => 'Abaya dazmollash',
                    ],
                ],
                [
                    'category_order' => 2,
                    'sku' => 'LAUN-006',
                    'price' => 7,
                    'names' => [
                        'ar' => 'كي ثوب',
                        'en' => 'Thobe Ironing',
                        'fr' => 'Repassage Thobe',
                        'id' => 'Setrika Thobe',
                        'tr' => 'Thobe Ütüleme',
                        'uz' => 'Kiyim dazmollash',
                    ],
                ],
            ],

            // خدمات الغرف (room-service)
            'room-service' => [
                [
                    'category_order' => 1,
                    'sku' => 'ROOM-001',
                    'price' => 0,
                    'names' => [
                        'ar' => 'مناشف إضافية',
                        'en' => 'Extra Towels',
                        'fr' => 'Serviettes supplémentaires',
                        'id' => 'Handuk Tambahan',
                        'tr' => 'Ekstra Havlu',
                        'uz' => 'Qo‘shimcha sochiqlar',
                    ],
                ],
                [
                    'category_order' => 1,
                    'sku' => 'ROOM-002',
                    'price' => 0,
                    'names' => [
                        'ar' => 'وسائد وأغطية إضافية',
                        'en' => 'Extra Pillows & Blankets',
                        'fr' => 'Oreillers et couvertures',
                        'id' => 'Bantal & Selimut Tambahan',
                        'tr' => 'Ekstra Yastık ve Battaniye',
                        'uz' => 'Qo‘shimcha yostiq va adyol',
                    ],
                ],
               
                [
                    'category_order' => 1,
                    'sku' => 'ROOM-004',
                    'price' => 0,
                    'names' => [
                        'ar' => 'مستلزمات عناية شخصية',
                        'en' => 'Toiletries Kit',
                        'fr' => 'Trousse de toilette',
                        'id' => 'Perlengkapan Mandi',
                        'tr' => 'Kişisel Bakım Seti',
                        'uz' => 'Shaxsiy gigiyena to‘plami',
                    ],
                ],
                [
                    'category_order' => 2,
                    'sku' => 'ROOM-003',
                    'price' => 0,
                    'names' => [
                        'ar' => 'تنظيف الغرفة بالكامل',
                        'en' => 'Full Room Cleaning',
                        'fr' => 'Nettoyage complet',
                        'id' => 'Pembersihan Kamar Penuh',
                        'tr' => 'Tam Oda Temizliği',
                        'uz' => 'Xonani to‘liq tozalash',
                    ],
                ],
                [
                    'category_order' => 2,
                    'sku' => 'ROOM-005',
                    'price' => 0,
                    'names' => [
                        'ar' => 'تغيير مفارش السرير',
                        'en' => 'Change Bed Linens',
                        'fr' => 'Changement des draps',
                        'id' => 'Ganti Seprai Tempat Tidur',
                        'tr' => 'Yatak Çarşaflarını Değiştir',
                        'uz' => 'Choyshablarni almashtirish',
                    ],
                ],
            ],

            // خدمات الفندق (hotel-services)
            'hotel-services' => [
                [
                    'category_order' => 1,
                    'sku' => 'HOTEL-000',
                    'price' => 0,
                    'names' => [
                        'ar' => 'تواصل مع الاستقبال (طلب مساعدة / استفسار)',
                        'en' => 'Contact Reception (Assistance / Inquiry)',
                        'fr' => 'Contacter la réception (Assistance / Demande)',
                        'id' => 'Hubungi Resepsionis (Bantuan / Pertanyaan)',
                        'tr' => 'Resepsiyonla İletişim (Yardım / Bilgi)',
                        'uz' => 'Qabulxona bilan bog‘lanish (Yordam / So‘rov)',
                    ],
                ],
                [
                    'category_order' => 1,
                    'sku' => 'HOTEL-001',
                    'price' => 0,
                    'names' => [
                        'ar' => 'المساعدة في حمل الأمتعة',
                        'en' => 'Luggage Assistance',
                        'fr' => 'Assistance bagages',
                        'id' => 'Bantuan Bagasi',
                        'tr' => 'Bagaj Yardımı',
                        'uz' => 'Yuk tashish yordami',
                    ],
                ],
                
                [
                    'category_order' => 2,
                    'sku' => 'HOTEL-002',
                    'price' => 0,
                    'names' => [
                        'ar' => 'طلب فني صيانة للغرفة',
                        'en' => 'Room Maintenance Request',
                        'fr' => 'Demande de maintenance',
                        'id' => 'Permintaan Perawatan Kamar',
                        'tr' => 'Oda Bakım Talebi',
                        'uz' => 'Xona ta’mirlash so‘rovi',
                    ],
                ],
            ],
        ];

        foreach ($itemsByService as $serviceSlug => $products) {
            $service = Service::where('slug', $serviceSlug)->first();
            if (! $service) {
                continue;
            }

            foreach ($products as $item) {
                $category = Category::where('service_id', $service->id)
                    ->where('sort_order', $item['category_order'])
                    ->first();

                if (! $category) {
                    continue;
                }

                $product = Product::updateOrCreate(
                    ['sku' => $item['sku']],
                    [
                        'category_id' => $category->id,
                        'price' => $item['price'],
                        'currency' => 'SAR',
                        'is_available' => true,
                        'sort_order' => 0,
                    ]
                );

                foreach ($item['names'] as $locale => $name) {
                    ProductTranslation::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'locale' => $locale,
                        ],
                        [
                            'name' => $name,
                        ]
                    );
                }
            }
        }
    }
}
