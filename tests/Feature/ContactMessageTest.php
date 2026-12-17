<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return ['name' => 'Dina', 'email' => 'dina@example.test', 'message' => 'Bisa diskusi tentang dashboard?'];
    }

    public function test_visitor_can_submit_an_unread_message(): void
    {
        $this->get('/')->assertOk()->assertSee(route('contact.store'));
        $this->post('/contact', $this->data() + ['read_at' => now()])
            ->assertRedirect(route('home').'#contact-form')->assertSessionHas('contact_status');
        $this->assertDatabaseHas('contact_messages', $this->data() + ['read_at' => null]);
        $this->get('/')->assertSeeText('Terima kasih!')->assertDontSeeText($this->data()['message']);
    }

    public function test_invalid_input_is_preserved_and_rate_limit_prevents_extra_saves(): void
    {
        $this->post('/contact', ['email' => 'invalid', 'message' => str_repeat('a', 2001)])
            ->assertSessionHasErrors(['name', 'email', 'message'])->assertSessionHasInput('email', 'invalid');
        $this->assertDatabaseCount('contact_messages', 0);
        for ($i = 0; $i < 4; $i++) {
            $this->post('/contact', $this->data())->assertSessionHas('contact_status');
        }
        $this->post('/contact', $this->data())->assertSessionHasErrors('contact')
            ->assertSessionHasInput('message', $this->data()['message']);
        $this->assertDatabaseCount('contact_messages', 4);
    }

    public function test_admin_can_read_filter_change_status_and_delete(): void
    {
        $entry = ContactMessage::factory()->create(['message' => '<b>Halo</b>']);
        $path = '/admin/messages/'.$entry->id;
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin')->assertSeeText('1 pesan belum dibaca');
        $this->get('/admin/messages')->assertSeeText($entry->name);
        $this->get($path)->assertOk()->assertSee('<b>Halo</b>')->assertDontSee('<b>Halo</b>', false);
        $this->assertNull($entry->refresh()->read_at);
        $this->patch($path, ['read' => 1])->assertRedirect($path);
        $this->assertNotNull($entry->refresh()->read_at);
        $this->get('/admin/messages?unread=1')->assertDontSeeText($entry->name);
        $this->get('/admin')->assertSeeText('0 pesan belum dibaca');
        $this->patch($path, ['read' => 0])->assertRedirect($path);
        $this->assertNull($entry->refresh()->read_at);
        $this->delete($path)->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('contact_messages', 1);
        $this->delete($path, ['confirm' => 'on'])->assertRedirectToRoute('admin.messages.index');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_inbox_paginates_newest_first(): void
    {
        $first = ContactMessage::factory()->create(['name' => 'Pengirim Pertama']);
        ContactMessage::factory()->count(10)->create();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/messages')->assertDontSeeText($first->name)->assertSeeText('Berikutnya');
        $this->get('/admin/messages?page=2')->assertSeeText($first->name);
    }

    public function test_messages_are_private_to_admin(): void
    {
        $entry = ContactMessage::factory()->create();
        $path = '/admin/messages/'.$entry->id;
        $this->get('/admin/messages')->assertRedirectToRoute('admin.login');
        $this->get($path)->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->get('/admin/messages')->assertForbidden();
        $this->get($path)->assertForbidden();
        $this->patch($path, ['read' => 1])->assertForbidden();
        $this->delete($path, ['confirm' => 'on'])->assertForbidden();
        $this->assertNull($entry->refresh()->read_at);
    }
}
