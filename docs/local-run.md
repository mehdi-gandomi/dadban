# اجرای دادبان: لوکال، داکر، کانال‌ها و مسیر سرور

## شروع سریع با AvalAI

پیش‌فرض دادبان **AvalAI** است (ایرانی، سازگار با OpenAI، پرداخت ریالی)؛ هم برای مدل چت و هم بردارسازی.

1. در پنل AvalAI یک کلید بساز.
2. کلید را فقط در `rag/.env` بگذار: `AVALAI_API_KEY=...` — هرگز در چت یا گیت.
3. در پنل دادبان ارائه‌دهنده را AvalAI نگه دار و مدل را همان‌جا انتخاب کن.
4. جایگزین محلی بردارسازی: Ollama با `bge-m3` (`ollama pull bge-m3`)؛ مدل بردارسازی را قبل از ایندکس‌کردن قطعی کن، چون عوض‌کردنش یعنی ایندکس دوباره.

در پنل، بخش «مدیریت LLM» فهرست ارائه‌دهنده‌ها، وضعیت تنظیم‌شدن کلید (بدون نمایش خود کلید)، تست اتصال هر ارائه‌دهنده و مصرف و هزینه به تفکیک مدل را نشان می‌دهد. مدل چت و embedding هر ربات از بخش ربات‌ها انتخاب می‌شود.

## حالت ۱: لوکال ویندوز بدون داکر

پیش‌نیاز: PHP 8.4، Composer، Node.js 22+.

```powershell
git clone https://github.com/mehdi-gandomi/dadban.git
cd dadban
powershell -ExecutionPolicy Bypass -File .\run-dadban.ps1
```

اسکریپت پیش‌نیازها را چک می‌کند، `rag/.env` را از نمونه می‌سازد، وابستگی‌ها و مایگریشن و تست و بیلد را انجام می‌دهد و مرورگر را روی `http://localhost:8077` باز می‌کند. برای ردکردن تست‌ها: `.\run-dadban.ps1 -SkipTests`. فقط تست: `.\test-dadban.ps1`.

سرویس‌ها: لندینگ و پنل روی 8077، Reverb روی 8087، صف پاسخ‌گویی همزمان با `rag/chat-dev.cmd`. در این حالت دیتابیس SQLite است و embedding به‌صورت JSON در همان جدول `knowledge_chunks` ذخیره و شباهت در PHP حساب می‌شود؛ دیتابیس برداری pgvector مخصوص حالت داکر است. Open WebUI و LightRAG جدا هستند (3090 و 3091) و برای شروع با AvalAI لازم نیستند.

## حالت ۲: لوکال با داکر (پیشنهادی)

```powershell
copy rag\.env.example rag\.env   # بعد AVALAI_API_KEY را داخلش بگذار
copy .env.example .env             # رمز دیتابیس لوکال؛ روی سرور حتماً عوضش کن
docker compose up --build
```

فقط سرویس `app` ایمیج `dadban:latest` را بیلد می‌کند و queue و reverb و scheduler از همان ایمیج استفاده می‌کنند تا روی اینترنت کند، بیلد چند بار تکرار نشود. مرحلهٔ فرانت در Dockerfile بایندینگ بومی rolldown برای لینوکس را صریح و هم‌نسخه با lockfile نصب می‌کند، چون `package-lock.json` روی ویندوز ساخته شده و `npm ci` بایندینگ پلتفرم‌های دیگر را نصب نمی‌کند (خطای `Cannot find module @rolldown/binding-linux-x64-gnu`).

شش سرویس بالا می‌آید: `db` (PostgreSQL + افزونهٔ pgvector، دیتابیس برداری)، `redis` (صف، کش و سشن)، `app` روی 8077، `queue`، `reverb` روی 8087 و `scheduler`. مایگریشن هنگام بالا آمدن `app` خودکار اجرا می‌شود و افزونهٔ `vector` را فعال می‌کند؛ بقیهٔ سرویس‌ها منتظر سالم‌شدن دیتابیس می‌مانند. داده در volumeهای `dadban-pgdata` (دیتابیس و embeddingها) و `dadban-storage` (فایل‌ها) می‌ماند و با خاموش‌کردن کانتینر پاک نمی‌شود. توقف: `Ctrl+C` و بعد `docker compose down` (بدون `-v` تا داده بماند). پورت دیتابیس فقط روی `127.0.0.1:5432` باز است و با `DB_FORWARD_PORT` در `.env` ریشه عوض می‌شود.

