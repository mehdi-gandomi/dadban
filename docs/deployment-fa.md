# دیپلوی روی سرور — راهنمای کامل قدم‌به‌قدم دادبان

اگر جایی خطا گرفتی، اول [سند عیب‌یابی و دیباگ](troubleshooting-fa.md) را ببین؛ هر خطا با نشانه، علت و دستور اصلاح آمده است.

این سند برای وقتی است که می‌خواهی دادبان را روی یک سرور واقعی (VPS یا سرور مشتری) بالا بیاوری و نگه داری. همهٔ قدم‌ها به ترتیب‌اند؛ از بالا تا پایین برو و چیزی را رد نکن. هیچ کلید واقعی در این سند نیست و نباید باشد: کلیدها فقط در فایل‌های `.env` روی خود سرور می‌مانند.

معماری نهایی روی سرور:

```text
کاربر ──HTTPS/WSS──> Caddy (پورت 80/443، گواهی خودکار)
                      ├─ /            ──> app     (Laravel + Filament، پورت داخلی 8077)
                      └─ /app/*       ──> reverb  (WebSocket چت لحظه‌ای، پورت داخلی 8087)
queue     پردازش صف (ایندکس منابع، پاسخ ربات، نوتیف)
scheduler زمان‌بند (بکاپ روزانه، چک سلامت، همگام‌سازی دانش)
db        PostgreSQL + pgvector (داده و بردارها، فقط داخل شبکهٔ داکر)
redis     صف، کش و سشن (فقط داخل شبکهٔ داکر)
```

فقط Caddy به اینترنت وصل است. پورت‌های app و reverb و دیتابیس و redis روی سرور فقط به `127.0.0.1` بسته می‌شوند و از بیرون دیده نمی‌شوند.

## ۰) تفاوت dev و تولید (قبل از هر چیز)

| موضوع | dev روی ویندوز | تولید روی سرور |
| --- | --- | --- |
| فایل‌های compose | `docker-compose.yml` + `docker-compose.dev.yml` | `docker-compose.yml` + `docker-compose.prod.yml` |
| کد | سورس `rag/` بایند شده؛ تغییر PHP/Blade فوری دیده می‌شود | کد داخل ایمیج است؛ تغییر کد یعنی بیلد دوبارهٔ ایمیج |
| استایل و JS | سرویس `vite` با HMR (پورت 5173)؛ تغییر CSS/JS لحظه‌ای اعمال می‌شود، بدون بیلد ایمیج | بیلد ثابت فرانت داخل ایمیج (`npm run build` در مرحلهٔ assets داکرفایل) و manifest آماده است |
| بیلد فرانت دستی | دستور `docker compose -f docker-compose.yml -f docker-compose.dev.yml run --rm --no-deps vite npm run build` | لازم نیست؛ با بیلد ایمیج ساخته می‌شود |
| دامنه و HTTPS | `localhost` و HTTP | دامنهٔ واقعی و HTTPS با Caddy |
| دیباگ | می‌تواند روشن باشد | `APP_DEBUG=false` و `APP_ENV=production` اجباری |
| داده | ولوم‌های داکر روی همان سیستم | ولوم‌های داکر روی سرور + بکاپ بیرونی |

قانون ساده: روی سرور هرگز `docker-compose.dev.yml` را استفاده نکن. روی ویندوز هم برای تغییر استایل نیازی به بیلد ایمیج نیست؛ HMR همان لحظه اعمال می‌کند و اگر بیلد نهایی خواستی دستور بالا manifest را می‌سازد.

## ۱) پیش‌نیاز سرور

- یک VPS یا سرور لینوکسی (Ubuntu 24.04 یا Debian 12 پیشنهاد می‌شود) با حداقل ۲ گیگ رم و ۲۰ گیگ دیسک آزاد برای شروع؛ اگر منابع دانش و ویدیو زیاد شد، دیسک را بیشتر کن. برای ایندکس سندهای بزرگ و ترافیک هم‌زمان، ۴ گیگ رم راحت‌تر است.
- یک دامنه یا زیردامنه (مثلاً `chat.example.com`) که رکورد A آن به IP سرور اشاره کند. قبل از شروع، با `ping chat.example.com` مطمئن شو IP درست برمی‌گردد؛ گواهی HTTPS بدون این کار صادر نمی‌شود.
- دسترسی SSH با کاربری که sudo دارد. ورود با کلید SSH باشد، نه رمز.
- پورت‌های 80 و 443 و 22 در فایروال سرور و پنل ارائه‌دهنده باز باشند. بقیهٔ پورت‌ها بسته بمانند (قدم ۱۲).
- اگر سرور داخل ایران است و به Docker Hub یا GitHub دسترسی مستقیم ندارد، اول رجیستری آینه‌ای (mirror) داکر و روش کلون را با ارائه‌دهندهٔ سرور هماهنگ کن؛ بقیهٔ قدم‌ها همان است.

