<?php

namespace App\Support;

use App\Models\CartSession;
use App\Models\Order;
use App\Models\PageView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * First-party visitor and cart tracking for the admin dashboard.
 *
 * Privacy: no cookies are added and no IP address is stored. A visitor is a
 * hash of (app key, date, IP, browser) that changes every day, so people can be
 * counted but not followed across days.
 */
class Analytics
{
    /** Storefront pages that count as page views. */
    public const TRACKED_ROUTES = [
        'home', 'catalog.index', 'catalog.show', 'bundles.index', 'audios.index',
        'cart.index', 'checkout.show', 'checkout.success', 'login', 'register',
    ];

    protected const BOT_PATTERN = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|whatsapp|telegram|preview|curl|wget|python|httpclient|okhttp|go-http|java\/|headless|phantom|lighthouse|pingdom|uptime|monitor|scan|axios|node-fetch|semrush|ahrefs|mj12|dotbot|petal|yandex|baidu/i';

    /** Called after the response is sent (middleware terminate), so it never slows a page. */
    public static function record(Request $request, Response $response): void
    {
        try {
            if (! $request->hasSession() || self::isExcluded($request)) {
                return;
            }

            self::recordPageView($request, $response);
            self::syncCart($request);
        } catch (\Throwable $e) {
            Log::warning('Analytics tracking failed: ' . $e->getMessage());
        }
    }

    public static function sessionHash(Request $request): string
    {
        return substr(hash('sha256', config('app.key') . '|session|' . $request->session()->getId()), 0, 32);
    }

    protected static function visitorHash(Request $request): string
    {
        return substr(hash('sha256', config('app.key') . '|' . now()->toDateString() . '|' . $request->ip() . '|' . $request->userAgent()), 0, 32);
    }

    protected static function isExcluded(Request $request): bool
    {
        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match(self::BOT_PATTERN, $ua)) {
            return true;
        }

        // Shop staff browsing the site should not inflate the numbers.
        $user = $request->user();

        return $user && method_exists($user, 'isAdmin') && $user->isAdmin();
    }

    protected static function recordPageView(Request $request, Response $response): void
    {
        $route = $request->route();
        $routeName = $route?->getName();

        if (! $request->isMethod('GET') || $request->ajax() || $request->wantsJson()
            || $response->getStatusCode() !== 200 || ! in_array($routeName, self::TRACKED_ROUTES, true)) {
            return;
        }

        $productId = null;
        if ($routeName === 'catalog.show') {
            $productId = \App\Models\Product::where('slug', $route->parameter('slug'))->value('id');
        }

        PageView::create([
            'visitor_hash' => self::visitorHash($request),
            'session_hash' => self::sessionHash($request),
            'path' => mb_substr('/' . ltrim($request->path(), '/') . self::keptQuery($request), 0, 255),
            'route_name' => $routeName,
            'product_id' => $productId,
            'source' => self::source($request),
            'device' => self::device((string) $request->userAgent()),
        ]);
    }

    /** Keep only the query parameters that make a page a different page (catalog category). */
    protected static function keptQuery(Request $request): string
    {
        $category = $request->query('category');

        return is_string($category) && $category !== '' ? '?category=' . $category : '';
    }

    /** Where the visit came from: utm_source, else the referring site, else null (direct). */
    protected static function source(Request $request): ?string
    {
        $utm = $request->query('utm_source');
        if (is_string($utm) && $utm !== '') {
            return mb_substr(strtolower($utm), 0, 150);
        }

        $referer = (string) $request->headers->get('referer');
        $host = $referer !== '' ? parse_url($referer, PHP_URL_HOST) : null;
        if (! $host) {
            return null;
        }

        $host = preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', strtolower($host));
        $ownHost = preg_replace('/^www\./', '', strtolower((string) $request->getHost()));

        return $host === $ownHost ? null : mb_substr($host, 0, 150);
    }

    protected static function device(string $ua): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $ua)) {
            return 'tablet';
        }

        return preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|iemobile/i', $ua) ? 'mobile' : 'desktop';
    }

    /**
     * Keep a copy of the shopper's cart so abandoned carts can be reported.
     * Writes only when the cart changes, or at most every 10 minutes while browsing.
     */
    protected static function syncCart(Request $request): void
    {
        $cart = $request->session()->get('cart', []);
        $hash = self::sessionHash($request);

        $open = CartSession::where('session_hash', $hash)->whereNull('order_id')->latest('id')->first();

        if (empty($cart)) {
            // Emptied by the shopper (not by checkout, which links the order first).
            if ($open && $request->routeIs('cart.update', 'cart.remove')) {
                $open->delete();
            }

            return;
        }

        $items = array_values(array_map(fn ($i) => [
            'name' => (string) ($i['name'] ?? 'Item'),
            'type' => (string) ($i['type'] ?? 'product'),
            'quantity' => (int) ($i['quantity'] ?? 1),
            'price' => (float) ($i['price'] ?? 0),
        ], $cart));
        $fingerprint = md5(json_encode($items));

        if ($open && $open->fingerprint === $fingerprint && $open->last_activity_at && $open->last_activity_at->gt(now()->subMinutes(10))) {
            return;
        }

        $data = [
            'user_id' => $request->user()?->id,
            'items' => $items,
            'item_count' => array_sum(array_column($items, 'quantity')),
            'subtotal' => array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $items)),
            'fingerprint' => $fingerprint,
            'last_activity_at' => now(),
        ];

        $open ? $open->update($data) : CartSession::create($data + ['session_hash' => $hash]);
    }

    /** Link the shopper's tracked cart to the order it became (called when an order is placed). */
    public static function cartConverted(Request $request, Order $order): void
    {
        try {
            if (! $request->hasSession()) {
                return;
            }

            CartSession::where('session_hash', self::sessionHash($request))
                ->whereNull('order_id')
                ->update(['order_id' => $order->id, 'converted_at' => now(), 'last_activity_at' => now()]);
        } catch (\Throwable $e) {
            Log::warning('Analytics cart conversion failed: ' . $e->getMessage());
        }
    }

    /** Orders taken while Paystack is on test keys are test orders. */
    public static function isTestPayment(string $paymentMethod): bool
    {
        return $paymentMethod === 'paystack'
            && str_starts_with((string) config('services.paystack.secret_key'), 'sk_test_');
    }
}
