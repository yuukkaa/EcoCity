<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EventImageService
{
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * @return array{image_path: string, thumb_path: string}
     */
    public function processAndStore(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw new BusinessRuleException('Не удалось прочитать загруженный файл.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realPath);
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new BusinessRuleException('Недопустимый формат изображения. Разрешены JPEG, PNG и WebP.');
        }

        $info = @getimagesize($realPath);
        if ($info === false || $info[0] < 800 || $info[1] < 450) {
            throw new BusinessRuleException('Размер изображения должен быть не менее 800×450 пикселей.');
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if ($src === false) {
            throw new BusinessRuleException('Не удалось обработать изображение.');
        }

        $srcWidth = imagesx($src);
        $srcHeight = imagesy($src);
        $targetRatio = 16 / 9;
        $srcRatio = $srcWidth / $srcHeight;

        if ($srcRatio > $targetRatio) {
            $cropHeight = $srcHeight;
            $cropWidth = (int) round($srcHeight * $targetRatio);
            $srcX = (int) floor(($srcWidth - $cropWidth) / 2);
            $srcY = 0;
        } else {
            $cropWidth = $srcWidth;
            $cropHeight = (int) round($srcWidth / $targetRatio);
            $srcX = 0;
            $srcY = (int) floor(($srcHeight - $cropHeight) / 2);
        }

        $uuid = (string) Str::uuid();
        $fullRel = "events/{$uuid}.webp";
        $thumbRel = "events/{$uuid}_thumb.webp";

        $fullData = $this->renderResizedWebp($src, $srcX, $srcY, $cropWidth, $cropHeight, 1200, 675);
        $thumbData = $this->renderResizedWebp($src, $srcX, $srcY, $cropWidth, $cropHeight, 400, 225);

        imagedestroy($src);

        Storage::disk('public')->put($fullRel, $fullData);
        Storage::disk('public')->put($thumbRel, $thumbData);

        return [
            'image_path' => $fullRel,
            'thumb_path' => $thumbRel,
        ];
    }

    public function delete(?string $imagePath, ?string $thumbPath): void
    {
        $disk = Storage::disk('public');
        if ($imagePath !== null && $disk->exists($imagePath)) {
            $disk->delete($imagePath);
        }
        if ($thumbPath !== null && $disk->exists($thumbPath)) {
            $disk->delete($thumbPath);
        }
    }

    private function renderResizedWebp(
        \GdImage $src,
        int $srcX,
        int $srcY,
        int $cropWidth,
        int $cropHeight,
        int $dstWidth,
        int $dstHeight
    ): string {
        $dst = imagecreatetruecolor($dstWidth, $dstHeight);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $dstWidth, $dstHeight, $cropWidth, $cropHeight);

        ob_start();
        imagewebp($dst, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($dst);

        return $bytes;
    }
}