### embedding کجا ذخیره می‌شود؟

در حالت داکر، بردار هر قطعهٔ سند در جدول `knowledge_chunks` دیتابیس PostgreSQL و ستون `embedding` از نوع `vector` (pgvector) ذخیره می‌شود و جستجوی شباهت کسینوسی با عملگر `<=>` داخل خود دیتابیس انجام می‌شود. ستون بدون بعد ثابت است تا مدل‌های مختلف (bge-m3 با ۱۰۲۴ بعد و مدل‌های AvalAI با بعدهای دیگر) در یک جدول جا شوند؛ ردیف‌های هر مدل با ستون `profile` جدا می‌شوند و روی آن ایندکس هست. ایندکس تقریبی HNSW/IVFFlat در pgvector بعد ثابت می‌خواهد، پس فعلاً جستجو دقیق است و اول با ایندکس پروفایل محدود می‌شود؛ برای حجم خیلی زیاد، بعداً می‌شود برای یک مدل ثابت ایندکس HNSW ساخت.

تعویض embedding بین Ollama (bge-m3) و AvalAI از پنل انجام می‌شود و سیستم منابع ربات را خودکار دوباره ایندکس می‌کند. دادهٔ قبلی SQLite داکر به PostgreSQL منتقل نمی‌شود و فایلش هم پاک نمی‌شود: هنگام بالا آمدن اپ، فایل `database.sqlite` داخل زیرپوشهٔ دادهٔ volume (`database/sqlite-data/`) به نام پشتیبان `database.sqlite.bak-YYYYMMDD` تغییر نام می‌دهد تا بعداً بتوانی برگردی؛ منابع را در حالت pgvector دوباره اضافه/ایندکس کن (دادهٔ بدون داکر روی SQLite سر جایش می‌ماند).

### برگشت به SQLite

حالت SQLite حذف نشده است. برای برگشت در داکر: در `docker-compose.yml` مقدار `DB_CONNECTION` را `sqlite` و `DB_DATABASE` را `/var/www/html/database/sqlite-data/database.sqlite` کن (یا با فایل override)، بعد فایل پشتیبان را برگردان:

```powershell
docker compose run --rm app sh -c "mv database/sqlite-data/database.sqlite.bak-YYYYMMDD database/sqlite-data/database.sqlite"
docker compose up --build
```

تاریخ را با نام واقعی فایل پشتیبان جایگزین کن. اجرای بدون داکر هم مثل قبل با SQLite کار می‌کند و embedding در آن حالت JSON در همان جدول است.

بکاپ دیتابیس برداری:

```powershell
docker compose exec db pg_dump -U dadban dadban > dadban-backup.sql
```

### هر داده کجا ذخیره می‌شود؟

| داده | سرویس/نوع دیتابیس | volume یا مسیر | بکاپ و برگشت |
| --- | --- | --- | --- |
| کاربران پنل، سازمان‌ها و عضویت، ربات‌ها، گفتگوها و پیام‌ها، منابع دانش، usage و هزینه، تنظیمات | PostgreSQL (سرویس `db`) | `dadban-pgdata` | `docker compose exec app php artisan dadban:backup` (pg_dump در storage) یا pg_dump دستی پایین؛ برگشت با `psql` روی همان دیتابیس |
| بردارهای embedding ‏(`knowledge_chunks.embedding`) | همان PostgreSQL + افزونهٔ pgvector | `dadban-pgdata` | همراه بکاپ بالا؛ یا ایندکس دوباره با تعویض مدل در پنل |
| صف پاسخ‌گویی، کش، سشن | Redis (سرویس `redis`، در حالت داکر) | `dadban-redis` با AOF | دادهٔ گذراست و بکاپ جدا نمی‌خواهد؛ بدون داکر درایور database روی SQLite می‌ماند |
| فایل‌های آپلودی، لاگ و بکاپ‌ها | فایل‌سیستم کانتینر اپ | `dadban-storage` | کپی volume یا پوشهٔ storage؛ برگشت با برگرداندن همان فایل‌ها |
| فایل SQLite قبلی (حالت بدون داکر/برگشت) | SQLite | `dadban-db` روی `database/sqlite-data/` با نام `database.sqlite.bak-YYYYMMDD` | بخش «برگشت به SQLite» پایین |
| گراف و بردارهای LightRAG (اختیاری) | فایل‌های محلی LightRAG | `webui/lightrag/rag_storage` روی سیستم تو | کپی همان پوشه؛ حذفش یعنی ساخت دوبارهٔ گراف |
| دادهٔ Open WebUI (اختیاری) | SQLite داخلی Open WebUI | `webui/data` روی سیستم تو | کپی همان پوشه |
| مدل TinyASR (ویس) | فایل مدل، نه دیتابیس | `voice/tinyasr/` | دانلود دوباره با اسکریپت؛ در گیت نیست |

