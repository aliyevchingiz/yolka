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
     * Не чаще одного попадания раз в пару секунд с одного браузера.
     */
    private const COOLDOWN_SECONDS = 2;

    /**
     * Снежок попал в Şaxta baba: подарок получает шар бросившего гостя,
     * а если бросают с экрана без своего шара (ТВ) — шар с наименьшим числом подарков.
     * Попадание записывается, чтобы все экраны показали, как подарок падает на этот шар.
     */
    public function store(Request $request): JsonResponse
    {
        $photo = self::guestPhotoOnTree($request) ?? self::photoWithFewestGifts();

        if ($photo === null) {
            return response()->json(['message' => 'Yolkada hələ şar yoxdur.'], 422);
        }

        $snowball = RateLimiter::attempt(
            'snowball:'.$request->session()->getId(),
            1,
            function () use ($photo): Snowball {
                $photo->increment('gifts');

                return Snowball::create(['photo_id' => $photo->id]);
            },
            self::COOLDOWN_SECONDS,
        );

        if ($snowball === false) {
            return response()->json(['message' => 'Bir az gözləyin, yeni qartopu düzəldilir…'], 429);
        }

        Snowball::query()->where('created_at', '<', now()->subMinutes(10))->delete();

        return response()->json([
            'id' => $snowball->id,
            'photo_id' => $photo->id,
            'gifts' => $photo->gifts,
        ]);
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

    /**
     * Случайный шар среди тех, у кого меньше всего подарков.
     */
    private static function photoWithFewestGifts(): ?Photo
    {
        $onTree = Photo::query()->where('status', Photo::STATUS_APPROVED)->whereNotNull('slot');
        $fewest = (clone $onTree)->min('gifts');

        return $fewest === null ? null : $onTree->where('gifts', $fewest)->inRandomOrder()->first();
    }
}
