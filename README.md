# منظومة خدمات النزلاء الذكية — فندق غرناطة (Granada Hotel Smart Guest System)

منصة ويب متكاملة لإدارة طلبات نزلاء الفندق عبر رموز الاستجابة السريعة (QR Codes)، تتيح للنزيل الوصول الفوري لخدمات الفندق وطلبها بـ **6 لغات عالمية** (العربية، الإنجليزية، الفرنسية، الإندونيسية، التركية، والأوزبكية) دون الحاجة لتثبيت تطبيقات، مع لوحة تحكم إدارية متكاملة لإدارة الطلبات والغرف والخدمات والموظفين والتقارير.

---

## 1. بنية المشروع (Project Architecture)

يعتمد النظام على معمارية **فصل الواجهة الأمامية عن الخلفية (Decoupled Client-Server Architecture)** لضمان الأمان والأداء العالي وقابلية التوسع:

```text
granada-hotel-system/
├── backend/                     # Laravel  13.43.0  RESTful API & Business Logic
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/ # متحكمات النزلاء والإدارة (Guest & Admin Controllers)
│   │   │   └── Middleware/      # حماية صلاحيات الإدارة (EnsureUserIsAdmin)
│   │   └── Models/              # نماذج قواعد البيانات والعلاقات (Eloquent Models)
│   ├── database/
│   │   ├── migrations/          # هيكلة الجداول وبناء قاعدة البيانات
│   │   └── seeders/             # البيانات الأولية (المستخدمين، الغرف، الخدمات، المنتجات)
│   └── routes/
│       └── api.php              # مسارات واجهة البرمجة (API Routes)
│
└── frontend/                    # Next.js (App Router) + TypeScript
    ├── public/images/           # الصور والهوية البصرية للفندق
    └── src/
        ├── app/
        │   ├── page.tsx                 # الواجهة الرئيسية للفندق
        │   ├── guest/[token]/page.tsx   # بوابة طلبات النزيل المربوطة برمز QR الغرفة
        │   ├── my-orders/page.tsx       # صفحة متابعة حالة طلبات النزيل
        │   ├── wifi/page.tsx            # صفحة معلومات وباركود الإنترنت (Wi-Fi)
        │   ├── reviews/page.tsx         # صفحة التقييم المرتبطة بخرائط جوجل
        │   └── admin/page.tsx           # لوحة تحكم الإدارة والتشغيل والتقارير
        ├── components/                  # المكونات المشتركة (Header, Footer, LanguageProvider)
        └── locales/translations.ts      # قاموس الترجمة متعدد اللغات (RTL / LTR)
```

### التقنيات المستخدمة (Tech Stack)
* **الواجهة الأمامية (Frontend):** Next.js (React), TypeScript, CSS3, QRCode Generator `qrcode` لتوليد رموز الاستجابة السريعة.
* **الواجهة الخلفية (Backend):** PHP 8.2+, Laravel 13.43.0, Laravel Sanctum (API Token Authentication).
* **قاعدة البيانات (Database):** MySQL 8.0.

---

## 2. تصميم قاعدة البيانات (Database Schema)

تتكون قاعدة البيانات (`hotel_db`) من **10 جداول رئيسية** مصممة وفق قواعد التطبيع (Normalization) ومعايير أمن المعلومات:

| # | اسم الجدول | الوظيفة والوصف | أبرز الحقول والعلاقات |
|---|---|---|---|
| 1 | `users` | حسابات الإدارة والموظفين وصلاحياتهم | `id`, `name`, `email`, `password`, `role` (`admin`/`employee`), `is_active` |
| 2 | `rooms` | غرف الفندق وحالتها | `id`, `room_number` (Unique), `floor`, `is_active` |
| 3 | `room_qr_codes` | رموز QR الخاصة بكل غرفة (مشفرة) | `id`, `room_id` (FK), `token_hash` (SHA-256), `is_active`, `expires_at` |
| 4 | `services` | الخدمات الرئيسية للفندق (4 أقسام) | `id`, `slug`, `name` (JSON متعدد اللغات), `description` (JSON), `image`, `is_active` |
| 5 | `categories` | التصنيفات الفرعية داخل كل خدمة | `id`, `service_id` (FK), `name` (JSON), `sort_order`, `is_active` |
| 6 | `products` | الأصناف والخدمات القابلة للطلب | `id`, `category_id` (FK), `sku`, `price`, `currency`, `is_available` |
| 7 | `product_translations` | ترجمة أسماء الأصناف باللغات الست | `id`, `product_id` (FK), `locale` (`ar,en,fr,id,tr,uz`), `name`, `description` |
| 8 | `orders` | طلبات النزلاء وحالاتها | `id`, `order_number`, `room_id` (FK), `tracking_token_hash`, `status`, `total_amount`, `notes` |
| 9 | `order_items` | تفاصيل الأصناف داخل كل طلب | `id`, `order_id` (FK), `product_id` (FK), `product_name` (Snapshot), `unit_price`, `quantity` |
| 10 | `order_status_histories` | سجل التدقيق التاريخي لتغيير حالات الطلبات | `id`, `order_id` (FK), `old_status`, `new_status`, `changed_by` (FK -> `users`) |

