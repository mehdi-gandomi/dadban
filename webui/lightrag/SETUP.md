# راه‌اندازی LightRAG برای دادبان

LightRAG موتور گراف دانش دادبان است و از طریق ابزار
`search_legal_sources` در `webui/light_tool.py` به Open WebUI وصل می‌شود.

## پیش‌نیاز

- Python 3.12
- Ollama برای Embedding محلی:

```powershell
ollama pull bge-m3
```

مدل Embedding از اول `bge-m3` انتخاب شده است (خروجی 1024 بُعدی،
کانتکست 8192 توکن). تغییر مدل Embedding بعد از ایندکس‌کردن سندها
یعنی ایندکس‌کردن دوبارهٔ همه‌چیز.

## نصب و اجرا در ویندوز

از ریشهٔ مخزن:

```powershell
webui\lightrag\install-lightrag.cmd
```

سپس `webui\lightrag\.env` را پر کنید: ارائه‌دهندهٔ LLM سازگار با
OpenAI (مثل AvalAI)، کلید خودتان و یک `LIGHTRAG_API_KEY` تصادفی و
طولانی. همان مقدار `LIGHTRAG_API_KEY` باید در محیط اجرای ابزار
اتصال هم باشد. فایل `.env` را در Git ثبت نکنید.

```powershell
webui\lightrag\start-lightrag.cmd
```

- سلامت سرویس: `http://127.0.0.1:9621/health`
- رابط وب: `http://127.0.0.1:9621/webui`
- مستندات API: `http://127.0.0.1:9621/docs`

سرور فقط روی `127.0.0.1` گوش می‌دهد.

## اتصال به Open WebUI

در Open WebUI از بخش مدیریت ابزارها، یک OpenAPI Tool Server با
آدرس ابزار اتصال اضافه کنید:

```text
http://127.0.0.1:3091
```

کلید احراز هویت همان `tool.key` موجود است. سپس ابزار
`search_legal_sources` را برای مدل فعال کنید.

## تست

یک سند حقوقی نمونه را از رابط وب LightRAG وارد کنید و بعد در
Open WebUI سؤال بپرسید؛ پاسخ باید با استناد به قطعه‌های برگشتی
از منبع باشد. برای مقایسهٔ موتورها از سؤال‌های `docs/cases.csv`
استفاده کنید و دقت استناد، سرعت و هزینه را بسنجید.