نصب Docker روی سرور (اگر نیست):

```bash
curl -fsSL https://get.docker.com | sh
sudo usermod -aG docker $USER
# یک بار از SSH بیرون بیا و دوباره وارد شو تا گروه docker اعمال شود
docker --version
docker compose version
```

نسخهٔ Docker Compose باید 2.24 یا جدیدتر باشد (فایل تولید از `!override` استفاده می‌کند). اگر قدیمی‌تر بود، اول آپدیتش کن.

## ۲) کلون پروژه

```bash
sudo mkdir -p /opt/dadban
sudo chown $USER:$USER /opt/dadban
git clone https://github.com/mehdi-gandomi/dadban.git /opt/dadban
cd /opt/dadban
git log --oneline -1
```

اگر ریپو خصوصی است، روی سرور یک Deploy Key فقط‌خواندنی بساز (`ssh-keygen -t ed25519`)، کلید عمومی را در GitHub در Settings → Deploy keys همان ریپو اضافه کن و با آدرس SSH کلون کن. کلید خصوصی سرور را هیچ‌جا نفرست.

## ۳) فایل env ریشه (تنظیمات compose)

```bash
cp .env.example .env
nano .env
```

این‌ها را در `.env` ریشه ست کن (مقدارها نمونه‌اند، مال خودت را بگذار):

```dotenv
APP_DOMAIN=chat.example.com
DB_DATABASE=dadban
DB_USERNAME=dadban
DB_PASSWORD=یک-رمز-قوی-و-تصادفی-اینجا
```

- `APP_DOMAIN` فقط نام دامنه است، بدون `https://` و بدون اسلش.
- `DB_PASSWORD` را با `openssl rand -base64 24` بساز. رمز پیش‌فرض لوکال را روی سرور هرگز نگه ندار.
- این فایل در گیت نیست (`.gitignore` دارد) و نباید باشد.

## ۴) فایل env برنامه (rag/.env) و کلیدها

```bash
cp rag/.env.example rag/.env
nano rag/.env
```

حداقل این‌ها را ست کن:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://chat.example.com
APP_KEY=base64:اینجا-کلید-ساخته-شده-در-قدم-بعد
SESSION_SECURE_COOKIE=true

REVERB_APP_ID=8077
REVERB_APP_KEY=یک-رشته-تصادفی
REVERB_APP_SECRET=یک-رشته-تصادفی-دیگر
```

کلیدها را روی خود سرور بساز و مستقیم در فایل بگذار، نه در چت و نه در گیت:

```bash
# APP_KEY (خروجی را با پیشوند base64: در rag/.env بگذار)
echo "base64:$(openssl rand -base64 32)"
# کلید و سکرت Reverb
openssl rand -hex 16
openssl rand -hex 32
```

نکتهٔ مهم: `APP_KEY` باید قبل از اولین بالا آمدن ست شده باشد و بعداً عوض نشود. اگر خالی بماند، هر کانتینر برای خودش کلید می‌سازد و سشن و دادهٔ رمزنگاری‌شده (از جمله کلیدهای ذخیره‌شده در پنل) بین سرویس‌ها به هم می‌ریزد. عوض کردن `APP_KEY` بعد از شروع کار یعنی از دست رفتن دسترسی به هر چیزی که با آن رمز شده؛ پس یک نسخه از `rag/.env` را در جای امن بیرون سرور (مثلاً مدیر رمز) نگه دار.

کلید سرویس‌های مدل و کانال‌ها هم فقط همین‌جا یا در پنل (رمزنگاری‌شده) قرار می‌گیرند؛ هر کدام را که استفاده می‌کنی پر کن و بقیه را خالی بگذار: `AVALAI_API_KEY`، `OPENAI_API_KEY`، `OPENWEBUI_URL` و `OPENWEBUI_API_KEY`، `DIFY_URL` و `DIFY_API_KEY` و توکن کانال‌ها (تلگرام، بله، واتس‌اپ و…) و `VAJLABS_API_KEY` اگر STT ابری می‌خواهی. کلید را هرگز در کد، گیت یا پیام نفرست.

دسترسی فایل‌ها را محدود کن:

```bash
chmod 600 .env rag/.env
```

## ۵) بیلد ایمیج و بالا آوردن

بیلد فرانت (Vite) داخل داکرفایل انجام می‌شود؛ روی سرور نه Node لازم است نه npm. یک دستور همه‌چیز را می‌سازد و بالا می‌آورد:

```bash
cd /opt/dadban
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.prod.yml ps
```

سرویس‌های app و queue و reverb و scheduler و db و redis و caddy باید `running` و db و redis و queue و reverb و scheduler باید `(healthy)` باشند. اولین بیلد به خاطر دانلود پکیج‌ها طول می‌کشد؛ بیلدهای بعدی با کش دانلود سریع‌ترند (`DADBAN_BUILD_CACHE=0` در `.env` ریشه کش را خاموش می‌کند، معمولاً لازم نیست).

اگر سرویسی بالا نیامد، لاگش را ببین (قدم ۱۱) و اول همان را درست کن؛ قدم‌های بعد روی سرویس سالم حساب می‌کنند.

## ۶) مایگریشن، استوریج و لینک فایل‌ها

سرویس app هنگام بالا آمدن خودش `migrate --force` می‌زند. برای اطمینان و ساخت لینک عمومی فایل‌های آپلودی:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan migrate --force
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan storage:link
```

