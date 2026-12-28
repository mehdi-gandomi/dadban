# برنامهٔ تحویل دادبان و مقایسه با موچت

مبنای بررسی شاخهٔ محلی در 4f903ef، صفحهٔ عمومی روی 8077، هشت بخش پنل آزمایشی موچت و فهرست مستندات عمومی است. مشاهدهٔ دکمه، اجرای واقعی اتصال یا آزمون طرح پولی را ثابت نمی‌کند. موارد «به‌زودی» تعهد سرویس فعال نیستند. [بررسی قبلی](muchat-roadmap.md) جزئیات طراحی را دارد. تیک‌های قبلی برای تأیید عملیاتی کافی نیستند.

## تصمیم محصول

دادبان یک پلتفرم پشتیبانی عمومی است. حقوقی اولین نمونهٔ کاربرد است. در آزمون فروشگاه، نام و دستور و منبع و پاسخ باید متعلق به همان فروشگاه باشند. برای محصول عمومی موفقیت را با درصد حل بدون بازگشت، زمان اولین پاسخ انسانی، رضایت و تعداد پاسخ‌های بی‌منبع می‌سنجیم. در نمونهٔ حقوقی، صحت استناد و خودداری از پاسخ نامطمئن نیز معیار انتشار است. فهرست قابلیت‌ها فقط برای پوشش بررسی است. برای ورود هر قابلیت به محصول باید مسئلهٔ مشخص، مالک داده، حالت خطا و آزمون پذیرش وجود داشته باشد.

### مسیرهای قابل آزمایش

- ساخت ربات از ویزارد، افزودن منابع، آزمون داخلی و سپس آزمون با مدل. آزمایش خارجی ممکن است اعتبار مصرف کند. تنظیم دما اختیاری است و در Dify به تنظیمات خود برنامه وابسته است. فعال‌سازی جست‌وجوی دادرس انتخابی است و ربات تازه به صورت پیش‌فرض از آن استفاده نمی‌کند.
- از صفحهٔ انتشار اسکریپت نصب را کپی کنید. پس از بارگذاری اسکریپت، توابع `window.Dadban.open()`، `close()` و `toggle()` در دسترس‌اند. `on('open', handler)` تابع لغو اشتراک برمی‌گرداند. رویدادهای open، close و ready متن گفتگو یا شناسهٔ کاربر را منتشر نمی‌کنند. متغیر سراسری مربوط به آخرین اسکریپت بارگذاری‌شده است.
- در صندوق، پشتیبان برای ارجاع خودکار آمادگی خود را اعلام می‌کند. پنل فعال هر دقیقه حضور را تمدید می‌کند. پس از ۱۵۰ ثانیه بدون تمدید، ارجاع جدید به آن پشتیبان متوقف می‌شود. پیام‌ها از سوکت می‌رسند. در نبود پشتیبان، گفتگو در صف می‌ماند. برای رسیدگی دستی می‌توان آن را برداشت، اولویت داد، پاسخ فرستاد یا به ربات برگرداند. یادداشت فقط در پنل است.
- در وضعیت حل‌شده، کاربر می‌تواند از ۱ تا ۵ امتیاز بدهد. در ویجت، پیام بعدی همان کاربر در همان گفتگو، آن را باز می‌کند و امتیاز چرخهٔ قبلی پاک می‌شود. اگر گفتگو در اختیار پشتیبان بوده، با مهلت تازهٔ ۱۵ دقیقه‌ای به صف ارجاع می‌رود و دوباره با توجه به حضور و ظرفیت توزیع می‌شود. در پیام‌رسان‌ها بعد از حل، پیام بعدی گفتگوی جدیدی می‌سازد. فعلاً تاریخچهٔ مستقل امتیاز هر چرخه نداریم.
- صندوق در هر صفحه ۵۰ گفتگو نشان می‌دهد. با تغییر جست‌وجو، ربات یا فیلتر، فهرست از صفحهٔ اول شروع می‌شود. هر نفر می‌تواند یک ترکیب از وضعیت، اولویت، کانال و ترتیب را برای هر ربات ذخیره کند. متن جست‌وجو و گفتگوی انتخابی ذخیره نمی‌شوند.
- در گزارش‌ها بازهٔ ۷، ۳۰ یا ۹۰ روزه و CSV در دسترس است. زمان‌بند شنبه ساعت ۸ به وقت برنامه تازه‌ترین گزارش هفتگی فعال هر سازمان را در دیسک خصوصی می‌نویسد. از صفحهٔ گزارش می‌توان JSON را دانلود کرد. ارسال ایمیل انجام نمی‌شود.
- مدیریت زیرساخت، صف، ابزارهای MCP و سرویس‌ها به مالک سازمان اولیهٔ نصب اختصاص دارد. مدیر فاقد عضویت بعدی فضای مستقل می‌گیرد. برای تشکیل تیم، پشتیبان‌ها باید به‌صراحت عضو سازمان همان ربات باشند. این رفتار جایگزین مدیریت دعوت اعضا و نقش‌ها در محصول نهایی نیست.

