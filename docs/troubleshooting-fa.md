# عیب‌یابی و دیباگ — دادبان (dadban)

> همهٔ سرویس‌های اصلی با یک دستور بالا می‌آیند و نام سرویس نباید نوشته شود تا هیچ‌کدام جا نماند: `docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build` (app، queue، reverb، scheduler، vite، tinyasr، db و redis). سلامت tinyasr: `Invoke-RestMethod http://127.0.0.1:9093/health`.

این سند برای وقتی است که برنامه بالا نمی‌آید، پنل یا ویجت خطا می‌دهد، یا یک بخش (چت زنده، صف، ایندکس، نوتیف) کار نمی‌کند. هر مورد با همین قالب نوشته شده: **نشانه، علت، چک سریع، دستور ویندوز، دستور لینوکس/سرور، اصلاح**. اول چک سریع را بزن، بعد اصلاح را؛ حدس نزن و ولوم یا دیتابیس را برای «درست شدن» پاک نکن.

سندهای مرتبط: [دیپلوی روی سرور](deployment-fa.md) و [README](../README.md).

## قراردادهای این سند

- مسیر پروژه روی ویندوز مهدی: `E:\projects\rag-ai` — روی سرور لینوکس: `/opt/dadban`
- اپ: `http://localhost:8077` — پنل: `http://localhost:8077/admin` — Reverb: پورت `8087` — Vite در dev: پورت `5173`
- دستور dev (ویندوز و لینوکس یکی است، فقط مسیر cd فرق دارد):

```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml ps
```

- دستور تولید فقط روی سرور با دامنه است (بخش ۶). روی ویندوز هرگز `docker-compose.prod.yml` را نزن.
- کلیدها فقط در `.env` ریشه و `rag/.env` روی همان سیستم‌اند؛ در این سند هیچ کلید واقعی نیست و نباید کلید را در چت یا گیت بگذاری.
- **خط قرمز دیتا:** هرگز `docker compose down -v` و `docker volume prune` نزن؛ دیتابیس و آپلودها داخل ولوم‌اند و با این دستورها برای همیشه پاک می‌شوند (بخش ۱۵).

## چک سلامت کلی (اولین قدم برای هر خطا)

نشانه: نمی‌دانی مشکل از کجاست. علت: نامشخص. چک سریع: وضعیت سرویس‌ها و لاگ آخرین خطاها.

ویندوز:
```powershell
cd E:\projects\rag-ai
docker compose -f docker-compose.yml -f docker-compose.dev.yml ps
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs app --tail 50
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan about
```

لینوکس/سرور:
```bash
cd /opt/dadban
docker compose -f docker-compose.yml -f docker-compose.prod.yml ps
docker compose -f docker-compose.yml -f docker-compose.prod.yml logs app --tail 50
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan about
```

اصلاح: هر سرویسی که `healthy` نیست یا مدام restart می‌شود، لاگ همان سرویس را ببین: `logs <service> --tail 100`. لاگ لاراول داخل کانتینر: `exec app tail -n 100 storage/logs/laravel.log`.

---

## ۱) Vite manifest not found

- **نشانه:** کلیک روی ویجت یا باز کردن صفحه خطای `Vite manifest not found at .../public/build/manifest.json` می‌دهد (500).
- **علت:** در حالت dev سورس ویندوز روی کانتینر بایند می‌شود و پوشهٔ `public/build` داخل ایمیج پشت پوشهٔ ویندوز پنهان می‌ماند؛ اگر روی ویندوز بیلدی نباشد manifest پیدا نمی‌شود.
- **چک سریع:** وجود فایل `rag/public/build/manifest.json` روی ویندوز و بالا بودن سرویس `vite` در `ps`.
- **ویندوز:**
```powershell
cd E:\projects\rag-ai
git pull
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
.\build-front.ps1
```
- **لینوکس/سرور:** در تولید بیلد فرانت داخل ایمیج ساخته می‌شود؛ کافی است ایمیج را دوباره بسازی:
```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```
- **اصلاح:** یک بار بیلد ایمیج لازم است تا نسخهٔ پشتیبان بیلد داخل ایمیج بیاید و entrypoint در نبود manifest آن را برگرداند. بعد از آن در dev تغییر استایل با HMR سرویس `vite` لحظه‌ای اعمال می‌شود و بیلد آماده هنگام بالا آمدن سرویس `vite` خودکار تازه می‌شود و دستور دستی لازم نیست؛ `.\build-front.ps1` فقط گزینهٔ اختیاری برای بیلد دستی است و بیلد مجدد ایمیج برای تغییر استایل لازم نیست. صفحه را با Ctrl+F5 تازه کن.

