<?php

use App\Models\LegalSetting;
use Illuminate\Contracts\Console\Kernel;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== '/tmp/preview.sqlite') {
    throw new RuntimeException('An isolated demo database is required.');
}
$bot = LegalSetting::findOrFail(1);
$bot->update([
    'name' => 'دادبان | دفتر نمونه',
    'enabled' => true, 'provider' => 'avalai', 'model' => 'gpt-4o-mini', 'stream' => true,
    'embedding_model' => null, 'dadras' => false,
    'instructions' => 'فقط بر اساس راهنمای دفتر فرضی پاسخ بده. این دمو مشاوره حقوقی نیست. برای موارد نامشخص حدس نزن.',
    'welcome' => 'سلام! این نسخهٔ آزمایشی دفتر فرضی دادبان است. بپرسید «ساعت کاری دفتر چیه؟» یا با پیام صوتی درباره مدارک اجاره سؤال کنید. اطلاعات شخصی نفرستید. پشتیبان زنده در این نسخه فعال نیست.',
]);
foreach (require __DIR__.'/samples.php' as $title => $body) {
    $bot->sources()->updateOrCreate(['title' => $title], ['body' => $body, 'url' => '', 'active' => true]);
}