### وضعیت اجرای مرحلهٔ دوم

|نیاز | پیاده‌سازی قابل آزمون | دامنهٔ باقیمانده |
|---|---|---|
| فضای مشتری و اعضا | انتخاب فضای کاری، قالب اولیه، ساخت و لغو دعوت حساب تازه و فعال، محدودیت نقش، بازگرداندن گفتگوی عضو حذف‌شده به صف | اتصال ایمیل سازمانی و سنجش بار |
| پشتیبانی هم‌زمان | سوکت، اولویت، فیلتر کانال و ترتیب، نمای پیش‌فرض هر عضو برای هر ربات، ارسال با Ctrl یا ⌘ و Enter، قفل مالکیت، تشخیص درخواست مثبت و منفی، جلوگیری از تکرار متن | چند نمای نام‌دار و ماکروهای چندمرحله‌ای |
| حساب فروشگاه | بلیت یک‌بارمصرف سرور، نشست کوتاه، پنج سفارش آخر یا جست‌وجوی شماره با بررسی مالک، خروج | آزمایش فروشگاه واقعی و اتصال به سیستم‌های سفارش دیگر |
| انتشار | رمز وب‌هوک، تفکیک حساب مشتری هر سازمان، حذف رویداد تکراری، تحویل پاسخ ربات و پشتیبان از صف، نشان وضعیت ارسال | آزمون با حساب‌های واقعی، پیوست‌ها، تأیید امضای سرویس‌های مختلف در واسط |
| کیفیت دانش | فیلتر نسخه، کد خطا و شماره ماده، نمایه‌سازی تغییرات وردپرس، آزمایش آفلاین و با مدل | ارزیابی جواب‌های واقعی با مجموعهٔ مرجع، مقایسهٔ مدل‌ها، خزش کنترل‌شدهٔ وب |
| مصرف | نمایش سهمیه و هدایت درخواست‌های تازهٔ مازاد به صف انسانی، گزارش خصوصی هر فضای کاری | اتصال به درگاه پرداخت و چرخهٔ واقعی تمدید |
| تلفن | تست محلی درگاه صوتی | اتصال به داخلی آزمایشی و اندازه‌گیری تماس فارسی با اپراتور و نویز واقعی |

[نصب و سناریوهای آزمون تیم، حساب فروشگاه و وب‌هوک](store-and-team.md)

[برنامهٔ سنجش کیفیت RAG، معیارهای انتشار و نمونه‌های مرجع](rag-evaluation.md)

### مانع‌های عرضهٔ عمومی