## ۲) npm: executable file not found

- **نشانه:** `docker compose ... exec app npm run build` خطای `npm: executable file not found in $PATH` می‌دهد.
- **علت:** npm عمداً داخل ایمیج اپ نیست؛ فقط در مرحلهٔ بیلد فرانت و سرویس `vite` هست.
- **چک سریع:** این خطا طبیعی است و نشانهٔ خرابی نیست.
- **ویندوز:** بیلد فرانت با اسکریپت آماده:
```powershell
cd E:\projects\rag-ai
.\build-front.ps1
```
- **لینوکس:**
```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml run --rm --no-deps vite sh docker/vite-build.sh
```
- **اصلاح:** هرگز برای npm ایمیج اپ را دست‌کاری نکن؛ سرویس `vite` برای همین است. نصب npm روی ویندوز هم لازم نیست.

## ۳) Class "BezhanSalleh\FilamentShield\FilamentShieldPlugin" not found

- **نشانه:** بعد از `git pull` دستور migrate یا پنل با خطای نبودن کلاس Shield (یا هر پکیج تازه) می‌ایستد.
- **علت:** کد جدید آمده ولی `vendor` داخل کانتینر/ولوم قدیمی است و پکیج تازه نصب نشده. pull به‌تنهایی وابستگی نصب نمی‌کند.
- **چک سریع:** در `rag/composer.json` پکیج هست ولی در `rag/vendor` نیست.
- **ویندوز:**
```powershell
cd E:\projects\rag-ai
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app composer install
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan migrate --force
```
- **لینوکس/سرور:**
```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan migrate --force
```
- **اصلاح:** هر وقت `composer.json`/`composer.lock` عوض شد، اول بیلد ایمیج یا `composer install` داخل کانتینر، بعد migrate. دادبان پلاگین Shield و نوتیف مرورگر ندارد؛ اگر خطای کلاس پکیج تازه دیدی همان قاعدهٔ vendor قدیمی است.

## ۴) Nothing to migrate

- **نشانه:** `php artisan migrate --force` می‌گوید `INFO Nothing to migrate.`
- **علت:** خطا نیست؛ همهٔ مایگریشن‌ها قبلاً روی همین دیتابیس اعمال شده‌اند.
- **چک سریع:** `exec app php artisan migrate:status` — همه باید `Ran` باشند.
- **ویندوز و لینوکس:** همان دستور بالا با compose مربوط به هر محیط.
- **اصلاح:** کاری لازم نیست. اگر انتظار جدول تازه داشتی ولی Nothing آمد، یعنی یا pull نگرفته‌ای (`git pull` و دیدن آخرین کامیت با `git log --oneline -1`) یا دیتابیس دیگری وصل است (پورت/ولوم اشتباه، بخش ۹ و ۱۵). سیدرها جدا از migrate‌اند و باید خودشان اجرا شوند: سیدر نمونهٔ چرخ خیاطی در دادبان `SewingMachineDemoSeeder` است و فقط وقتی لازم است که دیتابیس تازه باشد.

## ۵) خطای 42883 و notifications.data

