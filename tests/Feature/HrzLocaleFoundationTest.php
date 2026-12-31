<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class HrzLocaleFoundationTest extends TestCase
{
    public function test_web_locale_is_resolved_before_rendering(): void
    {
        Route::middleware('web')->get('/__test/locale-foundation', fn () => response()->json([
            'locale' => app()->getLocale(),
            'label' => __('storefront.track_order'),
        ]));

        $this->get('/__test/locale-foundation')->assertOk()->assertExactJson(['locale' => 'id', 'label' => 'Cek pesanan']);
        $this->withUnencryptedCookie('hrz_locale', 'en')->get('/__test/locale-foundation')->assertOk()->assertExactJson(['locale' => 'en', 'label' => 'Track order']);
        $this->withUnencryptedCookie('hrz_locale', 'invalid')->get('/__test/locale-foundation')->assertOk()->assertExactJson(['locale' => 'id', 'label' => 'Cek pesanan']);
        $this->withUnencryptedCookie('hrz_locale', 'id')->get('/__test/locale-foundation')->assertOk()->assertExactJson(['locale' => 'id', 'label' => 'Cek pesanan']);
    }
}
