<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Order;
use App\Services\OrderAccessService;
use App\Services\PaymentReviewService;
use App\Services\RegularCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class OrderController extends Controller
{
    public function __construct(
        private OrderAccessService $orderAccess
    ) {}

    public function store(Request $request, Game $game, RegularCheckout $checkout)
    {
        $safe = [];
        foreach (['user_id' => 100, 'zone_id' => 100, 'customer_email' => 255, 'product_id' => 20] as $field => $max) {
            $value = $request->input($field);
            if (is_string($value) || is_int($value)) {
                $safe[$field] = mb_substr(trim((string) $value), 0, $max);
            }
        }

        try {
            abort_unless($game->is_active && $game->status === 'available' && $game->slug !== 'roblox'
                && config('games.availability.'.$game->slug, false) === true, 404);

            $secondary = preg_match('/zone|server/i', (string) $game->id_type) === 1 || $game->slug === 'mobile-legends';
            $input = $request->only(['user_id', 'zone_id', 'customer_email', 'product_id', 'expected_price',
                'price', 'subtotal', 'total_amount', 'quantity']);
            foreach (['user_id','zone_id','customer_email'] as $field) {
                if (is_string($input[$field] ?? null) && !mb_check_encoding($input[$field], 'UTF-8')) {
                    throw ValidationException::withMessages([$field => __('checkout.invalid_details')]);
                }
            }
            if (is_string($input['customer_email'] ?? null)) {
                $input['customer_email'] = mb_strtolower(trim($input['customer_email']));
            }
            $data = Validator::make($input, [
                'user_id' => 'bail|required|string|max:100',
                'zone_id' => ['bail', $secondary ? 'required' : 'nullable', 'string', 'max:100'],
                'customer_email' => 'bail|required|string|email|max:255',
                'product_id' => 'bail|required|integer|min:1|regex:/^[1-9][0-9]*$/D',
                'expected_price' => 'bail|required|integer|min:0',
                'price' => 'missing', 'subtotal' => 'missing', 'total_amount' => 'missing', 'quantity' => 'missing',
            ], [
                'user_id.*' => __('checkout.invalid_player'),
                'zone_id.*' => __('checkout.invalid_zone'),
                'customer_email.*' => __('checkout.invalid_email'),
                'product_id.*' => __('checkout.choose_product'),
                'expected_price.*' => __('checkout.price_changed'),
                'missing' => __('checkout.invalid_details'),
            ])->validate();
            $data['zone_id'] = $data['zone_id'] ?? null;
            $data['product_id'] = (int) $data['product_id'];
            $data['expected_price'] = (int) $data['expected_price'];
            [$order, $created] = $checkout->submit($request, $game, $data);

            // The service verified the original session and ownership, including a lost first response.
            if ($order->user_id === null) {
                $this->orderAccess->grantGuestAccess($request, $order);
            }
            $this->orderAccess->authorize($request, $order);
            $path = route('orders.show', ['orderCode' => $order->order_code], false);

            return ($request->expectsJson()
                ? response()->json(['url' => $path], $created ? 201 : 200)
                : redirect()->to($path))->header('Cache-Control', 'private, no-store');
        } catch (ValidationException $e) {
            $errors = $e->errors();

            return ($request->expectsJson()
                ? response()->json(['errors' => $errors], 422)
                : back()->withErrors($errors)->withInput($safe))->header('Cache-Control', 'private, no-store');
        } catch (HttpExceptionInterface $e) {
            $status = $e->getStatusCode();
            $message = match ($status) {
                404 => __('checkout.not_available'),
                409 => __('checkout.conflict'),
                419 => __('checkout.expired'),
                default => throw $e,
            };

            return ($request->expectsJson()
                ? response()->json(['message' => $message], $status)
                : response($message, $status, ['Content-Type' => 'text/plain; charset=UTF-8']))
                ->header('Cache-Control', 'private, no-store');
        }
    }

    public function show(Request $request, string $orderCode)
    {
        $order = Order::query()
            ->where('order_code', $orderCode)
            ->where('checkout_channel', 'regular')
            ->firstOrFail();

        // Validasi hak akses sebelum memuat detail transaksi.
        $this->orderAccess->authorize($request, $order);

        $order->load([
            'game',
            'items',
            'payments' => fn ($query) => $query->orderByDesc('id'),
        ]);

        $underReview = PaymentReviewService::isHeld((int) $order->id);

        return response()
            ->view('orders.show', compact('order', 'underReview'))
            ->header('Cache-Control', 'private, no-store');
    }
}
