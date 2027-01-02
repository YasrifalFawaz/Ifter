<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_can_sign_in_open_settings_change_password_and_sign_out(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role, 'password' => Hash::make('Initial123!')]);
            $this->get(route('login'))->assertOk()->assertSee(route('password.request'));
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'Initial123!'])
                ->assertRedirect(route($role->dashboardRoute()));
            $this->get(route($role->dashboardRoute()))->assertOk()->assertSee(route('settings.index'));
            $this->get(route('settings.index'))->assertOk()->assertSee($user->email);
            $this->put(route('settings.password'), [
                'current_password' => 'Initial123!',
                'password' => 'Updated123!',
                'password_confirmation' => 'Updated123!',
            ])->assertRedirect(route('settings.index'))->assertSessionHasNoErrors();
            $this->assertTrue(Hash::check('Updated123!', $user->refresh()->password));
            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_school_accounts_can_reset_password_with_the_notification_link(): void
    {
        Notification::fake();

        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->get(route('password.request'))->assertOk();
            $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
            Notification::assertSentTo($user, ResetPasswordNotification::class);
            $notification = Notification::sent($user, ResetPasswordNotification::class)->first();
            $this->get($notification->toMail($user)->actionUrl)->assertOk()->assertSee($user->email);
            $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'Changed123!',
                'password_confirmation' => 'Changed123!',
            ])->assertRedirect(route('login'))->assertSessionHasNoErrors();
            $this->assertTrue(Hash::check('Changed123!', $user->refresh()->password));
        }
    }

    public function test_journal_preview_respects_selected_day_and_teacher_scope(): void
    {
        $principal = User::factory()->create(['role' => UserRole::Kepsek]);
        $teacher = User::factory()->create(['role' => UserRole::Guru]);
        $other = User::factory()->create(['role' => UserRole::Guru]);
        $teacher->jurnalHarian()->create(['tanggal' => '2026-12-01', 'isi_kegiatan' => 'Belajar pecahan']);
        $other->jurnalHarian()->create(['tanggal' => '2026-12-02', 'isi_kegiatan' => 'Diskusi kelompok']);

        $this->actingAs($principal)->get(route('kepsek.dashboard', ['tanggal' => '2026-12-01']))
            ->assertOk()->assertSee('Belajar pecahan')->assertDontSee('Diskusi kelompok');
        $this->actingAs($other)->get(route('guru.dashboard'))
            ->assertOk()->assertSee('Diskusi kelompok')->assertDontSee('Belajar pecahan');
    }
}