- **نشانه:** پنل 500 می‌دهد: `SQLSTATE[42883]: operator does not exist: text ->> unknown` در کوئری `notifications` با `data->>'format' = filament`.
- **علت:** ستون `notifications.data` از نوع `text` ساخته شده بود و فیلامنت روی PostgreSQL با عملگر JSON (`->>`) رویش کوئری می‌زند.
- **چک سریع:** نوع ستون در دیتابیس:
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec db psql -U postgres -d dadban -c "\d notifications"
```
- **ویندوز:**
```powershell
cd E:\projects\rag-ai
git pull
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan migrate --force
```
- **لینوکس/سرور:** همین با `docker-compose.prod.yml`.
- **اصلاح:** مایگریشن اصلاحی ستون را درجا به `jsonb` تبدیل می‌کند؛ ردیف‌های JSON معتبر حفظ و ردیف خراب/خالی `{}` می‌شود. نصب تازه هم از اول `jsonb` ساخته می‌شود. بعد از migrate پنل را با Ctrl+F5 باز کن. اگر باز خطا بود، خروجی `migrate:status` و لاگ app را نگه دار و دیتابیس را دستی دست‌کاری نکن.

## ۶) APP_DOMAIN missing در prod

- **نشانه:** `docker compose -f docker-compose.yml -f docker-compose.prod.yml up` خطای `required variable APP_DOMAIN is missing a value` می‌دهد.
- **علت:** فایل تولید برای سرور با دامنهٔ واقعی است و `APP_DOMAIN` را از `.env` ریشه می‌خواهد تا HTTPS خودکار بگیرد. روی ویندوز این متغیر نیست، چون نباید باشد.
- **چک سریع:** روی ویندوز هستی یا سرور؟ روی ویندوز همیشه dev.
- **ویندوز (اصلاح):**
```powershell
cd E:\projects\rag-ai
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
```
- **لینوکس/سرور:** در `.env` ریشهٔ سرور `APP_DOMAIN=دامنهٔ-واقعی` را بگذار (بدون `https://`)، DNS دامنه به IP سرور اشاره کند و پورت 80/443 باز باشد، بعد:
```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```
- **اصلاح:** برای تست محلی دامنهٔ جعلی نگذار؛ Caddy برای دامنهٔ جعلی گواهی نمی‌گیرد و صفحه بالا نمی‌آید. جزئیات در [سند دیپلوی](deployment-fa.md).

## ۷) ویجت روی «در حال اتصال مجدد…» می‌ماند

- **نشانه:** ویجت باز می‌شود و پیام خوش‌آمد می‌آید ولی هدر روی «در حال اتصال مجدد…» می‌ماند و پیام زنده نمی‌رسد.
- **علت:** یکی از این سه: سرویس `reverb` بالا نیامده، کلید/رمز Reverb در `rag/.env` خالی است و اتصال‌ها رد می‌شوند، یا `REVERB_PUBLIC_HOST/PORT/SCHEME` با پورت واقعی نمی‌خواند.
- **علت چهارم (هات‌فایل کهنه):** در کنسول مرورگر خطای CORS یا `NS_ERROR_CONNECTION_REFUSED` برای `localhost:5173` و `socket.js` می‌بینی و هدر روی «اتصال…» می‌ماند. یعنی فایل `rag/public/hot` از اجرای قبلی مانده ولی سرویس `vite` بالا نیست، پس صفحه اسکریپت سوکت را از سرور dev مرده می‌خواهد و لود نمی‌شود. اصلاح خودکار است: سرور dev هر ۱۰ ثانیه هات‌فایل را تازه می‌کند (heartbeat) و برنامه هات‌فایل قدیمی‌تر از ۴۵ ثانیه را حذف می‌کند تا بیلد آمادهٔ `public/build` سرو شود؛ فقط pull بگیر، سرویس‌ها را دوباره بالا بیاور و Ctrl+F5 بزن. حذف دستی هم امن است: `Remove-Item rag\public\hot -ErrorAction SilentlyContinue`.
- **چک سریع:** در `ps` سرویس reverb باید healthy باشد و پورت جواب بدهد.
- **ویندوز:**
```powershell
cd E:\projects\rag-ai
git pull
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.dev.yml ps
Test-NetConnection 127.0.0.1 -Port 8087
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs reverb --tail 30
```
- **لینوکس:**
```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml ps
curl -v http://127.0.0.1:8087/
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs reverb --tail 30
```
- **اصلاح:** `queue` و `vite` به `reverb` وابسته‌اند و با نام بردن هرکدام Reverb خودکار بالا می‌آید. در dev اگر کلید Reverb خالی باشد app یک بار خودش در `rag/.env` می‌سازد (مقدار موجود دست نمی‌خورد). در تولید کلیدها همان‌هایی‌اند که در سند دیپلوی روی سرور ساخته‌ای و اتصال از همان دامنه با wss روی 443 است. ویجت وقتی سوکت قطع باشد هر ۵ ثانیه پولینگ می‌کند تا پیام‌ها برسند و بعد از ۸ ثانیه «اتصال زنده در دسترس نیست» نشان می‌دهد؛ گیر کردن دائمی روی «اتصال مجدد» یعنی نسخهٔ قدیمی داری، pull بگیر و Ctrl+F5 بزن.

