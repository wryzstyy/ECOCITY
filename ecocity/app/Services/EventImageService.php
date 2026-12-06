<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Event;
use GdImage;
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
     * Проверяет содержимое файла и формирует две WebP-версии (400×225 и 1200×675) средствами GD.
     *
     * @return array{thumb: string, full: string}
     */
    public function processAndStore(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw new DomainException(__('ecocity.errors.invalid_image_content'), field: 'image');
        }

        $info = @getimagesize($realPath);
        if ($info === false || ! isset($info['mime']) || ! in_array($info['mime'], self::ALLOWED_MIMES, true)) {
            throw new DomainException(__('ecocity.errors.invalid_image_content'), field: 'image');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        if ($width < 800 || $height < 450) {
            throw new DomainException(__('ecocity.errors.image_too_small'), field: 'image');
        }

        $source = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (! $source instanceof GdImage) {
            throw new DomainException(__('ecocity.errors.invalid_image_content'), field: 'image');
        }

        try {
            $baseName = (string) Str::uuid();
            $thumbRel = 'events/'.$baseName.'_thumb.webp';
            $fullRel = 'events/'.$baseName.'_full.webp';

            $this->saveCroppedWebp($source, $width, $height, 400, 225, $thumbRel);
            $this->saveCroppedWebp($source, $width, $height, 1200, 675, $fullRel);

            return [
                'thumb' => $thumbRel,
                'full' => $fullRel,
            ];
        } finally {
            imagedestroy($source);
        }
    }

    public function deleteForEvent(Event $event): void
    {
        $disk = Storage::disk('public');

        if ($event->image_thumb && $disk->exists($event->image_thumb)) {
            $disk->delete($event->image_thumb);
        }

        if ($event->image_full && $disk->exists($event->image_full)) {
            $disk->delete($event->image_full);
        }
    }

    private function saveCroppedWebp(
        GdImage $source,
        int $srcW,
        int $srcH,
        int $dstW,
        int $dstH,
        string $relativePath,
    ): void {
        $targetRatio = $dstW / $dstH;
        $srcRatio = $srcW / $srcH;

        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
            $srcX = (int) floor(($srcW - $cropW) / 2);
            $srcY = 0;
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
            $srcX = 0;
            $srcY = (int) floor(($srcH - $cropH) / 2);
        }

        $canvas = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            $srcX,
            $srcY,
            $dstW,
            $dstH,
            $cropW,
            $cropH,
        );

        ob_start();
        imagewebp($canvas, null, 85);
        $webpBinary = ob_get_clean();
        imagedestroy($canvas);

        if (! is_string($webpBinary) || $webpBinary === '') {
            throw new DomainException('Не удалось сохранить изображение в формате WebP.', field: 'image');
        }

        Storage::disk('public')->put($relativePath, $webpBinary);
    }
}
