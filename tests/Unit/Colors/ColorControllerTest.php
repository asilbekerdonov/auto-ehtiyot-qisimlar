<?php

namespace Tests\Unit\Colors;

use App\Models\Color;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ColorControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::create([
            'username' => 'testuser',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($user);
    }

    public function test_store_creates_color_and_redirects_back()
    {
        $response = $this->from(route('add', ['tab' => 'color']))
            ->post(route('colors.store'), ['title' => 'Красный']);

        $response->assertRedirect(route('add', ['tab' => 'color']));
        $response->assertSessionHas('success', 'Цвет добавлен');
        $this->assertDatabaseHas('colors', ['title' => 'Красный']);
    }

    public function test_store_requires_title()
    {
        $response = $this->from(route('add', ['tab' => 'color']))
            ->post(route('colors.store'), ['title' => '']);

        $response->assertSessionHasErrors('title');
        $this->assertDatabaseCount('colors', 0);
    }

    public function test_destroy_deletes_color_and_redirects_back()
    {
        $color = Color::create(['title' => 'Красный']);

        $response = $this->from(route('add', ['tab' => 'color']))
            ->delete(route('colors.destroy', $color));

        $response->assertRedirect(route('add', ['tab' => 'color']));
        $response->assertSessionHas('success', 'Цвет удалён');
        $this->assertDatabaseMissing('colors', ['id' => $color->id]);
    }

    public function test_guest_cannot_store_color()
    {
        $this->app['auth']->guard()->logout();

        $response = $this->post(route('colors.store'), ['title' => 'Красный']);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('colors', 0);
    }

    public function test_guest_cannot_destroy_color()
    {
        $color = Color::create(['title' => 'Красный']);

        $this->app['auth']->guard()->logout();

        $response = $this->delete(route('colors.destroy', $color));

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('colors', ['id' => $color->id]);
    }
}