### الآليات الأمنية المطبقة في قاعدة البيانات
1. **تشفير رموز الـ QR والتتبع:** لا يتم تخزين الرمز الخام (`Raw Token`) في قاعدة البيانات، بل تُخزّن بصمته المشفرة بخوارزمية **SHA-256** (`token_hash` و `tracking_token_hash`) لحمايتها من التسريب.
2. **إبطال الرموز القديمة تلقائياً:** عند توليد رمز QR جديد لغرفة عند تسجيل دخول نزيل جديد، يتم إيقاف الرمز السابق (`is_active = false`) تلقائياً.
3. **حساب الأسعار في الخادم (Server-Side Pricing):** يتم جلب أسعار المنتجات وحساب إجمالي الطلب داخل الخادم لمنع أي تلاعب بالأسعار من جهة المتصفح.
4. **حفظ لقطة البيانات (Data Snapshot):** يتم حفظ اسم الصنف وسعره لحظة الطلب داخل `order_items` لضمان عدم تأثر الفواتير التاريخية بأي تعديل مستقبلي للأسعار.

---

## 3. توثيق واجهات البرمجة (API Endpoints)

### أ. مسارات النزلاء (Guest Endpoints) — `/api/guest`

| الطريقة | المسار | الوصف | الحماية / التحقق |
|---|---|---|---|
| `GET` | `/api/guest/rooms/{token}` | التحقق من صلاحية رمز QR الغرفة وجلب بياناتها | التحقق من `token_hash` وتفعيل الغرفة |
| `GET` | `/api/guest/services` | جلب قائمة الخدمات النشطة في الفندق | عام (يعيد الخدمات ذات `is_active = true`) |
| `GET` | `/api/guest/services/{slug}` | جلب تفاصيل خدمة محددة مع فئاتها وأصنافها المترجمة | عام |
| `POST` | `/api/guest/orders` | إنشاء طلب جديد للغرفة وإرجاع رقم الطلب ورمز التتبع | يتطلب `room_token` صالح + قائمة `items` |
| `GET` | `/api/guest/orders/{order_number}` | تتبع حالة طلب محدد وتفاصيله | يتطلب ترويسة `X-Guest-Token` المطابقة للطلب |

### ب. مسارات الإدارة (Admin Endpoints) — `/api/admin`
*(جميع المسارات التالية محمية بـ `auth:sanctum` + التحقق من تفعيل الحساب وصلاحية الإدارة)*

| الطريقة | المسار | الوصف |
|---|---|---|
| `POST` | `/api/admin/login` | تسجيل دخول الموظف أو المدير وإصدار رمز `Bearer Token` |
| `GET` | `/api/admin/me` | جلب بيانات المستخدم المسجل حالياً وصلاحياته |
| `POST` | `/api/admin/logout` | تسجيل الخروج وإبطال رمز الجلسة الحالي |
| `GET` | `/api/admin/orders` | استعراض جميع طلبات النزلاء مع الأصناف والملاحظات ورقم الغرفة |
| `PATCH` | `/api/admin/orders/{id}/status` | تحديث حالة الطلب (`new`, `processing`, `completed`, `cancelled`) وتسجيلها في سجل التدقيق |
| `GET` | `/api/admin/rooms` | عرض جميع غرف الفندق |
| `POST` | `/api/admin/rooms` | إضافة غرفة جديدة |
| `POST` | `/api/admin/rooms/{id}/qr` | توليد رمز QR فريد للغرفة وإبطال الرمز السابق |
| `GET` | `/api/admin/services` | جلب جميع الخدمات مع الفئات والمنتجات والترجمات |
| `PUT` | `/api/admin/services/{id}` | تفعيل أو إيقاف خدمة رئيسية (`is_active`) |
| `POST` | `/api/admin/products` | إضافة صنف أو خدمة جديدة مع ترجماتها |
| `PUT` | `/api/admin/products/{id}` | تعديل سعر صنف أو حالة توفره |
| `GET` | `/api/admin/users` | عرض قائمة حسابات الموظفين والمديرين |
| `POST` | `/api/admin/users` | إنشاء حساب موظف أو مدير جديد وتحديد صلاحيته |
| `PUT` | `/api/admin/users/{id}` | تفعيل أو إيقاف حساب موظف أو تغيير صلاحيته |

