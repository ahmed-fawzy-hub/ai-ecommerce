# رفع الموقع أونلاين (Deployment)

الدليل ده خطوة بخطوة لرفع المتجر على سيرفر حقيقي (VPS أو استضافة فيها SSH).

## 1. متطلبات السيرفر
- PHP **8.3 أو أحدث** ومعاه الإضافات: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `gd` أو `imagick`, `intl`, `zip`, `bcmath`.
- MySQL 8 (أو MariaDB 10.6+).
- Composer 2.
- شهادة HTTPS (مجانية من Let's Encrypt، أو من لوحة الاستضافة).
- الدومين لازم يشاور على فولدر **`public`** بس، مش على فولدر المشروع كله.

## 2. ارفع الملفات
ارفع المشروع **من غير**:
- `vendor/` و `node_modules/` (هتتعمل على السيرفر)
- `.env` (هتعمل واحد جديد)
- `storage/logs/*.log` و `storage/framework/cache|sessions|views/*`

## 3. الأوامر على السيرفر (بالترتيب)
```bash
composer install --no-dev --optimize-autoloader

cp .env.production.example .env
# افتح .env واملأ كل قيمة مكتوب جنبها CHANGE

php artisan key:generate
php artisan migrate --force
php artisan storage:link
```

### البيانات
- **موقع جديد فاضي:** متعملش seed. ادخل الموقع، سجّل حسابك من صفحة Register، وبعدين:
  ```bash
  php artisan app:make-admin your@email.com
  ```
- **عايز المنتجات التجريبية:** `php artisan db:seed --force`
  في وضع production مش بيعمل حسابات تجريبية (admin@example.com / password)، عشان محدش يدخل بيها.
- **عايز تنقل الداتا اللي عندك محليًا:** اعمل export لقاعدة `ai_ecommerce` من phpMyAdmin واعملها import على السيرفر، وانقل فولدر `storage/app/public` (فيه صور المنتجات). وبعد كده **غيّر باسورد** أي حساب تجريبي أو امسحه.

### تسريع الموقع
```bash
php artisan optimize
php artisan filament:optimize
```
> بعد أي تعديل في `.env` أو في الكود لازم تعيد `php artisan optimize`، لأن الإعدادات بتتحفظ في كاش.

## 4. صلاحيات الفولدرات
```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache   # اسم يوزر السيرفر حسب الاستضافة
```

## 5. الـ Cron (مهم)
إيميل الترحيب بيتبعت عن طريق queue. ضيف السطر ده في Cron Jobs (من لوحة الاستضافة أو `crontab -e`):
```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```
ده كل دقيقة بيبعت الإيميلات المتأخرة، وكل يوم بيمسح لينكات "نسيت الباسورد" القديمة.

## 6. الخدمات الخارجية
| الخدمة | اللي محتاج تعمله |
|---|---|
| **PayPal** | من developer.paypal.com → Apps & Credentials → **Live** → اعمل App وحط الـ Client ID والـ Secret في `.env` مع `PAYPAL_MODE=live`. جرّب طلب صغير حقيقي واعمله refund. |
| **الإيميل** | Mailtrap Sandbox مش بيبعت لحد حقيقي. استخدم Mailtrap Email Sending أو Brevo أو SES، وخلي `MAIL_FROM_ADDRESS` على الدومين بتاعك. |
| **OpenAI** | الحساب لازم يكون فيه رصيد، وإلا الشات بوت يشتغل بالوضع البديل (يعرض منتجات من غير ذكاء)، وتوليد الوصف في الأدمن يفشل. |
| **بيانات المتجر** | `STORE_NAME`, `STORE_ADDRESS`, `STORE_EMAIL`, `STORE_PHONE` بتظهر في الفاتورة والإيميلات. |

## 7. اختبار بعد الرفع
- [ ] الصفحة الرئيسية والصور ظاهرة (لو الصور مش ظاهرة: `php artisan storage:link`).
- [ ] تسجيل حساب جديد ووصول إيميل الترحيب.
- [ ] نسيت الباسورد: الإيميل وصل واللينك بيفتح بـ https.
- [ ] طلب بالدفع عند الاستلام + طلب PayPal.
- [ ] لوحة الأدمن `/admin` بتفتح لحساب الأدمن بس.
- [ ] افتح صفحة مش موجودة: لازم تظهر صفحة 404 بتاعة المتجر، مش صفحة أخطاء لارافيل.

## 8. التحديثات بعد كده
```bash
php artisan down
# ارفع الملفات الجديدة
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan filament:optimize
php artisan up
```
وأنت شغال محليًا تاني، لو الإعدادات مش بتتغير: `php artisan optimize:clear`.
