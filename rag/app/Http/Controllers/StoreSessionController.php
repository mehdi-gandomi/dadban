<?php

namespace App\Http\Controllers;

use App\Models\LegalSetting;
use App\Services\WooCommerceConnector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class StoreSessionController extends Controller
{
    private function store(LegalSetting $bot): array
    {
        $store = config('legal.stores.'.$bot->id);
        abort_unless($bot->enabled && is_array($store) && (int) ($store['organization_id'] ?? 0) === $bot->organization_id
            && $bot->organization_id && strlen($store['issuer_key'] ?? '') >= 32 && ! empty($store['url'])
            && ! empty($store['key']) && ! empty($store['secret']), 404);

        return $store;
    }

    private function key(LegalSetting $bot, string $type, string $token): string
    {
        $store = $this->store($bot);

        return 'store:'.$bot->id.':'.$type.':'.hash('sha256', $store['url']."\0".$store['issuer_key']."\0".$token);
    }

    private function result(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }

    // Called only by the business backend after it authenticates its own customer.
    public function ticket(Request $request, LegalSetting $bot): JsonResponse
    {
        $store = $this->store($bot);
        abort_unless(hash_equals($store['issuer_key'], (string) $request->bearerToken()), 401);
        $input = $request->validate(['customer_id' => 'required|integer|min:1|max:9007199254740991']);
        $ticket = Str::random(64);
        Cache::put($this->key($bot, 'ticket', $ticket), (int) $input['customer_id'], 60);

        return $this->result(['ticket' => $ticket, 'expires_in' => 60]);
    }

    public function login(Request $request, LegalSetting $bot): JsonResponse
    {
        $input = $request->validate(['ticket' => 'required|string|alpha_num:ascii|size:64']);
        $key = $this->key($bot, 'ticket', $input['ticket']);
        $customer = Cache::lock($key.':consume', 5)->get(fn () => Cache::pull($key));
        abort_unless($customer, 401);
        $session = Str::random(64);
        Cache::put($this->key($bot, 'session', $session), $customer, 900);

        return $this->result(['session' => $session, 'expires_in' => 900]);
    }

    public function orders(Request $request, LegalSetting $bot): JsonResponse
    {
        $key = $this->key($bot, 'session', (string) $request->bearerToken());
        $customer = Cache::get($key);
        abort_unless($customer, 401);
        $input = $request->validate(['order_id' => 'nullable|integer|min:1|max:9007199254740991']);
        $store = $this->store($bot);
        try {
            $orders = (new WooCommerceConnector($store['url'], $store))
                ->customerOrders($customer, isset($input['order_id']) ? (int) $input['order_id'] : null);
        } catch (Throwable) {
            return $this->result(['error' => 'store_unavailable'], 502);
        }
        abort_unless(Cache::has($key), 401);

        return $this->result(['orders' => $orders]);
    }

    public function logout(Request $request, LegalSetting $bot): JsonResponse
    {
        Cache::forget($this->key($bot, 'session', (string) $request->bearerToken()));

        return $this->result(['ok' => true]);
    }
}