---

## 4. خطوات الإعداد والتشغيل المحلي (Local Setup & Installation)

### المتطلبات الأساسية
* PHP >= 8.2 و Composer
* MySQL >= 8.0 (أو حزمة XAMPP للتشغيل المحلي )
* Node.js >= 18.0 و npm

### أولاً: تشغيل الواجهة الخلفية (Laravel Backend)
```bash
# 1. الدخول إلى مجلد الباك إند
cd backend

# 2. تثبيت حزم PHP
composer install

# 3. نسخ ملف البيئة وتوليد مفتاح التشفير
cp .env.example .env
php artisan key:generate

# 4. ضبط إعدادات قاعدة البيانات في ملف .env:
# DB_DATABASE=hotel_db
# DB_USERNAME=root
# DB_PASSWORD=
# FRONTEND_URL=http://localhost:3000

# 5. إنشاء الجداول وتعبئة البيانات الأولية (المستخدمين، الغرف، الخدمات، المنتجات)
php artisan migrate --seed

# 6. تشغيل خادم API المحلي
php artisan serve
```
يعمل الباك إند الآن على الرابط: `http://127.0.0.1:8000`

### ثانياً: تشغيل الواجهة الأمامية (Next.js Frontend)
```bash
# 1. الدخول إلى مجلد الواجهة الأمامية
cd frontend

# 2. تثبيت الحزم
npm install

# 3. إنشاء ملف .env.local وإضافة رابط الباك إند:
# NEXT_PUBLIC_API_URL=http://127.0.0

# 4. تشغيل خادم التطوير
npm run dev
```
يعمل الموقع الآن على الرابط: `http://localhost:3000`

### بيانات الدخول الافتراضية للوحة التحكم (`/admin`)
* **البريد الإلكتروني:** `admin@granada.com`
* **كلمة المرور:** `Granada@2026`

---

## 5. خطوات النشر والصيانة (Deployment & Maintenance)

### أ. النشر للإنتاج (Production Deployment)
1. **استضافة الباك إند وقاعدة البيانات (Laravel + MySQL):**
   * رفع مجلد `backend` إلى منصة استضافة سحابية تدعم PHP و MySQL (مثل **Railway** أو **DigitalOcean** أو **Render**).
   * ضبط متغيرات البيئة في الخادم السحابي (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, وبيانات اتصال MySQL السحابية).
   * تنفيذ أمر ترحيل وبناء الجداول: `php artisan migrate --seed --force`.
2. **استضافة الواجهة الأمامية (Next.js):**
   * رفع مجلد `frontend` إلى منصة **Vercel**.
   * إضافة متغير البيئة `NEXT_PUBLIC_API_URL` بقيمة رابط الباك إند المنشور متبوعاً بـ `/api`.
   * تحديث متغير `FRONTEND_URL` في الباك إند برابط موقع Vercel الرسمي لضمان توليد رموز QR بالرابط الصحيح.

### ب. الصيانة الدورية وإدارة التشغيل (Maintenance)
* **النسخ الاحتياطي لقاعدة البيانات (Database Backup):** يُوصى بأخذ نسخة احتياطية يومية لقاعدة `hotel_db` عبر `mysqldump` أو لوحة تحكم الاستضافة، وتصدير تقارير الطلبات دورياً بصيغة CSV/Excel من قسم **«التقارير والإحصائيات»**.
* **تحديث رموز QR عند تغيير النزلاء:** عند تسجيل خروج نزيل (Check-out) من أي غرفة، يقوم موظف الاستقبال بالضغط على زر **«إنشاء رمز QR»** لتلك الغرفة؛ فيتم إبطال الرمز القديم فوراً ومنع أي طلبات لاحقة من النزيل السابق.
* **إدارة الخدمات والموظفين:** يمكن للمدير إيقاف أي خدمة مؤقتاً (مثل الكافيه أو المغسلة) أو تعديل الأسعار أو إيقاف حساب موظف فوريّاً دون الحاجة لتعديل الكود البرمجي.