## ۸) عنوان تب پنل اسم اشتباه است (مثلاً Dadban)

- **نشانه:** برند داخل پنل درست است ولی عنوان تب مرورگر اسم دیگری نشان می‌دهد.
- **علت:** عنوان تب از `APP_NAME` می‌آید و در `.env` محلی مقدار قدیمی مانده بود.
- **چک سریع:** مقدار `APP_NAME` در `rag/.env` و compose.
- **ویندوز و لینوکس:** بعد از pull کانتینرها را recreate کن تا مقدار ثابت compose اعمال شود:
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
```
- **اصلاح:** `APP_NAME` در compose ثابت «دادبان» است و پیش‌فرض `config/app.php` هم همین است. نام‌های فنی داخلی (دیتابیس، ولوم، ایمیج) عمداً عوض نشده‌اند تا داده و امبدینگ نشکند؛ آن‌ها در رابط کاربری دیده نمی‌شوند.

## ۹) تداخل پورت (Bind failed / port is already allocated)

- **نشانه:** بالا آمدن با `Bind for 127.0.0.1:6379 failed` یا مشابه برای 5432/8077/8087 می‌ایستد.
- **علت:** استک دیگری (مثلاً پروژهٔ دیگر همین سیستم) همان پورت هاست را گرفته است.
- **چک سریع:** چه چیزی پورت را گرفته:
```powershell
Get-NetTCPConnection -LocalPort 6379 -State Listen
docker ps
```
```bash
ss -ltnp | grep 6379
docker ps
```
- **اصلاح:** پورت‌های هاست در `.env` ریشه قابل تنظیم‌اند (`APP_FORWARD_PORT`، `REVERB_FORWARD_PORT`، `DB_FORWARD_PORT`، `REDIS_FORWARD_PORT`، `VITE_FORWARD_PORT`). برای این پروژه پیش‌فرض‌ها اپ 8077، ریورب 8087، ویت 5173 است تا با استک دیگر تداخل نکند. پورت داخلی کانتینرها را عوض نکن، فقط سمت هاست را. بعد از تغییر `.env` ریشه، `up -d --force-recreate` بزن و آدرس مرورگر را با پورت جدید باز کن.

## ۱۰) کامپوزر هر بار دانلود می‌کند / بیلد کند است

- **نشانه:** هر `up --build` دوباره `Downloading ...` برای پکیج‌ها نشان می‌دهد، حتی با تغییر کوچک کد.
- **علت:** قبلاً کل سورس قبل از `composer install` کپی می‌شد و هر تغییر کد لایهٔ وابستگی را باطل می‌کرد؛ کش ماونت هم شناسهٔ ثابت نداشت.
- **چک سریع:** در خروجی بیلد دوم، لایهٔ composer باید `CACHED` باشد و `Downloading` نباشد.
- **ویندوز و لینوکس:**
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml build app
docker compose -f docker-compose.yml -f docker-compose.dev.yml build app
```
- **اصلاح:** الان فقط `composer.json`/`composer.lock` قبل از نصب کپی می‌شود و کش‌های apt/npm/composer شناسهٔ ثابت دارند؛ اولین بیلد بعد از این تغییر یک بار دانلود می‌کند و بیلدهای بعدی با تغییر کد فقط لایهٔ سورس را می‌سازند. اگر باز دانلود دیدی، کش بیلد را پاک کرده‌ای یا بیلدر عوض شده (بخش ۱۱). خاموش کردن کش دانلود با `DADBAN_BUILD_CACHE=0` ممکن است ولی برای کار روزانه نکن.