۱. کنترل نقش در همهٔ مسیرهای مدیریتی، سطح دسترسی سرویس‌های مشترک، سهمیه و حذف اطلاعات را پیش از پذیرش سازمان‌های بیرونی بازبینی کنید.
۲. قرارداد نشست و سفارش را با بک‌اند واقعی فروشگاه آزمایش کنید. مشتری باید با همان هویت واردشده در سایت شناخته شود. شناسهٔ مشتری را هرگز از ورودی آزاد مرورگر نگیرید.
۳. پیش از فعال‌سازی هر کانال، یک حساب آزمایشی جداگانه، credential ایمن و آزمون دریافت و ارسال واقعی لازم است. نتایج آزمایش ساختگی به معنی اتصال عملیاتی نیستند. محیط نمونهٔ موچت فقط خوانده شد.
۴. پیش از عرضه، آزمایش دو مرورگر مجزا با نقش پشتیبان و بازدیدکننده، آزمون بار، قطع اتصال، بازگردانی نسخه پشتیبان و ارزیابی انسانی نمونه جواب‌ها را ثبت کنید.

## ترتیب تحویل و آزمون پذیرش

هسته Laravel و Filament می‌ماند. Reverb برای پیام و جریان متن، صف برای مدل و نمایه‌سازی و Python برای درگاه صدا استفاده می‌شود. معیار انتخاب RAG بازیابی مادهٔ درست با نسخهٔ معتبر است. نسخهٔ داخلی را با AvalAI و یک سرویس سازگار دیگر با مجموعه سؤال یکسان مقایسه کنیم. OpenWebUI و Dify آداپتور اختیاری‌اند. برای عرضهٔ چندسازمانی Dify وضعیت مجوز کتبی باید روشن شود. LightRAG فقط پس از سنجش سؤال‌های چندسندی، هزینه و زمان پاسخ اضافه شود.

|مرحله|آنچه باید پوشش دهیم|معیار پایان|
|---|---|---|
|۰. خط مبنا|ورود، عضویت سازمان، نقش، اشتراک، جداسازی داده، آزمون محلی فارسی|اپراتور دوم نتواند دادهٔ سازمان اول را با تغییر شناسه بخواند. خطای هر مجموعه تست خروجی ناموفق بدهد|
|۱. صندوق زنده|صف، تحویل به انسان، بازگشت به ربات، یادداشت خصوصی، پاسخ آماده، قفل تخصیص و قطع و وصل|دو اپراتور همزمان مالک نشوند. با اتصال مجدد، آخرین پیام بدون تکرار برسد. یادداشت به مشتری نرسد|
|۲. گردش کار|اولویت، تگ، وضعیت، بایگانی، نماهای شخصی، جست‌وجو، ترتیب، فیلتر کانال و مسئول، میانبر، ماکرو، توزیع ظرفیت و SLA|نمای ذخیره‌شده پس از ورود بماند. گفتگو با پیام بعدی باز شود. حل‌شده در صف انتظار نیاید|
|۳. نصب|حباب و iframe، صفحهٔ مستقل، HTML، React و Next، کنترل باز و بسته شدن، رویداد، رنگ، زبان، فونت، آواتار، راست‌چین، برند و دامنه|کد نصب دوباره ویجت نسازد. پیام مبدأ دیگر رد شود. موبایل، صفحه‌کلید و قطع اتصال آزمایش شود|
|۴. ساخت و آزمایش|کارت ربات‌ها، جست‌وجوی سراسری، ساخت از سایت یا دستی، لحن، صنعت، مخاطب، متغیرها و قالب دستور، مدل خودکار، دما، پیش‌نویس، پیش‌نمایش، انتشار، محدودیت موضوع|پیش‌نویس روی چت واقعی اثر نگذارد. تغییر دامنه با هشدار همراه باشد. هزینهٔ جریان و پاسخ کامل ثبت شود|
|۵. دانش|متن، فایل، FAQ، دسته و شمارش، URL، خزش و sitemap، WordPress، میکسین، API، آموزش مجدد، پیشرفت و خطا، بازرس قطعه و اصلاح جواب|ویرایش و حذف باعث حذف بردار قدیمی شود. بازیابی با ماده، نشانی، تاریخ و وضعیت اعتبار سنجیده شود. سؤال خارج از منبع به حدس منجر نشود|
|۶. مخاطب و اکشن|هویت امضاشده، مشخصات سفارشی، تاریخچه، فرم شرطی، لید، رضایت، درخواست انسان، ابزار API با جمع‌آوری ورودی ناقص، جست‌وجوی محصول و رهگیری WooCommerce|سفارش فقط با مالکیت تأییدشده نمایش داده شود. اجرای مجدد اکشن اثر تکراری نداشته باشد. کلید وارد مرورگر نشود|
|۷. کانال‌ها|وب، لینک، افزونه فروشگاه، تلگرام، بله، ایتا، روبیکا، واتساپ، اینستاگرام، ایمیل، مستندات نصب و وضعیت اتصال|برای هر کانال دریافت، پاسخ انسان، فایل، تکرار webhook و خطای ارسال با حساب تست بررسی شود|
|۸. گزارش‌ها|بازه، موضوع، CSAT، بازگشت، حل خودکار، تفکیک کانال و کشور، فراخوانی ابزار، شکاف دانش، مصرف، خروجی مکالمه و زمان‌بندی|دادهٔ دو سازمان و تاریخ خارج بازه با اعداد دستی مقایسه شود. خروجی فاقد اطلاعات سازمان دیگر باشد|
|۹. توسعه‌دهنده|API نسخه‌دار، احراز، سلامت، صفحه‌بندی، خطا، چت عادی و stream، export، پروکسی راهنما، اعلان ایمیل و پیام‌رسان|نمونهٔ درخواست موفق، توکن باطل، محدودیت نرخ و قطع stream آزمون شود|
|۱۰. عرضه|اعضا و نقش‌ها، امنیت حساب، سهمیه و صورتحساب، ارتقا، دسترسی پلن، پشتیبان‌گیری و بازیابی، هشدار خرابی و حذف داده|پایلوت با شش پشتیبان، سنجش زمان اولین پاسخ، حل واقعی و ارجاع اشتباه پیش از کاهش پوشش انسانی|
|۱۱. تلفن پس از چت|Issabel/Asterisk، تشخیص پایان صحبت، قطع پخش با صحبت کاربر، STT و TTS فارسی، تأیید عدد، انتقال با خلاصه|روی تماس واقعی ۸ کیلوهرتز، تأخیر پایان گفتار تا اولین صدا در صدک‌های ۵۰ و ۹۵، خطای اعداد، نویز و انتقال به داخلی ثبت شود|

