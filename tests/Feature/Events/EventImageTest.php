<?php

namespace Tests\Feature\Events;

use App\Models\ActivityDirection;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Обработка изображений мероприятий (п. 7.2): две WebP-версии,
 * проверка типа по содержимому, имя генерирует сервер.
 */
class EventImageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_upload_creates_webp_preview_and_full_versions(): void
    {
        $this->actingAs($this->admin)->post('/events/new', $this->payload([
            'image' => UploadedFile::fake()->image('my-photo.jpg', 1600, 900),
        ]));

        $event = Event::query()->latest('id')->first();

        $this->assertNotNull($event->image_preview_path);
        $this->assertNotNull($event->image_full_path);

        // Имя генерирует сервер: случайное имя в каталоге events/.
        $this->assertStringStartsWith('events/', $event->image_full_path);
        $this->assertStringEndsWith('.webp', $event->image_full_path);

        $preview = Storage::disk('public')->get($event->image_preview_path);
        $full = Storage::disk('public')->get($event->image_full_path);

        [$previewWidth] = getimagesizefromstring($preview);
        [$fullWidth] = getimagesizefromstring($full);

        $this->assertSame(400, $previewWidth);
        $this->assertSame(1200, $fullWidth);
    }

    public function test_rejects_disguised_file_by_content(): void
    {
        // .txt-файл с поддельным расширением .jpg — тип проверяется по содержимому.
        $fake = UploadedFile::fake()->createWithContent('photo.jpg', 'не изображение');

        $this->actingAs($this->admin)->post('/events/new', $this->payload(['image' => $fake]));

        $this->assertDatabaseCount('events', 0);
    }

    public function test_rejects_image_smaller_than_800x450(): void
    {
        $small = UploadedFile::fake()->image('small.jpg', 640, 360);

        $this->actingAs($this->admin)->post('/events/new', $this->payload(['image' => $small]));

        $this->assertDatabaseCount('events', 0);
    }

    public function test_replace_deletes_old_files_and_remove_flag_clears_both(): void
    {
        // Создаём мероприятие с изображением.
        $this->actingAs($this->admin)->post('/events/new', $this->payload([
            'image' => UploadedFile::fake()->image('first.jpg', 1600, 900),
        ]));

        $event = Event::query()->latest('id')->first();
        $oldPaths = [$event->image_preview_path, $event->image_full_path];

        // Замена удаляет старые файлы (п. 7.2).
        $this->actingAs($this->admin)->post('/events/'.$event->id.'/edit', $this->formData($event, [
            'image' => UploadedFile::fake()->image('second.png', 1000, 600),
        ]));

        $event->refresh();

        foreach ($oldPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }

        // Флажок «Удалить изображение» очищает оба файла (п. 7.2).
        $currentPaths = [$event->image_preview_path, $event->image_full_path];

        $this->actingAs($this->admin)->post('/events/'.$event->id.'/edit', $this->formData($event, [
            'remove_image' => '1',
        ]));

        $event->refresh();

        $this->assertNull($event->image_preview_path);
        $this->assertNull($event->image_full_path);

        foreach ($currentPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Уборка берега озера',
            'activity_direction_id' => ActivityDirection::factory()->create()->id,
            'description' => str_repeat('Описание нового мероприятия. ', 3),
            'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(10)->addHours(3)->format('Y-m-d\TH:i'),
            'address' => 'ул. Академика Сатыбалдиева, 1',
            'max_participants' => 50,
            'registration_starts_at' => now()->format('Y-m-d\TH:i'),
            'registration_ends_at' => now()->addDays(8)->format('Y-m-d\TH:i'),
            ...$overrides,
        ];
    }

    private function formData(Event $event, array $overrides = []): array
    {
        return [
            'title' => $event->title,
            'activity_direction_id' => $event->activity_direction_id,
            'description' => $event->description,
            'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
            'address' => $event->address,
            'max_participants' => $event->max_participants,
            'registration_starts_at' => $event->registration_starts_at->format('Y-m-d\TH:i'),
            'registration_ends_at' => $event->registration_ends_at->format('Y-m-d\TH:i'),
            'version' => $event->version,
            ...$overrides,
        ];
    }
}
