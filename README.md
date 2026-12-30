# دادبان | Dadban

دستیار حقوقی فارسی با پاسخ‌گویی مبتنی بر منابع (RAG)، ویجت چت قابل نصب روی سایت و امکان تحویل گفتگو به پشتیبان انسانی.

> پاسخ‌های دادبان برای اطلاع‌رسانی است و جایگزین مشاورهٔ حقوقی وکیل نیست.

## قابلیت‌ها

- ویجت چت قابل جاسازی در سایت‌های دیگر، با محدودیت دامنه‌های مجاز و محدودیت نرخ درخواست
- چند ربات مستقل، هرکدام با نام، رنگ، پیام خوش‌آمد، دستورالعمل و مدل جداگانه
- انتخاب موتور پاسخ برای هر ربات: Native، Open WebUI یا Dify
- انتخاب ارائه‌دهندهٔ مدل: AvalAI، OpenAI، سرویس‌های OpenAI-compatible، Open WebUI و Dify
- مدیریت منابع دانشی هر ربات، قطعه‌بندی سند، بردارسازی (Embedding) و جست‌وجوی ترکیبی متنی و برداری
- جست‌وجوی منابع حقوقی و پاسخ با استناد به متن منبع
- تحویل گفتگو به پشتیبان انسانی و پاسخ‌گویی زنده از پنل، با WebSocket
- پردازش پاسخ در صف (Queue) و امکان فعال/غیرفعال کردن پاسخ جریانی (Stream)
- ابزار جست‌وجوی LightRAG برای Open WebUI از طریق OpenAPI Tool Server

## معماری

```text
Chat Widget
     │
Laravel + Filament
     │
انتخاب موتور پاسخ
┌────┼────────┐
Native  OpenWebUI  Dify
└────┼────────┘
     │
LLM Provider
AvalAI / OpenAI / Local
     │
Tools
┌────┼──────────┐
LightRAG  Dadras  Business API
```

## ساختار مخزن

| مسیر | توضیح |
| --- | --- |
| `rag/` | برنامهٔ اصلی: Laravel 13، PHP 8.4، Filament 5، Laravel Reverb، Vite و Tailwind CSS |
| `webui/` | ابزار اتصال LightRAG به Open WebUI با Python و FastAPI |
| `docs/` | تحقیق ابزارها و مدل‌ها، معماری، تلفن فارسی و Issabel، برنامهٔ تحویل و دادهٔ نمونهٔ تست |

## پیش‌نیازها

- PHP 8.4 و Composer
- Node.js و npm
- Python 3.12 برای Open WebUI و ابزار LightRAG

## اجرای سریع (لوکال و داکر)

- ویندوز بدون داکر: `powershell -ExecutionPolicy Bypass -File .\run-dadban.ps1`
- با داکر: `docker compose up --build` و بعد `http://localhost:8077` (دیتابیس PostgreSQL + pgvector برای embedding؛ جزئیات در `docs/local-run.md`)
- شروع با AvalAI، حالت کانال‌ها روی لوکال و سرور، و مسیر HTTPS: [docs/local-run.md](docs/local-run.md)

## راه‌اندازی توسعه

```powershell
cd rag
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

کلید ارائه‌دهنده‌ای را که استفاده می‌کنید در `rag/.env` قرار دهید. نام متغیرهای موجود در `.env.example` آمده است؛ از جمله `AVALAI_API_KEY`، `OPENAI_API_KEY`، `OPENWEBUI_URL`، `OPENWEBUI_API_KEY`، `DIFY_URL` و `DIFY_API_KEY`. کلیدها را در Git ثبت نکنید.

برای اجرای هم‌زمان وب‌سرور، WebSocket و صف در ویندوز:

```powershell
rag\chat-dev.cmd
```

سرویس‌های محلی پیش‌فرض:

| سرویس | آدرس |
| --- | --- |
| لندینگ دادبان | `http://localhost:8077` |
| پنل مدیریت | از مسیر لندینگ، بخش مدیریت ربات‌ها |
| Open WebUI | `http://localhost:3090` |
| Laravel Reverb | `127.0.0.1:8087` |
| ابزار اتصال LightRAG | `http://127.0.0.1:3091` |

اجرای مجدد Open WebUI و ابزار LightRAG:

```powershell
webui\start.cmd
webui\tool.cmd
```

در اولین ورود به Open WebUI باید حساب مدیر محلی ساخته شود.

## تست

```powershell
cd rag
php artisan test
```

تست‌ها با Pest نوشته شده‌اند و مواردی مانند ایزوله بودن گفتگوی بازدیدکننده‌ها، بی‌اثر شدن پاسخ دیرهنگام ربات پس از تحویل به انسان، محدودیت دامنهٔ ویجت و ارسال نشدن کلید روی اتصال ناامن را پوشش می‌دهند.

## مستندات

- [تصمیم‌های شروع و محدودهٔ محصول](docs/README.md)
- [بررسی ابزارها، مدل‌ها و GitHub](docs/research.md)
- [معماری، چت زنده و قراردادهای فنی](docs/architecture.md)
- [اتصال پنل دادبان به Open WebUI — راهنمای کامل](docs/openwebui-connection-fa.md)
- [تلفن فارسی و اتصال Issabel](docs/voice.md)
- [نقشهٔ تحویل، هزینه و معیار انتشار](docs/delivery.md)
- [دادهٔ نمونه برای تست پذیرش](docs/cases.csv)

## وضعیت پروژه

نسخهٔ فعلی برای توسعه و آزمایش محلی است. اتصال مدل واقعی و Embedding خارجی به پیکربندی ارائه‌دهنده نیاز دارد. موتور LightRAG و ساخت گراف دانش مرحلهٔ بعدی است؛ رابط اتصال آن به Open WebUI آماده است. برنامهٔ بلندمدت در مستندات، توسعهٔ دادبان به سامانهٔ پشتیبانی فارسی چندمستأجری با کانال تلفنی است.

## تغییر استایل و جاوااسکریپت (بدون بیلد مجدد ایمیج)

در حالت dev سرویس `vite` با HMR روی سورس بایندشده کار می‌کند؛ تغییر CSS/JS لحظه‌ای اعمال می‌شود. پورت Vite: 5173 (با `VITE_FORWARD_PORT` قابل تغییر).

بیلد نهایی فرانت و ساخت manifest با یک دستور از ریشهٔ پروژه:

```powershell
.\build-front.ps1
```

یا معادلش:

```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml run --rm --no-deps vite sh docker/vite-build.sh
```
