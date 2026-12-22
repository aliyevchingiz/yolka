<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Models\Snowball;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TreeController extends Controller
{
    /**
     * Экран ёлки. Если гость сам загрузил фото в этом браузере (телефон → «Yolkaya bax»),
     * передаём id его шара, чтобы подсветить его меткой «Siz buradasınız».
     */
    public function show(Request $request): View
    {
        $base = rtrim((string) (config('yolka.public_url') ?: url('/')), '/');
        $joinUrl = $base.'/join';

        return view('tree', [
            'joinUrl' => $joinUrl,
            'qr' => QrCode::format('svg')->size(220)->margin(1)->generate($joinUrl),
            'myPhotoId' => $request->session()->get(SnowballController::SESSION_KEY),
        ]);
    }

    public function feed(): JsonResponse
    {
        $photos = Photo::query()
            ->where('status', Photo::STATUS_APPROVED)
            ->whereNotNull('slot')
            ->orderBy('id')
            ->get()
            ->map(fn (Photo $photo): array => [
                'id' => $photo->id,
                'url' => $photo->url(),
                'slot' => $photo->slot,
                'size' => $photo->size,
                'wish' => $photo->wish,
                'gifts' => $photo->gifts,
            ]);

        return response()->json($photos);
    }

    /**
     * Свежие пожелания гостей для бегущей строки и попадания снежков после ?after=id (кому упал подарок).
     * Без after попадания не отдаются — только id последнего, чтобы экран не проигрывал старые.
     */
    public function state(Request $request): JsonResponse
    {
        $after = $request->integer('after', -1);

        return response()->json([
            'last_snowball' => (int) Snowball::query()->max('id'),
            'snowballs' => $after < 0 ? [] : Snowball::query()
                ->where('id', '>', $after)
                ->where('created_at', '>=', now()->subSeconds(30))
                ->orderBy('id')
                ->limit(30)
                ->get(['id', 'photo_id']),
            'wishes' => Photo::query()
                ->where('status', Photo::STATUS_APPROVED)
                ->whereNotNull('wish')
                ->latest('id')
                ->limit(20)
                ->pluck('wish'),
        ]);
    }
}