## شواهد و محدودیت بررسی

در پنل، آزمایشگاه و پیش‌نمایش، صندوق و فیلتر، کارت‌های انتشار، هفت نوع ورودی دانش، قالب‌های اکشن، ستون‌های مخاطب، شاخص‌های گزارش و تنظیمات عمومی دیده شدند. پیام، سفارش، تغییر اشتراک و اتصال خارجی اجرا نشد. در لندینگ دادبان دکمهٔ شروع، نمونهٔ استناد، سؤالات نمونه، کانال‌ها و لینک پنل دیده شدند. پنل محلی به ورود نیاز داشت.

الگوهای مکمل برای [تخصیص و رسیدگی تیمی در Chatwoot](https://www.chatwoot.com/hc/user-guide/articles/1677229173-lesson-1-your-first-chatwoot-conversation)، [اصلاح پاسخ در Intercom](https://www.intercom.com/help/en/articles/11390088-optimize-fin-instantly-with-the-help-of-ai) و [آزمون بازیابی Dify](https://docs.dify.ai/en/cloud/use-dify/knowledge/test-retrieval) در مراحل ۱، ۵ و ۸ لحاظ شده‌اند.

## فهرست کنترل مستندات موچت

این فهرست از نقشهٔ سایت استخراج شده است. هر نشانی مرجع مقایسه است و به معنی پیاده‌سازی یا تأیید همهٔ رفتارهای آن نیست.

1. [docs/developer-guide/api-integration](https://mu.chat/docs/developer-guide/api-integration)
2. [docs/developer-guide/help-page-proxy](https://mu.chat/docs/developer-guide/help-page-proxy)
3. [docs/developer-guide](https://mu.chat/docs/developer-guide)
4. [docs/developer-guide/website-integration/chat-bubble](https://mu.chat/docs/developer-guide/website-integration/chat-bubble)
5. [docs/developer-guide/website-integration/chat-interface-control](https://mu.chat/docs/developer-guide/website-integration/chat-interface-control)
6. [docs/developer-guide/website-integration/chatbot-event-listeners](https://mu.chat/docs/developer-guide/website-integration/chatbot-event-listeners)
7. [docs/developer-guide/website-integration/identity-verification](https://mu.chat/docs/developer-guide/website-integration/identity-verification)
8. [docs/developer-guide/website-integration/iframe](https://mu.chat/docs/developer-guide/website-integration/iframe)
9. [docs/developer-guide/website-integration/overview](https://mu.chat/docs/developer-guide/website-integration/overview)
10. [docs/developer-guide/data-sources/api](https://mu.chat/docs/developer-guide/data-sources/api)
11. [docs/api-reference](https://mu.chat/docs/api-reference)
12. [docs/api-reference/v2/authentication](https://mu.chat/docs/api-reference/v2/authentication)
13. [docs/api-reference/v2/chat](https://mu.chat/docs/api-reference/v2/chat)
14. [docs/api-reference/v2/error-handling](https://mu.chat/docs/api-reference/v2/error-handling)
15. [docs/api-reference/v2/health](https://mu.chat/docs/api-reference/v2/health)
16. [docs/api-reference/v2/overview](https://mu.chat/docs/api-reference/v2/overview)
17. [docs/api-reference/v2/pagination](https://mu.chat/docs/api-reference/v2/pagination)
18. [docs/api-reference/v2/streaming](https://mu.chat/docs/api-reference/v2/streaming)
19. [docs/api-reference/v2/conversations/export-conversations](https://mu.chat/docs/api-reference/v2/conversations/export-conversations)
20. [docs/best-practices](https://mu.chat/docs/best-practices)
21. [docs/build-your-first-ai-agent](https://mu.chat/docs/build-your-first-ai-agent)
22. [docs](https://mu.chat/docs)
23. [docs/user-guides/workspace/manage](https://mu.chat/docs/user-guides/workspace/manage)
24. [docs/user-guides/workspace/settings](https://mu.chat/docs/user-guides/workspace/settings)
25. [docs/user-guides/workspace/usage](https://mu.chat/docs/user-guides/workspace/usage)
26. [docs/user-guides/chatbot/activity](https://mu.chat/docs/user-guides/chatbot/activity)
27. [docs/user-guides/chatbot/analytics](https://mu.chat/docs/user-guides/chatbot/analytics)
28. [docs/user-guides/chatbot/build](https://mu.chat/docs/user-guides/chatbot/build)
29. [docs/user-guides/chatbot/data-sources](https://mu.chat/docs/user-guides/chatbot/data-sources)
30. [docs/user-guides/chatbot/guardrails](https://mu.chat/docs/user-guides/chatbot/guardrails)
31. [docs/user-guides/chatbot/playground](https://mu.chat/docs/user-guides/chatbot/playground)
32. [docs/user-guides/chatbot/settings](https://mu.chat/docs/user-guides/chatbot/settings)
33. [docs/user-guides/chatbot/help-desk/archive](https://mu.chat/docs/user-guides/chatbot/help-desk/archive)
34. [docs/user-guides/chatbot/help-desk/assignment-algorithm](https://mu.chat/docs/user-guides/chatbot/help-desk/assignment-algorithm)
35. [docs/user-guides/chatbot/help-desk/custom-attributes](https://mu.chat/docs/user-guides/chatbot/help-desk/custom-attributes)
36. [docs/user-guides/chatbot/help-desk/filters](https://mu.chat/docs/user-guides/chatbot/help-desk/filters)
37. [docs/user-guides/chatbot/help-desk/keyboard-shortcuts](https://mu.chat/docs/user-guides/chatbot/help-desk/keyboard-shortcuts)
38. [docs/user-guides/chatbot/help-desk/macros](https://mu.chat/docs/user-guides/chatbot/help-desk/macros)
39. [docs/user-guides/chatbot/help-desk/priority](https://mu.chat/docs/user-guides/chatbot/help-desk/priority)
40. [docs/user-guides/chatbot/help-desk/replies](https://mu.chat/docs/user-guides/chatbot/help-desk/replies)
41. [docs/user-guides/chatbot/help-desk/satisfaction-surveys](https://mu.chat/docs/user-guides/chatbot/help-desk/satisfaction-surveys)
42. [docs/user-guides/chatbot/help-desk/saved-views](https://mu.chat/docs/user-guides/chatbot/help-desk/saved-views)
43. [docs/user-guides/chatbot/help-desk/tags](https://mu.chat/docs/user-guides/chatbot/help-desk/tags)
44. [docs/user-guides/chatbot/help-desk/takeover](https://mu.chat/docs/user-guides/chatbot/help-desk/takeover)
45. [docs/user-guides/chatbot/contacts/contacts-overview](https://mu.chat/docs/user-guides/chatbot/contacts/contacts-overview)
46. [docs/user-guides/chatbot/channels/api](https://mu.chat/docs/user-guides/chatbot/channels/api)
47. [docs/user-guides/chatbot/channels/bale](https://mu.chat/docs/user-guides/chatbot/channels/bale)
48. [docs/user-guides/chatbot/channels/eitaa](https://mu.chat/docs/user-guides/chatbot/channels/eitaa)
49. [docs/user-guides/chatbot/channels/iframe](https://mu.chat/docs/user-guides/chatbot/channels/iframe)
50. [docs/user-guides/chatbot/channels](https://mu.chat/docs/user-guides/chatbot/channels)
51. [docs/user-guides/chatbot/channels/instagram](https://mu.chat/docs/user-guides/chatbot/channels/instagram)
52. [docs/user-guides/chatbot/channels/rubika](https://mu.chat/docs/user-guides/chatbot/channels/rubika)
53. [docs/user-guides/chatbot/channels/standalone](https://mu.chat/docs/user-guides/chatbot/channels/standalone)
54. [docs/user-guides/chatbot/channels/telegram](https://mu.chat/docs/user-guides/chatbot/channels/telegram)
55. [docs/user-guides/chatbot/channels/whatsapp](https://mu.chat/docs/user-guides/chatbot/channels/whatsapp)
56. [docs/user-guides/chatbot/channels/widget](https://mu.chat/docs/user-guides/chatbot/channels/widget)
57. [docs/user-guides/chatbot/channels/wordpress](https://mu.chat/docs/user-guides/chatbot/channels/wordpress)
58. [docs/user-guides/chatbot/actions/actions-overview](https://mu.chat/docs/user-guides/chatbot/actions/actions-overview)
59. [docs/user-guides/chatbot/actions/collect-data](https://mu.chat/docs/user-guides/chatbot/actions/collect-data)
60. [docs/user-guides/chatbot/actions/collect-leads](https://mu.chat/docs/user-guides/chatbot/actions/collect-leads)
61. [docs/user-guides/chatbot/actions/csat](https://mu.chat/docs/user-guides/chatbot/actions/csat)
62. [docs/user-guides/chatbot/actions/custom-action](https://mu.chat/docs/user-guides/chatbot/actions/custom-action)
63. [docs/user-guides/chatbot/actions/muchat-live-chat](https://mu.chat/docs/user-guides/chatbot/actions/muchat-live-chat)
64. [docs/user-guides/chatbot/actions/woocommerce-order-tracking](https://mu.chat/docs/user-guides/chatbot/actions/woocommerce-order-tracking)
65. [docs/user-guides/account/notifications](https://mu.chat/docs/user-guides/account/notifications)
66. [docs/user-guides/account/security](https://mu.chat/docs/user-guides/account/security)
67. [docs/user-guides/account/settings](https://mu.chat/docs/user-guides/account/settings)