ساخت کاربر مدیر پنل بعد از بالا آمدن داکر (رمز را همان‌جا می‌پرسد و در هیچ فایلی ذخیره نمی‌شود):

```powershell
docker compose exec app php artisan legal:admin you@example.com
```

بعد با همان ایمیل و رمز وارد پنل شو. اگر کاربر از قبل هست، ایمیل دیگری بده.

درگاه صوتی ایزابل اختیاری است: `docker compose --profile voice up --build` (پورت AudioSocket: ‏9092، پیش‌فرض با ارائه‌دهندهٔ mock).

## حالت توسعه با داکر (بدون ریبیلد برای هر تغییر کد)

پیش‌فرض (`docker compose up`) حالت تولیدی/پایدار است و کد داخل ایمیج است. برای توسعه، فایل `docker-compose.dev.yml` کد `rag/` را bind mount می‌کند تا تغییر PHP و Blade بدون ریبیلد دیده شود:

```powershell
cd E:\projects\rag-ai
docker compose -f docker-compose.yml -f docker-compose.dev.yml up
```

- `vendor` و `storage` روی volume نام‌دار می‌مانند تا bind mount آن‌ها را نپوشاند و داده پاک نشود؛ اگر `composer.lock` عوض شود، entrypoint وابستگی‌ها را در همان volume دوباره نصب می‌کند. پوشهٔ `database` عمداً volume ندارد و از bind mount خوانده می‌شود تا مایگریشن‌های جدید (`database/migrations`) فوراً دیده شوند؛ فقط زیرپوشهٔ دادهٔ `database/sqlite-data` روی volume `dadban-db` است. دیتابیس PostgreSQL و Redis هم volume ماندگار خودشان را دارند و با `docker compose down` پاک نمی‌شوند (فقط `down -v` داده را می‌برد، آن را نزن).
- اگر قبلاً با نسخهٔ قدیمی اجرا کرده‌ای و مایگریشن‌ها دیده نمی‌شوند (`migrate` می‌گوید Nothing to migrate ولی جدولی مثل `ai_services` نیست)، علت volume قدیمی روی کل `database/` بود. بعد از `git pull` فقط دوباره بالا بیاور؛ همان volume حالا روی `database/sqlite-data` سوار می‌شود و مایگریشن‌های bind mount دیده و اجرا می‌شوند و دادهٔ PostgreSQL در volume جدا (`dadban-pgdata`) دست نمی‌خورد:

```powershell
cd E:\projects\rag-ai
git pull
docker compose -f docker-compose.yml -f docker-compose.dev.yml down
docker compose -f docker-compose.yml -f docker-compose.dev.yml up
```

حذف volume قدیمی لازم نیست. اگر خواستی تمیزش کنی، اول فایل پشتیبان SQLite داخلش را نگه دار و بعد فقط همان را حذف کن؛ هرگز `down -v` نزن، چون `dadban-pgdata` و دادهٔ PostgreSQL را هم می‌برد:

```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml down
docker volume ls | Select-String dadban-db
docker volume rm rag-ai_dadban-db
docker compose -f docker-compose.yml -f docker-compose.dev.yml up
```