## ۱۱) کش بیلد Docker و فضای دیسک

- **نشانه:** درایو C پر می‌شود؛ `docker system df` کش بیلد چند گیگ نشان می‌دهد.
- **علت:** لایه‌های بیلد قدیمی و کش دانلود apt/npm/composer روی هم جمع شده‌اند. حجم اصلی معمولاً کش buildx است، نه دیتابیس و آپلود (آن‌ها کوچک‌اند).
- **چک سریع:**
```powershell
docker system df
docker system df -v
docker buildx du
```
- **اصلاح امن (ویندوز و لینوکس یکی است):**
```powershell
docker container prune
docker image prune -a
docker buildx prune --keep-storage 2GB
```
- **هشدار:** کش دانلود را اگر نگه داری بیلد بعدی سریع‌تر است؛ پاک کردنش فقط سرعت را کم می‌کند، داده را نه. اما `docker volume prune` و `down -v` داده را پاک می‌کنند (بخش ۱۵). اگر بعد از پاک‌سازی فضای C برنگشت، فایل `ext4.vhdx` داکر/WSL هنوز بزرگ است و باید با بستن داکر و `wsl --shutdown` و diskpart کامپکت شود؛ جزئیات و ابزار گرافیکی‌اش در پروژهٔ ابزار پاک‌سازی داکر مهدی است، اینجا دستی و بدون بکاپ سراغ vhdx نرو.

## ۱۲) نوتیف مرورگر اپراتور نمی‌آید

- **نشانه:** کاربر پشتیبان انسانی می‌زند، گفتگو در پنل می‌آید ولی نوتیف مرورگر اپراتور نمی‌آید.
- **علت:** کلید VAPID ساخته نشده (در گیت نیست و باید یک بار روی همان سیستم ساخته شود)، اجازهٔ نوتیف مرورگر داده نشده، یا صفحه روی HTTP ناامن است (نوتیف فقط روی HTTPS یا localhost کار می‌کند).
- **چک سریع:** اجازهٔ نوتیف سایت در مرورگر و وجود کلید در `.env`.
- **ویندوز (یک بار):**
```powershell
cd E:\projects\rag-ai
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan browser-notifications:install
```
- **لینوکس/سرور:** همین دستور با compose تولید، یک بار روی سرور.
- **اصلاح:** بعد از نصب، پنل را با Ctrl+F5 تازه کن و اجازهٔ نوتیف را بده. هر `sendToDatabase()` خودکار پوش مرورگر هم می‌فرستد. توجه: دادبان پلاگین نوتیف مرورگر ندارد؛ این بخش برای وقتی است که آن پلاگین اضافه شود، و دستور نصبش تا آن موقع در دادبان وجود ندارد. نوتیف داخل پنل و صدای گفتگو مسیر فعلی است. اگر باز نیامد، لاگ app و کنسول مرورگر (F12) را ببین؛ سرویس‌ورکر از `/sw.js` سرو می‌شود.

## ۱۳) صف کار نمی‌کند: ایندکس، امبدینگ یا پاسخ گیر کرده

- **نشانه:** منبع دانش روی «در حال پردازش» می‌ماند، پاسخ ربات نمی‌آید یا دیر می‌آید، ایمیل/نوتیف نمی‌رود.
- **علت:** سرویس `queue` یا `scheduler` بالا نیست، یا جاب با خطا fail شده و در صف failed مانده.
- **چک سریع:**
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml ps
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs queue --tail 50
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan queue:failed
```
- **ویندوز:**
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan queue:retry all
```
- **لینوکس/سرور:** همین با compose تولید؛ روی سرور queue و scheduler باید دائمی بالا باشند (در compose تولید هستند).
- **اصلاح:** اگر جاب مدام fail می‌شود علت در لاگ queue و `storage/logs/laravel.log` است؛ معمولاً کلید پروایدر یا اتصال دیتابیس/ردیس. اول علت را رفع کن، بعد `queue:retry all`؛ retry کورکورانه روی خطای کلید فقط اعتبار و وقت می‌سوزاند.

