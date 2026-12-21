<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JoinController extends Controller
{
    public function form(): Response
    {
        return response()
            ->view('join')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'consent' => ['accepted'],
        ], [
            'photo.required' => 'Сделайте фото.',
            'photo.image' => 'Нужен файл-изображение.',
            'consent.accepted' => 'Нужно согласие на обработку данных.',
        ]);

        $sent = Photo::query()->where('ip', $request->ip())->count();
        if ($sent >= (int) config('yolka.max_per_ip')) {
            return back()->withErrors(['photo' => 'Вы уже отправили максимум фото.']);
        }

        $path = 'photos/'.Str::uuid().'.jpg';
        $jpeg = $this->squareJpeg($request->file('photo')->getRealPath());
        if ($jpeg === null) {
            return back()->withErrors(['photo' => 'Не удалось обработать фото. Попробуйте другое.']);
        }

        Storage::disk('public')->put($path, $jpeg);

        $photo = Photo::create([
            'path' => $path,
            'consented_at' => now(),
            'ip' => $request->ip(),
        ]);

        if (config('yolka.auto_approve')) {
            $photo->placeOnTree();
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('join')->with('sent', true);
    }

    /**
     * Обрезает фото по центру до квадрата 500×500 и сжимает в JPEG.
     */
    private function squareJpeg(string $file): ?string
    {
        $info = @getimagesize($file);
        $source = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            default => false,
        };
        if (! $source) {
            return null;
        }

        if (function_exists('exif_read_data') && ($info[2] ?? null) === IMAGETYPE_JPEG) {
            $orientation = @exif_read_data($file)['Orientation'] ?? 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle !== 0) {
                $source = imagerotate($source, $angle, 0);
            }
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $square = imagecrop($source, [
            'x' => intdiv($width - $side, 2),
            'y' => intdiv($height - $side, 2),
            'width' => $side,
            'height' => $side,
        ]);
        $output = imagescale($square, 500, 500);

        ob_start();
        imagejpeg($output, null, 85);

        return (string) ob_get_clean();
    }
}
