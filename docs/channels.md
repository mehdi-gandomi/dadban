# کانال‌های دادبان

همهٔ کانال‌ها به یک صندوق و یک تاریخچه می‌رسند: `POST /api/channels/{channel}/{bot}`

| کانال | توکن در `.env` | نکته |
|---|---|---|
| تلگرام | `TELEGRAM_BOT_TOKEN` | webhook را روی آدرس بالا تنظیم کنید |
| بله | `BALE_BOT_TOKEN` | Bot API مشابه تلگرام |
| ایتا | `EITAA_BOT_TOKEN` | از ایتایار |
| روبیکا | `RUBIKA_BOT_TOKEN` | Bot API روبیکا v3 |
| واتساپ | `WHATSAPP_TOKEN` + `WHATSAPP_PHONE_ID` | Meta Graph API، نیازمند تأیید متا |
| اینستاگرام | `INSTAGRAM_TOKEN` | Meta Graph API، نیازمند تأیید متا |
| ایمیل | `SUPPORT_EMAIL_TOKEN` | ورودی ایمیل از سرویس inbound به همین webhook |

برای هر کانال `*_WEBHOOK_SECRET` بگذارید تا webhook جعلی رد شود. توکن‌ها فقط در `.env` سرور.
هویت مشتری در کانال‌ها با `customer_identities` یکپارچه می‌شود؛ اتصال هویت دوم با `linkIdentity`.
ویجت وب نسخهٔ ۲ همان ویجت فعلی با تاریخچه، بازخورد و تحویل انسانی است؛ اسکریپت embed بدون تغییر کار می‌کند.