- آپلودها و فایل‌های منابع دانش در ولوم `dadban-storage` می‌مانند، نه در کد. با بیلد و آپدیت از بین نمی‌روند.
- اگر `storage:link` گفت لینک از قبل هست، مشکلی نیست.

## ۷) ساخت ادمین

سیدر نمونهٔ چرخ خیاطی (`SewingMachineDemoSeeder`) فقط برای دمو است؛ روی سرور واقعی اگر دادهٔ واقعی می‌آید، نمونه‌ها را سید نکن یا بعداً از پنل حذفشان کن تا ربات از دادهٔ نمونه جواب ندهد.


```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan legal:admin you@example.com
```

رمز را همان‌جا تعاملی می‌پرسد (حداقل ۱۲ کاراکتر)؛ در دستور و تاریخچهٔ ترمینال نمی‌نویسیمش. بعد در مرورگر `https://chat.example.com/admin` را باز کن و وارد شو.

بعد از ورود، از بخش تیم برای هر نفر حساب جدا بساز و سطح دسترسی‌اش را مشخص کن؛ رمز حساب ادمین را با کسی شریک نشو. این ریپو پلاگین Shield و نوتیف مرورگر VAPID ندارد؛ نوتیف اپراتور با صدا و نشان تب و چت لحظه‌ای داخل پنل کار می‌کند و قدم اضافه‌ای نمی‌خواهد.

## ۸) چک نهایی راه‌اندازی

به ترتیب این‌ها را تست کن و هر کدام را تیک بزن:

1. `https://chat.example.com` باز می‌شود و قفل HTTPS دارد (بدون هشدار گواهی).
2. `https://chat.example.com/up` پاسخ سالم می‌دهد.
3. ورود به پنل `/admin` کار می‌کند.
4. ویجت چت روی لندینگ باز می‌شود و وضعیتش «متصل» است (یعنی WebSocket از مسیر `/app/*` به Reverb می‌رسد).
5. یک پیام تستی بفرست؛ پاسخ ربات می‌آید (یعنی queue و کلید مدل درست‌اند).
6. دکمهٔ پشتیبان انسانی را بزن؛ گفتگو در صندوق پنل دیده می‌شود و پاسخ اپراتور لحظه‌ای به ویجت می‌رسد.
7. یک فایل یا عکس در منابع دانش آپلود کن و باز شدنش را ببین (یعنی استوریج و لینک درست‌اند).
8. خروجی این دستور سالم است:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan dadban:health
```

اگر ویجت «اتصال…» ماند، اول لاگ reverb و caddy را ببین (قدم ۱۱) و مطمئن شو `APP_DOMAIN` در `.env` ریشه دقیقاً همان دامنه‌ای است که در مرورگر باز می‌کنی.

## ۹) سرویس‌های دائمی: queue و scheduler و Reverb

هر سه سرویس جدا و دائمی‌اند و با `restart: unless-stopped` بعد از ریبوت سرور خودشان بالا می‌آیند؛ لازم نیست دستی روشنشان کنی. نقش هر کدام:

- **queue**: ایندکس منابع دانش، پاسخ ربات و نوتیف‌ها. اگر خاموش باشد پیام‌ها بی‌پاسخ می‌مانند و ایندکس جلو نمی‌رود.
- **scheduler**: بکاپ روزانهٔ دیتابیس (۰۳:۳۰)، چک سلامت هر ۵ دقیقه و همگام‌سازی ساعتی منابع. اگر خاموش باشد بکاپ خودکار گرفته نمی‌شود.
- **reverb**: چت لحظه‌ای ویجت و صندوق پنل. اگر خاموش باشد چت با پولینگ ادامه می‌دهد ولی لحظه‌ای نیست.

وضعیت و ری‌استارت تکی:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml ps
docker compose -f docker-compose.yml -f docker-compose.prod.yml restart queue
```

