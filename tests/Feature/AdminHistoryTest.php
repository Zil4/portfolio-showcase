<?php

namespace Tests\Feature;

use App\Models\HistoryEntry;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\HistoryEntrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'kind' => 'education',
            'organization' => 'Kampus Contoh',
            'title' => 'Sistem Informasi',
            'period' => '2022 – 2026',
            'description' => 'Mempelajari data mining.',
            'gpa' => '3,67',
            'sort_order' => 5,
            'is_visible' => 0,
        ];
    }

    public function test_seed_preserves_history_order_and_does_not_duplicate_rows(): void
    {
        $this->seed(HistoryEntrySeeder::class);
        $this->seed(HistoryEntrySeeder::class);
        $profile = Profile::current();
        $this->assertCount(3, $profile->historyEntries);
        $this->assertTrue($profile->historyEntries->first()->profile->is($profile));
        $this->get('/')->assertOk()->assertSeeText('3,50 / 4,00')
            ->assertSeeTextInOrder(['Pustaka Demo', 'Studio Contoh', 'Kampus Contoh']);
    }

    public function test_admin_can_hide_publish_change_type_and_delete(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/history/create')->assertOk();
        $this->post('/admin/history', $this->data() + ['profile_id' => 999])->assertRedirectToRoute('admin.history.index');
        $entry = HistoryEntry::sole();
        $this->assertSame(1, $entry->profile_id);
        $path = '/admin/history/'.$entry->id;
        $this->get('/admin/history')->assertSeeText('Kampus Contoh');
        $this->get($path.'/edit')->assertOk()->assertSee('Kampus Contoh');
        $this->get('/')->assertDontSeeText('Kampus Contoh')->assertDontSeeText('3,67');
        $visible = [...$this->data(), 'is_visible' => 1];
        $this->put($path, $visible)->assertRedirectToRoute('admin.history.index');
        $this->get('/')->assertSeeText('Kampus Contoh')->assertSeeText('3,67 / 4,00');
        $this->put($path, [...$visible, 'kind' => 'work'])->assertSessionHasNoErrors();
        $this->assertNull($entry->refresh()->gpa);
        $this->get('/')->assertDontSeeText('3,67')->assertSeeText('Pengalaman kerja');
        $this->delete($path)->assertRedirectToRoute('admin.history.index');
        $this->assertDatabaseCount('history_entries', 0);
        $this->assertDatabaseCount('profiles', 1);
    }

    public function test_invalid_kind_and_gpa_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/history', ['kind' => 'invalid'])->assertSessionHasErrors(['kind', 'organization']);
        $this->post('/admin/history', [...$this->data(), 'gpa' => '4,01'])->assertSessionHasErrors('gpa');
        $this->assertDatabaseCount('history_entries', 0);
    }

    public function test_guest_and_regular_user_cannot_manage_history(): void
    {
        $entry = HistoryEntry::factory()->create();
        $this->get('/admin/history')->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->post('/admin/history', $this->data())->assertForbidden();
        $this->put('/admin/history/'.$entry->id, $this->data())->assertForbidden();
        $this->delete('/admin/history/'.$entry->id)->assertForbidden();
    }
}
