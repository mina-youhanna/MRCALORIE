# مستر كالوري

تطبيق تغذية للسوق المصري: تصوير أو كتابة الوجبة، ثم حساب السعرات من قاعدة أطعمة مصرية. نموذج الذكاء الاصطناعي يتعرف على الأكل فقط، والقيم الغذائية تُحسب في الخادم بعد مطابقة قاعدة البيانات. المستخدم يراجع الجرامات قبل الحفظ.

## المجلدات

- `apps/api` — Laravel و Sanctum و MySQL في الإنتاج. التشغيل المحلي هنا يستخدم SQLite لأن MySQL غير مثبت على الجهاز، والمخطط نفسه يعمل على MySQL.
- `apps/mobile` — Expo بالعربية واتجاه من اليمين لليسار.

## تشغيل الـ API

يحتاج PHP 8.3 و Composer. على هذا الجهاز PHP مثبت عبر winget وقد لا يكون في مسار الطرفية الجديدة إلا بعد إعادة فتحها:

`C:\Users\user\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe`

```bash
cd apps/api
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

في `.env`:

- `AI_PROVIDER=openai` مع `AI_API_KEY` و`AI_TEXT_MODEL` و`AI_VISION_MODEL`. المفتاح يبقى على الخادم.
- بدون مفتاح، التحليل والمدرب يرجعان خطأ واضحًا ولا يخترعان وجبة. الاختبارات تستخدم سائقًا داخليًا فقط.
- `GOOGLE_CLIENT_ID` و `APPLE_CLIENT_ID` يفعّلان تسجيل Google و Apple. من غيرهما المساران يرجعان 503 والدخول بالبريد يعمل.
- للإنتاج اضبط `DB_CONNECTION=mysql` وبيانات القاعدة. Redis اختياري وليس مطلوبًا للتشغيل الحالي.

الحدود اليومية في `config/mrcalorie.php`. سعر Premium التجريبي 49.99 جنيه. الشراء من المتجر وإعلانات AdMob غير موصولين؛ الواجهة تترك مكان الإعلان فارغًا حتى يوجد `EXPO_PUBLIC_ADMOB_APP_ID`.

إضافة طعام للمشرف: اجعل `is_admin` للمستخدم ثم `POST /api/admin/foods`. لوحة Filament مؤجلة حتى لا نضيف واجهة إدارة ثانية قبل استقرار المسار اليومي.

## تشغيل التطبيق

```bash
cd apps/mobile
npm install
npx expo start
```

`EXPO_PUBLIC_API_URL` في `apps/mobile/.env` يشير إلى `http://127.0.0.1:8000`. محاكي أندرويد غالبًا يحتاج `http://10.0.2.2:8000`.

## السلامة

- القُصّر والحمل لا يحصلون على عجز سعرات.
- خسارة الوزن محدودة بحوالي 500 سعرة وبحد 25٪، مع أرضية تقريبية 1500 للرجال و1200 للنساء.
- المدرب يرفض التشخيص والأدوية وخطط التجويع من الخادم، ويحيل إلى مختص.
- حذف الحساب يمسح بياناته عبر قيود قاعدة البيانات.

## الاختبار

```bash
cd apps/api
php artisan test
```