## ۱۴) خطای پروایدر مدل یا کلید

- **نشانه:** ربات جواب نمی‌دهد یا خطای فارسی نام سرویس را نشان می‌دهد؛ در پنل مصرف صفر یا خطای اتصال دیده می‌شود.
- **علت:** کلید در پنل/`.env` نیست یا تمام شده، مدل انتخابی در دسترس نیست، یا سرویس (AvalAI/Hormouz/OpenAI/OpenWebUI/Dify/Ollama) پاسخ نمی‌دهد.
- **چک سریع:** در پنل کنار همان سرویس دکمهٔ تست را بزن؛ وضعیت «تنظیم شده/نشده» را ببین (مقدار کلید هرگز نمایش داده نمی‌شود).
- **ویندوز و لینوکس:** لاگ و تست اتصال از داخل کانتینر:
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs app --tail 50
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan about
```
- **اصلاح:** کلید را فقط در پنل رمزنگاری‌شده یا `rag/.env` همان سیستم بگذار، هرگز در چت و گیت. برای OpenWebUI فقط مدل تنظیم‌شده صدا زده می‌شود و Knowledge را خود OpenWebUI انتخاب می‌کند؛ اگر بازیابی ضعیف است اول در خود OpenWebUI تست کن. ربات بدون منبع جواب دانشی نمی‌دهد؛ «جواب نداد» گاهی رفتار درستِ نبودِ منبع است، نه خطا. قبل از تست واقعی روی اعتبار محدود، اول با یک سؤال کوتاه تست کن.

## ۱۵) ولوم، دیتابیس و آپلودها — هشدار حذف

- **نشانه:** بعد از یک دستور پاک‌سازی، پنل خالی است، ربات و منابع نیستند یا عکس‌ها 404 می‌شوند.
- **علت:** دیتابیس PostgreSQL و آپلودها داخل ولوم‌های Docker‌اند، نه در سورس. `docker compose down -v` و `docker volume prune` آن‌ها را حذف می‌کند.
- **چک سریع:**
```powershell
docker volume ls
docker system df -v
```
- **اصلاح:** این دو دستور را هرگز برای این پروژه نزن. برای توقف فقط `docker compose ... down` بدون `-v`. بکاپ و ریستور دیتابیس و آپلود در [سند دیپلوی](deployment-fa.md) قدم بکاپ آمده؛ قبل از هر آپدیت و هر پاک‌سازی بکاپ بگیر و بیرون از همان دیسک نگه دار. اگر ولوم پاک شده و بکاپ نیست، داده برنمی‌گردد؛ سیدر فقط دادهٔ نمونه را برمی‌گرداند، نه دادهٔ واقعی.

## ۱۶) آپلود فایل، PDF و OCR

- **نشانه:** آپلود PDF/عکس/ویدیو رد می‌شود، متن PDF خالی درمی‌آید، یا ایندکس فایل گیر می‌کند.
- **علت:** سقف حجم آپلود PHP/وب‌سرور، سرویس pdf/queue بالا نیست، استخراج متن از PDF اسکن‌شده بدون OCR ممکن نیست، یا چانک‌بندی فارسی روی فایل خراب جواب نمی‌دهد.
- **چک سریع:** حجم فایل، لاگ queue و app، و وضعیت منبع در پنل (خطای فارسی باید نام مرحله را بگوید).
- **ویندوز:**
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml ps
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs queue --tail 50
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan queue:failed
```
- **لینوکس/سرور:** همین با compose تولید؛ سقف آپلود تولید در کانفیگ سرور/پروکسی هم باید با اپ یکی باشد.
- **اصلاح:** اول فایل کوچک و سالم را تست کن تا معلوم شود مشکل از فایل است یا سیستم. PDF اسکن‌شده را با مسیر OCR/تصویر وارد کن، نه متن. بعد از رفع علت، منبع را از پنل دوباره ایندکس کن؛ لازم نیست کل دانش را از اول بسازی. نمونهٔ عکس/ویدیوی سیدر آماده در کد است و سیدر فقط کپی می‌کند؛ اگر سیدر روی نبود GD یا افزونه‌ای خطا داد، نسخهٔ قدیمی داری، pull بگیر.

