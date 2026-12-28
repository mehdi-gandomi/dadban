<?php

use App\Jobs\IndexSource;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$data = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$slug = config('app.demo_workspace');
if (PHP_SAPI !== 'cli' || ! preg_match('/^preview-[a-f0-9]{16}$/', (string) $slug)
    || config('database.default') !== 'pgsql' || strlen($data['password']) < 24) {
    throw new RuntimeException('Invalid demo configuration.');
}
DB::transaction(function () use ($data, $slug) {
    $email = $slug.'@example.test';
    $existing = Organization::where('slug', $slug)->first();
    if ($existing) {
        $user = $existing->members()->where('email', $email)->firstOrFail();
        if (! $user->canUseDemoHost() || ! Hash::check($data['password'], $user->password)) {
            throw new RuntimeException('Check the existing demo account.');
        }

        return;
    }
    $org = Organization::create(['slug' => $slug, 'name' => 'دموی مشتری', 'plan' => 'free', 'monthly_conversation_quota' => 100]);
    $admin = Organization::where('slug', 'dadban')->firstOrFail()->members()
        ->wherePivot('role', 'owner')->where('legal_admin', true)->orderBy('users.id')->firstOrFail();
    $customer = new User(['email' => $email, 'name' => 'مدیر دمو', 'password' => $data['password']]);
    $customer->legal_admin = true;
    $customer->save();
    $org->members()->attach([$admin->id, $customer->id], ['role' => 'owner']);
    $bot = $org->bots()->create([
        'name' => 'دادبان | دفتر نمونه', 'enabled' => true, 'provider' => 'avalai', 'model' => 'gpt-4o-mini',
        'stream' => true, 'embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small',
        'dadras' => false, 'show_sources' => true,
        'instructions' => 'فقط با استناد به راهنمای دفتر نمونه پاسخ بده. اگر پاسخ مشخص نیست حدس نزن.',
        'welcome' => 'سلام! دربارهٔ ساعت کاری دفتر، مدارک اجاره یا رزرو مشاوره بپرسید. در این دمو اطلاعات شخصی وارد نکنید.',
    ]);
    foreach (require __DIR__.'/samples.php' as $title => $body) {
        IndexSource::schedule($bot->sources()->create(['title' => $title, 'body' => $body, 'url' => '', 'active' => true]));
    }
});
