<?php

namespace Tests\Unit\Cars;

use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarControllerTest extends TestCase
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

    public function test_update_changes_title_and_redirects_back()
    {
        $car = Car::create(['title' => 'Cobalt']);

        $response = $this->from(route('add', ['tab' => 'car']))
            ->put(route('cars.update', $car), ['title' => 'Nexia']);

        $response->assertRedirect(route('add', ['tab' => 'car']));
        $response->assertSessionHas('success', 'Марка авто обновлена');
        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'title' => 'Nexia',
        ]);
    }

    public function test_update_replaces_image_and_deletes_old_one()
    {
        Storage::fake('public');
        Storage::disk('public')->put('cars/old.jpg', 'old');

        $car = Car::create([
            'title' => 'Cobalt',
            'image' => 'cars/old.jpg',
        ]);

        $response = $this->from(route('add', ['tab' => 'car']))
            ->put(route('cars.update', $car), [
                'title' => 'Cobalt',
                'image' => UploadedFile::fake()->create('new.jpg', 100, 'image/jpeg'),
            ]);

        $response->assertRedirect(route('add', ['tab' => 'car']));
        $response->assertSessionHasNoErrors();

        $car->refresh();
        $this->assertNotEquals('cars/old.jpg', $car->image);
        Storage::disk('public')->assertMissing('cars/old.jpg');
        Storage::disk('public')->assertExists($car->image);
    }

    public function test_update_without_image_keeps_existing_image()
    {
        Storage::fake('public');
        Storage::disk('public')->put('cars/old.jpg', 'old');

        $car = Car::create([
            'title' => 'Cobalt',
            'image' => 'cars/old.jpg',
        ]);

        $response = $this->from(route('add', ['tab' => 'car']))
            ->put(route('cars.update', $car), ['title' => 'Nexia']);

        $response->assertSessionHasNoErrors();

        $car->refresh();
        $this->assertEquals('Nexia', $car->title);
        $this->assertEquals('cars/old.jpg', $car->image);
        Storage::disk('public')->assertExists('cars/old.jpg');
    }

    public function test_update_requires_title()
    {
        $car = Car::create(['title' => 'Cobalt']);

        $response = $this->from(route('add', ['tab' => 'car']))
            ->put(route('cars.update', $car), ['title' => '']);

        $response->assertSessionHasErrors('title');
        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'title' => 'Cobalt',
        ]);
    }

    public function test_update_rejects_non_image_file()
    {
        Storage::fake('public');

        $car = Car::create(['title' => 'Cobalt']);

        $response = $this->from(route('add', ['tab' => 'car']))
            ->put(route('cars.update', $car), [
                'title' => 'Cobalt',
                'image' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            ]);

        $response->assertSessionHasErrors('image');
        $this->assertNull($car->fresh()->image);
    }

    public function test_guest_cannot_update_car()
    {
        $car = Car::create(['title' => 'Cobalt']);

        $this->app['auth']->guard()->logout();

        $response = $this->put(route('cars.update', $car), ['title' => 'Nexia']);

        $response->assertRedirect(route('login'));
    }
}
