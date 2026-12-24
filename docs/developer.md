# مستندات توسعه‌دهنده دادبان

## APIها
- ویجت: `GET/POST /api/widget/{bot}` با توکن بازدیدکنندهٔ ۶۴ کاراکتری هگز؛ بازخورد `/feedback` و رضایت `/csat`.
- کانال‌ها: `POST /api/channels/{channel}/{bot}` با هدر `X-Webhook-Secret`.
- صدا: `POST /api/voice/{bot}/answer` و `/handoff` با `Authorization: Bearer VOICE_GATEWAY_KEY`.
- صندوق: `/admin/workspace`، تریاژ `/admin/desk/{chat}/triage`، دستیار `/admin/desk/{chat}/copilot`، تحلیل `/admin/analytics`.

## اتصال‌دهنده‌ها
قرارداد یکسان: خواندنی‌ها بدون تأیید، نوشتنی‌ها فقط با پیشنهاد + تأیید صریح مشتری + کلید idempotency (`ActionService`).
اتصال موجود: ووکامرس (وضعیت سفارش و موجودی، فقط HTTPS و کلید در `.env`).
بازارچهٔ اتصال‌ها: هر اتصال جدید باید تست mock، مستندات راه‌اندازی و قوانین ارجاع داشته باشد.

## انتشار
قبل از هر انتشار: `php artisan dadban:evaluate` و گزارش نرخ پاسخ مستند، ارجاع درست و هزینه؛ CI باید سبز باشد.