## ۱۰) بکاپ و ریستور

دو چیز باید بکاپ داشته باشد: دیتابیس (ولوم `dadban-pgdata`) و آپلودها (ولوم `dadban-storage`). بکاپی که فقط روی همان سرور باشد بکاپ نیست؛ نسخه را بیرون سرور هم نگه دار.

بکاپ دستی دیتابیس و آپلودها:

```bash
cd /opt/dadban
mkdir -p /opt/backups
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -T db pg_dump -U dadban dadban | gzip > /opt/backups/db-$(date +%F-%H%M).sql.gz
docker run --rm -v dadban_dadban-storage:/data:ro -v /opt/backups:/backup alpine tar czf /backup/storage-$(date +%F-%H%M).tar.gz -C /data .
ls -lh /opt/backups
```

نام دقیق ولوم را با `docker volume ls` ببین؛ پیشوندش نام پوشهٔ پروژه است. بکاپ خودکار روزانهٔ scheduler هم داخل ولوم استوریج در `storage/app/backups` می‌نشیند، ولی جای بکاپ بیرونی را نمی‌گیرد.

بکاپ را با cron روزانه بگیر و به بیرون سرور بفرست (مثلاً با `rsync` یا `scp` به یک سرور دیگر یا فضای ابری). هفته‌ای یک بار هم ریستور را روی یک محیط تستی امتحان کن؛ بکاپ تست‌نشده قابل اعتماد نیست.

ریستور (روی سرور تازه یا بعد از خرابی):

```bash
cd /opt/dadban
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d db redis
gunzip -c /opt/backups/db-YYYY-MM-DD-HHMM.sql.gz | docker compose -f docker-compose.yml -f docker-compose.prod.yml exec -T db psql -U dadban dadban
docker run --rm -v dadban_dadban-storage:/data -v /opt/backups:/backup alpine tar xzf /backup/storage-YYYY-MM-DD-HHMM.tar.gz -C /data
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan migrate --force
```

قبل از ریستور روی سروری که داده دارد، از وضعیت فعلی هم بکاپ بگیر تا راه برگشت داشته باشی. `rag/.env` سرور قبلی را هم لازم داری، وگرنه کلیدهای رمزنگاری‌شدهٔ پنل خوانده نمی‌شوند.

هشدار همیشگی: روی سرور هیچ‌وقت `docker compose down -v` و `docker volume prune` نزن؛ ولوم دیتابیس و آپلودها پاک می‌شود و برگشتی ندارد.

## ۱۱) لاگ و عیب‌یابی

```bash
cd /opt/dadban
# وضعیت و سلامت همهٔ سرویس‌ها
docker compose -f docker-compose.yml -f docker-compose.prod.yml ps
# لاگ زندهٔ یک سرویس (app, queue, reverb, scheduler, caddy, db)
docker compose -f docker-compose.yml -f docker-compose.prod.yml logs -f --tail=100 app
# لاگ برنامه داخل کانتینر
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app tail -n 100 storage/logs/laravel-$(date +%F).log
# چک سلامت داخلی
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan dadban:health
# فضای دیسک و حجم داکر
df -h
docker system df
```

مشکل‌های رایج:

