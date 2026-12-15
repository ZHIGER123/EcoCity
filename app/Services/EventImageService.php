<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Обработка изображений мероприятий (п. 7.2):
 * средствами GD формируются две версии WebP — превью 400×225 и
 * полноразмерная 1200×675 (16:9, обрезка по центру); исходный файл
 * не сохраняется. Имена файлов генерирует сервер.
 */
class EventImageService
{
    public const PREVIEW_WIDTH = 400;

    public const PREVIEW_HEIGHT = 225;

    public const FULL_WIDTH = 1200;

    public const FULL_HEIGHT = 675;

    private const WEBP_QUALITY = 85;

    private const DISK = 'public';

    /**
     * @return array{image_preview_path: string, image_full_path: string}
     */
    public function store(UploadedFile $file): array
    {
        $source = $this->readImage($file);

        $paths = [
            'image_preview_path' => $this->saveWebp($source, self::PREVIEW_WIDTH, self::PREVIEW_HEIGHT),
            'image_full_path' => $this->saveWebp($source, self::FULL_WIDTH, self::FULL_HEIGHT),
        ];

        imagedestroy($source);

        return $paths;
    }

    /** Замена изображения удаляет старые файлы (п. 7.2). */
    public function replace(Event $event, UploadedFile $file): array
    {
        $this->deleteFor($event);

        return $this->store($file);
    }

    /** Флажок «Удалить изображение» (п. 7.2). */
    public function deleteFor(Event $event): void
    {
        foreach (['image_preview_path', 'image_full_path'] as $column) {
            $path = $event->{$column};

            if ($path !== null && Storage::disk(self::DISK)->exists($path)) {
                Storage::disk(self::DISK)->delete($path);
            }
        }
    }

    private function readImage(UploadedFile $file): \GdImage
    {
        // Тип уже проверен правилом EventImage по содержимому; здесь
        // GD читает картинку — нечитаемый файл не пройдёт и этот этап.
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw new \RuntimeException('Не удалось прочитать изображение.');
        }

        return $image;
    }

    private function saveWebp(\GdImage $source, int $width, int $height): string
    {
        $cropped = $this->centerCrop($source, $width, $height);

        $path = 'events/'.Str::random(40).'.webp';

        try {
            ob_start();

            if (! imagewebp($cropped, null, self::WEBP_QUALITY)) {
                ob_end_clean();

                throw new \RuntimeException('Не удалось сохранить WebP-изображение.');
            }

            // ob_get_clean завершает буфер единожды; повторной
            // очистки в finally быть не должно.
            $binary = ob_get_clean();

            Storage::disk(self::DISK)->put($path, $binary, [
                'visibility' => 'public',
            ]);
        } finally {
            imagedestroy($cropped);
        }

        return $path;
    }

    /** Обрезка 16:9 по центру исходного изображения и приведение к целевому размеру. */
    private function centerCrop(\GdImage $source, int $width, int $height): \GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        // Целевое соотношение 16:9: вырезаем максимальный центр-кроп.
        if ($sourceWidth / $sourceHeight > $width / $height) {
            $cropHeight = $sourceHeight;
            $cropWidth = (int) round($sourceHeight * $width / $height);
        } else {
            $cropWidth = $sourceWidth;
            $cropHeight = (int) round($sourceWidth * $height / $width);
        }

        $cropX = (int) (($sourceWidth - $cropWidth) / 2);
        $cropY = (int) (($sourceHeight - $cropHeight) / 2);

        $target = imagecreatetruecolor($width, $height);

        if ($target === false) {
            throw new \RuntimeException('Не удалось создать изображение WebP.');
        }

        imagealphablending($target, true);
        imagesavealpha($target, true);

        imagecopyresampled(
            $target, $source,
            0, 0, $cropX, $cropY,
            $width, $height, $cropWidth, $cropHeight,
        );

        return $target;
    }
}
