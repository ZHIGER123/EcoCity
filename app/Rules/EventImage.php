<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Проверка изображения мероприятия по содержимому, а не по расширению (п. 7.2):
 * JPEG/PNG/WebP, не более 2 МБ, не менее 800×450 px.
 */
class EventImage implements DataAwareRule, ValidationRule
{
    private const MIN_WIDTH = 800;

    private const MIN_HEIGHT = 450;

    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail(__('validation.image_upload'));

            return;
        }

        // Тип файла определяем по содержимому (finfo), не по имени.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($value->getRealPath()) ?: '';

        if (! in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            $fail(__('validation.image_type'));

            return;
        }

        $size = getimagesize($value->getRealPath());

        if ($size === false
            || $size[0] < self::MIN_WIDTH
            || $size[1] < self::MIN_HEIGHT) {
            $fail(__('validation.image_dimensions'));
        }
    }
}
