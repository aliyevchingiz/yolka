<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
            'wish' => ['nullable', 'string', 'max:80'],
        ], [
            'photo.required' => 'Şəkil çəkin və ya seçin.',
            'photo.image' => 'Şəkil faylı lazımdır.',
            'photo.mimes' => 'Yalnız JPG, PNG və ya WEBP şəkil.',
            'photo.max' => 'Şəkil çox böyükdür (10 MB-a qədər).',
            'consent.accepted' => 'Şəklin göstərilməsinə razılıq verin.',
            'wish.max' => 'Təbrik 80 simvoldan uzun olmamalıdır.',
        ]);

        $path = 'photos/'.Str::uuid().'.jpg';
        $jpeg = $this->squareJpeg($request->file('photo')->getRealPath());
        if ($jpeg === null) {
            return back()->withErrors(['photo' => 'Şəkli emal etmək alınmadı. Başqa şəkil seçin.']);
        }

        Photo::disk()->put($path, $jpeg);

        $photo = Photo::create([
            'path' => $path,
            'wish' => Str::of((string) $request->input('wish'))->squish()->toString() ?: null,
            'consented_at' => now(),
            'ip' => $request->ip(),
        ]);

        if (config('yolka.auto_approve')) {
            $photo->placeOnTree();
        }

        $request->session()->put(SnowballController::SESSION_KEY, $photo->id);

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
