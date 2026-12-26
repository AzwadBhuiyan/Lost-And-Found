<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Who may change which post. Uses a temporary database in memory.
 */
class AccessControlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.admin_email' => 'admin@example.com']);

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            foreach (['title', 'description', 'location', 'category', 'status', 'phone', 'email', 'type'] as $column) {
                $table->string($column)->default('');
            }
            $table->dateTime('date')->nullable();
            foreach (['urgent', 'reported', 'show_email'] as $column) {
                $table->boolean($column)->default(false);
            }
        });
        Schema::create('user', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'email', 'password', 'phone'] as $column) {
                $table->string($column);
            }
        });
        DB::table('user')->insert(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x', 'phone' => '01700000001']);
        DB::table('posts')->insert(['id' => 1, 'title' => 'Lost wallet', 'status' => 'active', 'email' => 'owner@example.com']);
    }

    private function actAs(string $email): self
    {
        return $this->withSession(['user' => 'Test', 'email' => $email]);
    }

    private function post1(): ?object
    {
        return DB::table('posts')->find(1);
    }

    public function test_the_owner_can_delete_a_post()
    {
        $this->actAs('owner@example.com')->get('/delete/1');
        $this->assertNull($this->post1());
    }

    public function test_another_user_cannot_delete_it()
    {
        $this->actAs('other@example.com')->get('/delete/1');
        $this->assertNotNull($this->post1());
    }

    public function test_another_user_cannot_mark_it_as_found()
    {
        $this->actAs('other@example.com')->get('/found/1');
        $this->assertSame('active', $this->post1()->status);
    }

    public function test_another_user_cannot_edit_it()
    {
        $this->actAs('other@example.com')->post('/edit_post', [
            'id' => 1, 'name' => 'Changed', 'date' => '2022-08-01', 'description' => 'x',
            'division' => 'Dhaka', 'category' => 'Electronics', 'phone_number' => '0',
        ]);
        $this->assertSame('Lost wallet', $this->post1()->title);
    }

    /** @dataProvider adminPages */
    public function test_admin_pages_are_closed_to_everyone_else(string $page)
    {
        $this->get($page)->assertForbidden();
        $this->actAs('other@example.com')->get($page)->assertForbidden();
        $this->assertSame('active', $this->post1()->status);
    }

    public function adminPages(): array
    {
        return [
            'posts' => ['/admin_posts_dashboard'],
            'messages' => ['/admin_messages_dashboard'],
            'report' => ['/usage_report'],
            'archive' => ['/archive_post/1'],
            'make urgent' => ['/make_urgent/1'],
        ];
    }

    public function test_the_admin_can_archive_a_post()
    {
        $this->actAs('admin@example.com')->get('/archive_post/1')->assertRedirect();
        $this->assertSame('archived', $this->post1()->status);
    }

    public function test_nobody_can_register_with_the_address_of_the_admin()
    {
        $this->post('/register', [
            'name' => 'Intruder', 'email' => 'admin@example.com', 'phone' => '01700000002',
            'password' => 'secret', 'password_confirmation' => 'secret',
        ]);
        $this->assertNull(session('email'));
        $this->assertSame(1, DB::table('user')->where('email', 'admin@example.com')->count());
    }

    public function test_nobody_is_admin_when_no_admin_is_set()
    {
        config(['app.admin_email' => null]);
        $this->get('/admin_posts_dashboard')->assertForbidden();
    }
}
