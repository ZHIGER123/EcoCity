<?php

namespace Tests\Feature\Admin;

use App\Enums\MembershipLeaveReason;
use App\Enums\VolunteerApplicationStatus;
use App\Enums\VolunteerParticipationFormat;
use App\Mail\ApplicationRejectedMail;
use App\Mail\TemporaryPasswordMail;
use App\Models\ActivityDirection;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\JoinRequestCreated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Панель заявок волонтёров (п. 5.4). */
class ApplicationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function makeApplication(array $attributes = []): VolunteerApplication
    {
        $direction = ActivityDirection::query()->firstOrCreate(['name' => 'Уборка берегов']);

        return VolunteerApplication::create(array_merge([
            'name' => 'Алима Сериккызы',
            'email' => 'applicant@example.com',
            'phone' => '+77011234567',
            'participation_format' => VolunteerParticipationFormat::Individual,
            'team_name' => null,
            'activity_direction_id' => $direction->id,
            'available_time' => ['Выходные дни'],
            'status' => VolunteerApplicationStatus::Pending,
        ], $attributes));
    }

    public function test_volunteer_gets_403_on_applications(): void
    {
        $volunteer = User::factory()->create();
        $application = $this->makeApplication();

        $this->actingAs($volunteer)->get('/applications')->assertForbidden();
        $this->actingAs($volunteer)->post("/applications/{$application->id}/approve")->assertForbidden();
        $this->actingAs($volunteer)->post("/applications/{$application->id}/reject")->assertForbidden();
    }

    public function test_index_defaults_to_pending_oldest_first(): void
    {
        $oldest = $this->makeApplication(['email' => 'old@example.com']);
        $oldest->forceFill(['created_at' => now()->subDays(2)])->save();

        $newer = $this->makeApplication(['email' => 'new@example.com']);
        $newer->forceFill(['created_at' => now()->subDay()])->save();

        $this->makeApplication([
            'email' => 'done@example.com',
            'status' => VolunteerApplicationStatus::Approved,
            'decided_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get('/applications');

        $response->assertOk();
        $this->assertTrue($response->viewData('applications')->getCollection()->contains($oldest));
        $this->assertTrue($response->viewData('applications')->getCollection()->contains($newer));
        // Старые первыми.
        $this->assertSame($oldest->id, $response->viewData('applications')->getCollection()->first()->id);
        // Рассмотренные не показываются по умолчанию.
        $this->assertStringNotContainsString('done@example.com', $response->getContent());
    }

    public function test_approve_creates_user_with_temporary_password_and_must_change_flag(): void
    {
        Mail::fake();
        $application = $this->makeApplication();

        $response = $this->actingAs($this->admin)->post("/applications/{$application->id}/approve");

        $response->assertRedirect('/applications');

        $user = User::query()->where('email', 'applicant@example.com')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertSame('Алима Сериккызы', $user->name);
        $this->assertSame('+77011234567', $user->phone);

        $application->refresh();
        $this->assertSame(VolunteerApplicationStatus::Approved, $application->status);

        Mail::assertSent(TemporaryPasswordMail::class, fn ($mail) => $mail->hasTo('applicant@example.com'));
    }

    public function test_approve_creates_join_request_to_team_by_fuzzy_name_and_notifies_captain(): void
    {
        Mail::fake();
        Notification::fake();

        $captain = User::factory()->create();
        $team = Team::create(['name' => 'Чистый берег', 'captain_id' => $captain->id]);

        $application = $this->makeApplication([
            'participation_format' => VolunteerParticipationFormat::Team,
            'team_name' => '  чистЫЙ   Берег  ',
        ]);

        $this->actingAs($this->admin)->post("/applications/{$application->id}/approve");

        $user = User::query()->where('email', 'applicant@example.com')->firstOrFail();

        $this->assertDatabaseHas('team_join_requests', [
            'user_id' => $user->id,
            'team_id' => $team->id,
            'status' => 'pending',
        ]);

        Notification::assertSentTo($captain, JoinRequestCreated::class);
    }

    public function test_approve_warns_when_team_not_found(): void
    {
        Mail::fake();
        $application = $this->makeApplication([
            'participation_format' => VolunteerParticipationFormat::Team,
            'team_name' => 'Несуществующая команда',
        ]);

        $response = $this->actingAs($this->admin)->followingRedirects()
            ->post("/applications/{$application->id}/approve");

        $response->assertOk();
        $response->assertSee('команда с указанным названием не найдена');
    }

    public function test_approve_with_existing_email_is_rejected_and_application_stays_pending(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'applicant@example.com']);
        $application = $this->makeApplication();

        $response = $this->actingAs($this->admin)->followingRedirects()
            ->post("/applications/{$application->id}/approve");

        $response->assertOk();
        $response->assertSee(__('messages.email_taken'));

        // Заявка остаётся на рассмотрении.
        $this->assertSame(VolunteerApplicationStatus::Pending, $application->fresh()->status);
    }

    public function test_reject_requires_reason_of_ten_chars_and_sends_mail(): void
    {
        Mail::fake();
        $application = $this->makeApplication();

        // Причина короче 10 символов отклоняется валидацией.
        $this->actingAs($this->admin)->post("/applications/{$application->id}/reject", [
            'reason' => 'коротко',
        ])->assertSessionHasErrors('reason');

        $application->refresh();
        $this->assertSame(VolunteerApplicationStatus::Pending, $application->status);

        $this->actingAs($this->admin)
            ->post("/applications/{$application->id}/reject", ['reason' => 'Не соответствует правилам сообщества'])
            ->assertRedirect('/applications');

        $application->refresh();
        $this->assertSame(VolunteerApplicationStatus::Rejected, $application->status);
        $this->assertSame('Не соответствует правилам сообщества', $application->decision_comment);

        Mail::assertSent(ApplicationRejectedMail::class, fn ($mail) => $mail->hasTo('applicant@example.com'));
    }

    public function test_double_processing_is_protected(): void
    {
        Mail::fake();
        $application = $this->makeApplication();

        $this->actingAs($this->admin)->post("/applications/{$application->id}/approve");
        $this->assertSame(VolunteerApplicationStatus::Approved, $application->fresh()->status);

        // Второй админ обрабатывает ту же заявку — получает сообщение Приложения Б.
        $secondAdmin = User::factory()->admin()->create();
        $response = $this->actingAs($secondAdmin)->followingRedirects()
            ->post("/applications/{$application->id}/approve");

        $response->assertOk();
        $response->assertSee(__('messages.volunteer_application_processed', ['id' => $application->id]));
    }
}