نام دقیق volume را از خروجی `docker volume ls` بردار (پیشوند نام پروژه است).
- نصب وابستگی‌های Composer در حالت توسعه فقط با سرویس `app` انجام می‌شود و `queue` و `reverb` و `scheduler` منتظر آماده‌شدن `vendor` می‌مانند؛ قبلاً هر چهار سرویس همزمان روی volume مشترک `vendor` نصب می‌کردند و دانلودها خراب می‌شدند (`truncated or corrupt`). نصب پیش‌فرض `--no-dev` است و پکیج‌های توسعه مثل `sebastian/*` نصب نمی‌شوند؛ اگر صریحاً پکیج‌های dev را خواستی، `DADBAN_COMPOSER_DEV=1` را در محیط بگذار و دوباره بالا بیاور. کش Composer روی volume ماندگار `dadban-composer-cache` است تا دانلود تکراری و خراب کمتر شود و نصب ناموفق خودکار تا سه بار با همان کش retry می‌شود.
- اگر `vendor` فعلی از نصب همزمان قبلی خراب مانده و بعد از `git pull` و بالا آوردن باز هم خطای autoload دیدی، فقط volume مربوط به vendor را حذف کن (دادهٔ PostgreSQL دست نمی‌خورد و `down -v` نزن):

```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml down
docker volume ls | Select-String dadban-vendor
docker volume rm rag-ai_dadban-vendor
docker compose -f docker-compose.yml -f docker-compose.dev.yml up
```

