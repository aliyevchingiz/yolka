<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Models\Snowball;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class SnowballController extends Controller
{
    /**
     * Ключ сессии с id фото, которое гость отправил последним.
     */
    public const SESSION_KEY = 'yolka_photo_id';

    /**
     * Не чаще одного снежка за столько секунд с одного шара.
     */
    private const COOLDOWN_SECONDS = 3;

    /**
     * Гость бросает снежок в Деда Мороза со своего шара.
     */
    public function store(Request $request): JsonResponse
    {
        $photo = self::guestPhotoOnTree($request);

        if ($photo === null) {
            return response()->json(['message' => 'Əvvəlcə şəkil göndərin — qartopunu şarınız atır.'], 422);
        }

        $thrown = RateLimiter::attempt(
            'snowball:'.$photo->id,
            1,
            fn (): Snowball => Snowball::create(['photo_id' => $photo->id]),
            self::COOLDOWN_SECONDS,
        );

        if ($thrown === false) {
            return response()->json(['message' => 'Bir az gözləyin, yeni qartopu düzəldilir…'], 429);
        }

        Snowball::query()->where('created_at', '<', now()->subMinutes(10))->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Фото гостя из сессии, если оно сейчас висит на ёлке.
     */
    public static function guestPhotoOnTree(Request $request): ?Photo
    {
        $id = $request->session()->get(self::SESSION_KEY);

        return $id === null ? null : Photo::query()
            ->whereKey($id)
            ->where('status', Photo::STATUS_APPROVED)
            ->whereNotNull('slot')
            ->first();
    }
}