## ۱۷) پنل باز نمی‌شود یا صفحه سفید/500 است

- **نشانه:** `http://localhost:8077/admin` نمی‌آید، سفید است یا 500 می‌دهد ولی لندینگ شاید بیاید.
- **علت:** app بالا نیست، مایگریشن عقب است، vendor قدیمی است (بخش ۳)، کش کانفیگ قدیمی مانده، یا خطای دیتابیس (بخش ۵).
- **چک سریع:** `ps`، لاگ app و `php artisan about` (چک سلامت کلی اول سند).
- **ویندوز:**
```powershell
cd E:\projects\rag-ai
git pull
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan migrate --force
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan optimize:clear
```
- **لینوکس/سرور:** همین ترتیب با compose تولید؛ در تولید بعد از آپدیت `optimize` طبق سند دیپلوی.
- **اصلاح:** بعد از هر pull همین ترتیب را برو: pull، بیلد/بالا آوردن، migrate، سیدر لازم، Ctrl+F5. اگر باز 500 بود متن خطا و ۵۰ خط آخر لاگ app را نگه دار؛ بدون متن خطا حدس نزن.

## ۱۸) تغییر کد/استایل اعمال نمی‌شود

- **نشانه:** فایل را عوض کرده‌ای ولی صفحه همان قبلی است.
- **علت:** کش مرورگر، سرویس `vite` بالا نیست (HMR نیست و بیلد قدیمی سرو می‌شود)، یا تغییر در فایل‌هایی است که نیاز به بیلد ایمیج دارند (Dockerfile، composer، پکیج تازه).
- **چک سریع:** Ctrl+F5 و بودن `vite` در `ps`.
- **ویندوز:**
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
.\build-front.ps1
```
- **لینوکس:** در dev همین؛ روی سرور تغییر با git و بیلد ایمیج اعمال می‌شود، فایل سرور را دستی ویرایش نکن.
- **اصلاح:** کد PHP/Blade و استایل در dev با بایند و HMR فوری است و بیلد ایمیج نمی‌خواهد. تغییر وابستگی یا Dockerfile بیلد می‌خواهد. اگر روی سرور چیزی عوض نمی‌شود، اول ببین pull واقعاً آخرین کامیت را آورده (`git log --oneline -1`).

## ۱۹) لاگ‌ها کجا هستند

- **نشانه:** خطا دیده‌ای ولی متن کاملش را نداری.
- **چک سریع و دستورها (ویندوز و لینوکس، با compose همان محیط):**
```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs app --tail 100
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs queue --tail 100
docker compose -f docker-compose.yml -f docker-compose.dev.yml logs reverb --tail 100
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app tail -n 100 storage/logs/laravel.log
```
- **اصلاح:** برای گزارش خطا این چهار تا را با هم نگه دار: متن دقیق خطا، دستور یا کلیکی که خطا داد، آخرین کامیت (`git log --oneline -1`) و خروجی `ps`. کلید و رمز را از لاگ پاک کن و هرگز نفرست.

## ترتیب استاندارد بعد از هر pull

```powershell
cd E:\projects\rag-ai
git pull
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan migrate --force
```

بعد پنل و لندینگ را با Ctrl+F5 باز کن و هدر ویجت باید «متصل» باشد. روی سرور همین ترتیب با `docker-compose.prod.yml` و بکاپ قبل از آپدیت است؛ جزئیات در [سند دیپلوی](deployment-fa.md).