نام دقیق volume را از خروجی `docker volume ls` بردار.
- تغییر کد PHP/Blade: ریبیلد نمی‌خواهد. بعد از تغییر جاب صف یا کد broadcast، سرویس مربوطه را ری‌استارت کن: `docker compose -f docker-compose.yml -f docker-compose.dev.yml restart queue reverb`.
- تغییر JS/CSS: روی ویندوز در پوشه `rag` دستور `npm run build` یا برای توسعه زنده `npm run dev` را بزن؛ خروجی `public/build` از همان پوشه خوانده می‌شود.
- ریبیلد فقط وقتی لازم است که `Dockerfile` یا `composer.json`/`composer.lock` یا افزونه‌های PHP عوض شوند: همان دستور بالا با `--build`.
- هشدار سرعت ویندوز: bind mount از درایو NTFS (مثل `E:\`) می‌تواند کند باشد. اگر اذیت کرد، پروژه را داخل فایل‌سیستم WSL2 نگه دار (مسیر `\\wsl$\...`) و از همان‌جا compose را اجرا کن.

### خطای سشن SQLite در داکر (500 روی localhost:8077)

اگر صفحه با خطای `Database file at path [/var/www/html/database/database.sqlite] does not exist` و کوئری روی جدول `sessions` باز شد، یعنی پروسس وب به‌جای PostgreSQL و Redis مقادیر بدون داکر (`DB_CONNECTION=sqlite` و `SESSION_DRIVER=database` در `rag/.env`) را خوانده است. علت در Laravel 13 این است که `php artisan serve` بدون `--no-reload` متغیرهای `environment:` فایل compose را از پروسس وب حذف می‌کند تا تغییرات `.env` را زنده بگیرد؛ مایگریشن و queue و reverb چون مستقیم اجرا می‌شوند درست کار می‌کنند و فقط وب خطا می‌دهد. کش کانفیگ قدیمی روی سیستم (`rag/bootstrap/cache/config.php`) هم همین اثر را دارد.

اصلاح در ریپو انجام شده است: entrypoint سرور را با `--no-reload` اجرا می‌کند و کش کانفیگ/روت/ایونت را قبل از هر دستور artisan پاک می‌کند. در حالت توسعه entrypoint از همان کد bind mount شده اجرا می‌شود، پس ریبیلد لازم نیست:

```powershell
cd E:\projects\rag-ai
git pull
docker compose -f docker-compose.yml -f docker-compose.dev.yml up
```

در حالت پیش‌فرض بدون dev، یک بار `docker compose up --build` لازم است تا entrypoint جدید داخل ایمیج برود (با کش لایه‌ها سریع است). پیامد `--no-reload`: بعد از ویرایش `rag/.env` کانتینرها را ری‌استارت کن تا مقدار جدید خوانده شود.

`rag/.env` قدیمی را لازم نیست عوض کنی؛ مقادیر sqlite و database داخلش مخصوص اجرای بدون داکر است و در داکر، `environment:` فایل `docker-compose.yml` برای هر چهار سرویس (app و queue و reverb و scheduler) این‌ها را override می‌کند: `DB_CONNECTION=pgsql` و `SESSION_DRIVER=redis` و `CACHE_STORE=redis` و `QUEUE_CONNECTION=redis`. اگر خواستی `.env` را دستی هم‌جهت کنی، فقط همین چهار خط را به همین مقادیر تغییر بده، ولی آن‌وقت اجرای بدون داکر روی ویندوز دیگر کار نمی‌کند.

## کانال‌ها روی لوکال در برابر سرور

وبهوک یعنی سرورِ پیام‌رسان باید به آدرس عمومی HTTPS تو برسد؛ روی لوکال چنین آدرسی نداری.

| کانال | لوکال | سرور |
| --- | --- | --- |
| ویجت وب | کامل کار می‌کند | کامل |
| تلگرام/بله/ایتا/روبیکا | وبهوک نمی‌رسد؛ برای تست یا تونل موقت HTTPS بگیر یا صبر کن تا سرور | وبهوک با secret هر کانال |
| واتساپ/اینستاگرام | نیازمند تأیید متا و HTTPS عمومی؛ لوکال عملاً نه | بعد از تأیید متا |
| ایمیل پشتیبانی | وابسته به ارائه‌دهندهٔ وبهوک ایمیل | وبهوک |
| تلفن ایزابل | درگاه صوتی لوکال با mock تست می‌شود | اتصال واقعی به ایزابل هم‌شبکه |

توکن هر کانال فقط در `rag/.env` است (نام‌ها در `.env.example` آمده). تونل موقت فقط برای تست است؛ توکن و دادهٔ واقعی مشتری را روی تونل عمومی نفرست.

## هاست رایگان یا ارزان برای شروع؟

صادقانه: دادبان یک اپ همیشه‌روشن است (وب + صف + Reverb + زمان‌بند)، نه یک سایت استاتیک.

- **Vercel مناسب نیست**: سرورلس است، فایل‌سیستم ماندگار و پروسس دائمی صف و WebSocket ندارد.
- هاست‌های رایگان کانتینری معمولاً بعد از بی‌کاری می‌خوابند، volume محدود یا ناپایدار دارند و چند سرویس همزمان را سخت می‌دهند؛ برای دموی کوتاه خوب‌اند، برای پشتیبانی واقعی نه.
- مسیر عملی: اول لوکال با داکر، بعد یک VPS ارزان یا هاست ایرانی با پرداخت ریالی و Docker؛ همان `docker compose up` آنجا هم کار می‌کند. قبل از پرداخت، رسیدن وبهوک تلگرام/متا به سرور ایران را تست کن.

## ارتقا به سرور واقعی HTTPS

1. دامنه و گواهی HTTPS (مثلاً Caddy یا Nginx + Let's Encrypt) جلوی سرویس `app` و مسیر Reverb.
2. `APP_ENV=production`، `APP_DEBUG=false`، `APP_URL` دامنهٔ واقعی و کلیدها فقط در `.env` سرور.
3. همان چهار سرویس compose دائمی اجرا شوند؛ بکاپ با `dadban:backup` و سلامت با `dadban:health`.
4. وبهوک کانال‌ها را با secret تنظیم کن؛ سرور حقوقی تا HTTPS نداشته باشد وصل نمی‌شود.

## چک‌لیست تست دستی کوتاه

- [ ] لندینگ روی 8077 باز می‌شود و پنل مدیریت لاگین می‌شود.
- [ ] یک ربات با AvalAI جواب می‌دهد و منبع را نشان می‌دهد؛ سؤال بی‌منبع را حدس نمی‌زند.
- [ ] تحویل به اپراتور و پاسخ زندهٔ اپراتور کار می‌کند.
- [ ] صندوق تیمی: تخصیص، وضعیت، برچسب و یادداشت داخلی.
- [ ] منبع دانش اضافه و ایندکس می‌شود؛ playground قطعهٔ منبع را نشان می‌دهد.
- [ ] با `docker compose down` و اجرای دوباره، داده سر جایش است.

## مدیریت ویس در پنل

در پنل، صفحهٔ «مدیریت ویس» مثل «مدیریت LLM» است: فهرست ارائه‌دهنده‌های تبدیل صدا به متن (TinyASR محلی رایگان، واج‌لبز شور ۲۰۰ تومان/دقیقه، واج‌لبز ماهور ۸۳۳ تومان/دقیقه)، وضعیت تنظیم‌شدن کلید بدون نمایش خود کلید (کلیدها فقط در `rag/.env`)، دکمهٔ تست اتصال هر ارائه‌دهنده و مصرف و هزینهٔ ویس ۳۰ روز اخیر. ارائه‌دهندهٔ فعال از همان صفحه انتخاب می‌شود؛ `STT_PROVIDER` در .env نقش fallback دارد. وضعیت TTS درگاه صوتی (`TTS_URL`) هم فقط خواندنی نمایش داده می‌شود.

## منابع دانش در پنل (متن، فایل، پیوند و embedding خودکار)

مسیر کوتاه: پنل مدیریت ← «منابع دانش» ← انتخاب ربات ← افزودن منبع با یکی از سه حالت «متن»، «فایل» (چند فایل هم‌زمان PDF، Word، Excel، متن؛ حداکثر ۲۰ فایل ۱۰ مگابایتی) یا «پیوند» (آدرس https صفحه؛ سیستم خودش صفحه را می‌گیرد، عنوان و متن اصلی را استخراج می‌کند و برای منابع پیوندی دکمهٔ «همگام‌سازی دوباره» دارد) ← صبر کن وضعیت منبع «آماده برای پاسخ‌گویی» شود.

پیشرفت هر منبع با نوار و درصد و تعداد قطعه آماده از کل در همان جدول دیده می‌شود و جدول هر ۵ ثانیه خودش تازه می‌شود. تست ربات هم همان‌جاست: پایین صفحهٔ «منابع دانش» در بخش «تست ربات» سؤال بپرس تا پاسخ و قطعه‌های بازیابی‌شده را ببینی؛ لازم نیست به لندینگ سایت بروی. دکمهٔ شروع embed وجود ندارد: افزودن یا ذخیرهٔ منبع خودش آموزش را در صف شروع می‌کند و وضعیت زنده در جدول دیده می‌شود: «در صف آموزش»، «در حال قطعه‌بندی»، «در حال embed»، «آماده برای پاسخ‌گویی» یا «خطا». ایندکس افزایشی است: منبع جدید فقط خودش پردازش و embed می‌شود و منابع قبلی دوباره انجام نمی‌شوند؛ فقط عوض‌کردن مدل embedding ربات همهٔ منابع آن ربات را دوباره ایندکس می‌کند و دکمهٔ «ایندکس دوباره» فقط همان یک منبع را پردازش می‌کند. پیش‌شرط embedding: در «ربات‌ها» برای آن ربات سرویس و مدل بردارسازی انتخاب شده باشد (مثلاً Ollama و `bge-m3` یا AvalAI)؛ وگرنه سند ذخیره می‌شود و وضعیتش «خاموش» می‌ماند.

## Ollama برای embedding محلی

1. Ollama را روی ویندوز نصب و اجرا کن، بعد در PowerShell: `ollama pull bge-m3` و برای اطمینان `ollama list`.
2. در پنل «ربات‌ها» ربات را ویرایش کن: سرویس بردارسازی «Ollama محلی»، مدل بردارسازی `bge-m3`.
3. نکتهٔ داکر: داخل کانتینر، `127.0.0.1:11434` خود کانتینر است و به Ollama ویندوز نمی‌رسد. آدرس درست از داخل داکر `http://host.docker.internal:11434/v1` است؛ در `rag/.env` مقدار `OLLAMA_URL` را در حالت داکر همین بگذار و کانتینر را ری‌استارت کن. بدون داکر (اجرای مستقیم روی ویندوز) همان `http://127.0.0.1:11434/v1` درست است.

## سرورهای MCP در پنل

مسیر: پنل مدیریت ← «سرورهای MCP». نام و آدرس HTTP سرور را بده، به یک ربات وصلش کن یا عمومی بگذار، بعد «تست اتصال» بزن تا فهرست ابزارهایش از خود سرور گرفته و ذخیره شود. فعال/غیرفعال و حذف هم همان‌جاست. محدودیت فاز فعلی: سرورهای stdio (دستور محلی مثل `npx ...`) فقط ثبت می‌شوند و تست/اجرا نمی‌شوند؛ فراخوانی خودکار ابزار MCP وسط پاسخ ربات هم فاز بعد است و فعلاً اتصال و فهرست ابزارها مدیریت می‌شود. توکن MCP را در پنل ننویس؛ فقط در `rag/.env`.

## ساخت ربات در Open WebUI و اتصال به دادبان (صفر تا صد)

Open WebUI اختیاری است و جای پنل دادبان را نمی‌گیرد؛ برای آزمایش مدل‌ها و دانش جدا به کار می‌رود. همهٔ اتصال‌ها OpenAI-compatible هستند.

1. Open WebUI را اجرا کن (`webui/start.cmd` یا روش خودت) و `http://localhost:3090` را باز کن؛ بار اول حساب مدیر محلی بساز.
2. اتصال مدل: Settings ← Connections ← OpenAI API: آدرس AvalAI یعنی `https://api.avalai.ir/v1` و کلید AvalAI خودت (فقط در همان صفحهٔ محلی، نه در چت و نه در گیت). مدل‌ها باید در فهرست مدل‌ها ظاهر شوند.
3. ساخت ربات/دستیار: Workspace ← Models ← Create: نام و توضیح بده، مدل پایه را از مدل‌های AvalAI انتخاب کن، System Prompt را بنویس (مثلاً «فقط از دانش پیوست جواب بده و منبع را بگو؛ اگر نبود بگو نمی‌دانم») و ذخیره کن. از این به بعد در چت، همان مدل سفارشی را انتخاب می‌کنی.
4. داکیومنت در Open WebUI: Workspace ← Knowledge ← Create: فایل‌ها را آپلود کن تا embed شوند، بعد در ویرایش همان مدل سفارشی، بخش Knowledge آن مجموعه را وصل کن. مدل embedding پیش‌فرض Open WebUI داخلی است؛ اگر Ollama داری، در Settings ← Documents مدل embedding را `bge-m3` و آدرس Ollama را `http://127.0.0.1:11434` بگذار (Open WebUI روی ویندوز است، پس 127.0.0.1 درست است؛ اگر داخل داکر بود `host.docker.internal`).
5. اتصال Open WebUI به دادبان: در پنل دادبان «ربات‌ها» ربات را ویرایش کن، ارائه‌دهنده را «Open WebUI» بگذار و شناسهٔ مدل را همان نام مدل سفارشی Open WebUI بنویس؛ کلید/آدرس Open WebUI در `rag/.env` است (نام‌ها در `.env.example`). از داخل داکر دادبان، آدرس Open WebUI روی ویندوز `http://host.docker.internal:3090` است، نه 127.0.0.1.
6. داکیومنت‌ها را یا در پنل دادبان («منابع دانش») بده یا در Open WebUI؛ هر دو را هم‌زمان برای یک ربات قاطی نکن تا منبع جواب معلوم باشد. پیشنهاد: دانش اصلی در دادبان (pgvector و استناد)، Open WebUI برای آزمایش.

### سه MCP فارسی پیش‌فرض

در «سرورهای MCP» سه سرور از قبل ثبت‌اند و فقط باید تست و به ربات وصلشان کنی:

- **دادرس؛ قوانین ایران** — `https://mcp.dadrasai.com/mcp`، Streamable HTTP، بدون کلید. ۱۴ ابزار: جستجوی متن قوانین، متن ماده، واژه‌نامه و ماشین‌حساب‌های مهریه/دیه/ارث/هزینه دادرسی/حق‌الوکاله/مهلت اعتراض.
- **قوانین و مقررات ایران** — از روتر MCP فارسی `https://mcp.mcpfarsi.ir/mcp`، Streamable HTTP، کلید داشبورد بازارچه لازم دارد: در mcpfarsi.ir حساب بساز، «قوانین و مقررات ایران» را به اتصالت اضافه کن، کلید را در `rag/.env` با نام `MCP_FARSI_API_KEY` بگذار و کانتینر را ری‌استارت کن. روتر دو ابزار `search_tools` و `call_tool` می‌دهد و پشتش ۷ ابزار qavanin است (جستجو در حدود ۱۶۸ هزار سند، متن قانون، اصلاحیه‌ها، تاریخچه ماده). طرح رایگان بازارچه ماهانه ۵۰ اجرای موفق دارد.
- **چیستارا** — `https://hoghogh.ai/mcp`، Streamable HTTP، حساب چیستارا با اعتبار و توکن شخصی لازم دارد: در hoghogh.ai وارد شو، Settings ← دستیار هوشمند ← MCP توکن را بگیر و در `rag/.env` با نام `CHISTARA_MCP_TOKEN` بگذار. ۲۳ ابزار: جستجوی قوانین، آرای دادگاه، بخشنامه و نظریه مشورتی، مجازات و مرور زمان، و ماشین‌حساب‌های حقوقی و کارگری. هر فراخوانی موفق از اعتبار حسابت کم می‌شود.

وضعیت کلید هر سرور در پنل دیده می‌شود، مقدارش هرگز نمایش داده نمی‌شود.

## دیدن بردارها با pgAdmin

بردارها در جدول `knowledge_chunks` ستون `embedding` (نوع `vector`) هستند و هر ردیف یک قطعه از یک منبع است (`source_id` به `legal_sources` وصل است).

pgAdmin در فایل جدا `docker-compose.pgadmin.yml` است و فقط روی لوکال باز می‌شود؛ اجرای عادی داکر بدون آن و بدون `PGADMIN_PASSWORD` کار می‌کند. فقط وقتی pgAdmin را می‌خواهی، اول در `.env` ریشه `PGADMIN_PASSWORD` را خودت انتخاب کن (پیش‌فرض ناامن ندارد) و اگر خواستی `PGADMIN_EMAIL` و `PGADMIN_FORWARD_PORT` را عوض کن، بعد:

```powershell
docker compose -f docker-compose.yml -f docker-compose.pgadmin.yml up pgadmin
```

سپس `http://127.0.0.1:5050` را باز کن، با همان ایمیل و رمز وارد شو و سرور جدید با Host برابر `db`، پورت `5432`، دیتابیس و کاربر و رمز همان مقادیر `DB_DATABASE` و `DB_USERNAME` و `DB_PASSWORD` بساز. جایگزین سبک‌تر: DBeaver یا افزونهٔ PostgreSQL در VS Code با اتصال به `127.0.0.1:5432`.

کوئری‌های نمونه در Query Tool:

```sql
-- تعداد قطعه هر منبع
select s.title, count(*) as chunks from knowledge_chunks k
join legal_sources s on s.id = k.source_id group by s.title order by chunks desc;

-- بعد بردارها
select vector_dims(embedding) as dims, count(*) from knowledge_chunks group by dims;

-- نزدیک‌ترین قطعه‌ها به یک قطعه نمونه با فاصله کسینوسی
select id, source_id, excerpt, embedding <=> (select embedding from knowledge_chunks order by id limit 1) as distance
from knowledge_chunks order by distance limit 5;
```


## بردارسازی و زبان رابط کاربری

- مهلت پاسخ سرویس بردارسازی پیش‌فرض ۶۰ ثانیه است (`EMBEDDING_TIMEOUT_S` در `rag/.env`) و در پنل، «منابع دانش» ← بخش بردارسازی، قابل تغییر است؛ خطای شبکه خودکار با مکث دوباره تلاش می‌شود. دکمه «تلاش مجدد بردارسازی» روی هر منبع خطادار و «تلاش مجدد همه منابع خطادار» بالای جدول منابع است.
- همه متن‌های رابط کاربری در `rag/lang/fa/ui.php` هستند و پیش‌فرض `APP_LOCALE=fa` و RTL است. ساختار `rag/lang/en/ui.php` با همان کلیدها آماده است؛ ترجمه انگلیسی بعداً در همان فایل اضافه می‌شود.


## لاگ و تایم‌زون

کانال پیش‌فرض لاگ `daily` است: فایل روزانه `storage/logs/laravel-YYYY-MM-DD.log` با نگهداری ۱۴ روز (`LOG_DAILY_DAYS`). تایم‌زون برنامه `Asia/Tehran` است (`APP_TIMEZONE` و `TZ` در داکر) و زمان‌های پنل شمسی با ساعت تهران نمایش داده می‌شوند. هر خطا هم در فایل لاگ روزانه ثبت می‌شود هم در صفحهٔ «لاگ خطاها»ی پنل.