| نشانه | علت محتمل و راه‌حل |
| --- | --- |
| گواهی HTTPS صادر نمی‌شود | رکورد A دامنه به IP سرور نمی‌رسد یا پورت 80/443 بسته است؛ لاگ caddy را ببین |
| ویجت روی «اتصال…» می‌ماند | reverb بالا نیست یا `APP_DOMAIN` با دامنهٔ واقعی یکی نیست؛ لاگ reverb و caddy |
| پیام بی‌پاسخ می‌ماند | queue خاموش است یا کلید مدل در پنل/`.env` نیست؛ لاگ queue |
| خطای Vite manifest | ایمیج قدیمی است؛ با `--build` دوباره بالا بیاور |
| `Nothing to migrate` ولی جدول نیست | دیتابیس از ولوم دیگری آمده؛ `docker volume ls` و نام پروژه را چک کن |
| آپلود فایل خطا می‌دهد | `storage:link` نزده‌ای یا دیسک پر است؛ قدم ۶ و `df -h` |
| بعد از تغییر `.env` اثری نیست | سرویس‌ها را ری‌استارت کن: `docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d` |

## ۱۲) امنیت و فایروال

- فایروال: فقط 22 (SSH)، 80 و 443 باز باشند.

```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
sudo ufw status
```

- ورود SSH فقط با کلید؛ ورود root و ورود با رمز را در `/etc/ssh/sshd_config` ببند (`PermitRootLogin no` و `PasswordAuthentication no`) و بعد `sudo systemctl restart ssh`. قبلش مطمئن شو با کلید وارد می‌شوی تا خودت را بیرون نیندازی.
- آپدیت امنیتی سیستم‌عامل را منظم بزن: `sudo apt update && sudo apt upgrade -y`.
- `APP_DEBUG=false` بماند؛ صفحهٔ خطای دیباگ روی اینترنت یعنی لو رفتن تنظیمات و مسیرها.
- رمز ادمین قوی و یکتا باشد و حساب ادمین را با کسی شریک نشو؛ برای هر نفر حساب جدا با نقش خودش بساز.
- کلیدها فقط در `.env` روی سرور یا پنل رمزنگاری‌شده‌اند؛ در گیت، چت، ایمیل و اسکرین‌شات نه. اگر کلیدی لو رفت، همان روز در پنل ارائه‌دهنده عوضش کن.
- پورت‌های دیتابیس و redis و app و reverb در فایل تولید فقط روی `127.0.0.1` هستند؛ این را تغییر نده و برای تست هم موقت بازشان نکن.

## ۱۳) آپدیت نسخهٔ جدید

```bash
cd /opt/dadban
# اول بکاپ (قدم ۱۰)، بعد آپدیت
git pull
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan migrate --force
docker compose -f docker-compose.yml -f docker-compose.prod.yml ps
```

بعد چک‌های قدم ۸ را سریع دوباره برو. تغییر کد PHP/Blade و استایل روی سرور با همین بیلد ایمیج اعمال می‌شود؛ روی سرور فایل را دستی ویرایش نکن، تغییر را در گیت بزن و pull کن تا سرور و ریپو از هم جدا نشوند.

## ۱۴) برگشت به نسخهٔ قبل (rollback)

```bash
cd /opt/dadban
git log --oneline -5
git checkout <هش-کمیتی-که-سالم-بود>
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

- اگر نسخهٔ جدید مایگریشن زده و داده را عوض کرده، برگشت کد به‌تنهایی کافی نیست؛ دیتابیس را از بکاپ قبل از آپدیت ریستور کن (قدم ۱۰). برای همین بکاپ قبل از هر آپدیت اجباری است.
- بعد از رفع مشکل، با `git checkout main && git pull` به مسیر اصلی برگرد.

## ۱۵) چک‌لیست خلاصه

- [ ] دامنه به IP سرور اشاره می‌کند و پورت 80/443 باز است
- [ ] Docker و Compose جدید نصب است
- [ ] کلون در `/opt/dadban` انجام شد
- [ ] `.env` ریشه: `APP_DOMAIN` و رمز قوی دیتابیس
- [ ] `rag/.env`: تولید، دیباگ خاموش، `APP_KEY` و کلیدهای Reverb و مدل، دسترسی 600
- [ ] بالا آمدن با `docker-compose.prod.yml` و سالم بودن همهٔ سرویس‌ها
- [ ] مایگریشن و `storage:link`
- [ ] ادمین ساخته شد
- [ ] چک‌های قدم ۸ همه تیک خورد
- [ ] بکاپ گرفته و بیرون سرور فرستاده شد و ریستور تست شد
- [ ] فایروال و SSH قفل شد
