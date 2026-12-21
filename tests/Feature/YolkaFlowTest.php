<?php

namespace Tests\Feature;

use App\Http\Controllers\SnowballController;
use App\Models\Photo;
use App\Models\Snowball;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class YolkaFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['yolka.auto_approve' => false]);
    }

    public function test_guest_photo_waits_for_approval_then_appears_on_tree(): void
    {
        Storage::fake('public');
        config(['yolka.admin_password' => 'secret']);

        $this->post('/join', [
            'photo' => UploadedFile::fake()->image('selfie.jpg', 800, 600),
            'consent' => '1',
        ])->assertRedirect('/join');

        $photo = Photo::firstOrFail();
        $this->assertSame(Photo::STATUS_PENDING, $photo->status);
        $this->getJson('/tree/feed')->assertExactJson([]);

        $this->post('/admin/login', ['password' => 'secret'])->assertRedirect('/admin');
        $this->post("/admin/photos/{$photo->id}/approve")->assertRedirect();

        $this->getJson('/tree/feed')->assertJsonCount(1)->assertJsonPath('0.id', $photo->id);
    }

    public function test_consent_is_required(): void
    {
        Storage::fake('public');

        $this->post('/join', ['photo' => UploadedFile::fake()->image('a.jpg')])
            ->assertSessionHasErrors('consent');

        $this->assertSame(0, Photo::count());
    }

    public function test_admin_hides_pending_section_when_auto_approve_is_on(): void
    {
        $this->withSession(['yolka_admin' => true]);

        config(['yolka.auto_approve' => true]);
        $this->get('/admin')->assertOk()->assertDontSee('Yoxlama gözləyənlər');

        config(['yolka.auto_approve' => false]);
        $this->get('/admin')->assertOk()->assertSee('Yoxlama gözləyənlər');
    }

    public function test_wish_is_saved_and_shown_in_ticker(): void
    {
        Storage::fake('public');
        config(['yolka.auto_approve' => true]);

        $this->postJson('/join', [
            'photo' => UploadedFile::fake()->image('selfie.jpg'),
            'consent' => '1',
            'wish' => '  Yeni iliniz   mübarək!  ',
        ])->assertOk();

        $this->assertSame('Yeni iliniz mübarək!', Photo::firstOrFail()->wish);
        $this->getJson('/tree/feed')->assertJsonPath('0.wish', 'Yeni iliniz mübarək!');
        $this->getJson('/tree/state')->assertJsonPath('wishes', ['Yeni iliniz mübarək!']);
    }

    public function test_long_wish_is_rejected(): void
    {
        Storage::fake('public');

        $this->postJson('/join', [
            'photo' => UploadedFile::fake()->image('selfie.jpg'),
            'consent' => '1',
            'wish' => str_repeat('ə', 81),
        ])->assertUnprocessable()->assertJsonValidationErrors(['wish']);

        $this->assertSame(0, Photo::count());
    }

    public function test_guest_throws_snowball_from_own_ball_and_screen_receives_it(): void
    {
        Storage::fake('public');
        config(['yolka.auto_approve' => true]);
        $this->postJson('/join', ['photo' => UploadedFile::fake()->image('a.jpg'), 'consent' => '1'])->assertOk();
        $photo = Photo::firstOrFail();

        $last = $this->getJson('/tree/state')->assertJsonPath('snowballs', [])->json('last_snowball');

        $this->postJson('/snowball')->assertOk();

        $this->getJson('/tree/state?after='.$last)
            ->assertJsonCount(1, 'snowballs')
            ->assertJsonPath('snowballs.0.photo_id', $photo->id);
    }

    public function test_snowball_requires_own_photo_on_tree(): void
    {
        $this->postJson('/snowball')->assertUnprocessable();

        $pending = Photo::factory()->create();
        $this->withSession([SnowballController::SESSION_KEY => $pending->id])
            ->postJson('/snowball')
            ->assertUnprocessable();

        $this->assertSame(0, Snowball::count());
    }

    public function test_snowballs_are_rate_limited_per_ball(): void
    {
        $photo = Photo::factory()->onTree()->create();
        $this->withSession([SnowballController::SESSION_KEY => $photo->id]);

        $this->postJson('/snowball')->assertOk();
        $this->postJson('/snowball')->assertTooManyRequests();

        $this->assertSame(1, Snowball::count());
    }

    public function test_admin_requires_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_reject_deletes_photo_and_file(): void
    {
        Storage::fake('public');
        $this->withSession(['yolka_admin' => true]);

        $this->post('/join', [
            'photo' => UploadedFile::fake()->image('a.jpg'),
            'consent' => '1',
        ]);
        $photo = Photo::firstOrFail();
        Storage::disk('public')->assertExists($photo->path);

        $this->post("/admin/photos/{$photo->id}/reject");

        $this->assertSame(0, Photo::count());
        Storage::disk('public')->assertMissing($photo->path);
    }

    public function test_json_upload_returns_ok_and_stores_square_photo(): void
    {
        Storage::fake('public');

        $this->postJson('/join', [
            'photo' => UploadedFile::fake()->image('selfie.jpg', 900, 600),
            'consent' => '1',
        ])->assertOk()->assertJson(['ok' => true]);

        $photo = Photo::firstOrFail();
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($photo->path));
        $this->assertSame([500, 500], [$width, $height]);
    }

    public function test_photo_appears_on_tree_immediately_when_auto_approve_is_on(): void
    {
        Storage::fake('public');
        config(['yolka.auto_approve' => true]);

        $this->postJson('/join', [
            'photo' => UploadedFile::fake()->image('selfie.jpg'),
            'consent' => '1',
        ])->assertOk();

        $this->assertSame(Photo::STATUS_APPROVED, Photo::firstOrFail()->status);
        $this->getJson('/tree/feed')->assertJsonCount(1);
    }

    public function test_tree_page_marks_only_the_uploaders_own_ball(): void
    {
        Storage::fake('public');
        config(['yolka.auto_approve' => true]);

        $this->get('/tree')->assertOk()->assertSee('const myPhotoId=null;', false);

        $this->postJson('/join', ['photo' => UploadedFile::fake()->image('a.jpg'), 'consent' => '1'])->assertOk();

        $this->get('/tree')->assertSee('const myPhotoId='.Photo::firstOrFail()->id.';', false);
    }

    public function test_photos_go_to_configured_disk_and_use_its_url(): void
    {
        Storage::fake('public');
        Storage::fake('s3');
        config(['yolka.photos_disk' => 's3', 'yolka.auto_approve' => true]);

        $this->postJson('/join', [
            'photo' => UploadedFile::fake()->image('selfie.jpg'),
            'consent' => '1',
        ])->assertOk();

        $photo = Photo::firstOrFail();
        Storage::disk('s3')->assertExists($photo->path);
        Storage::disk('public')->assertMissing($photo->path);
        $this->getJson('/tree/feed')->assertJsonPath('0.url', Storage::disk('s3')->url($photo->path));

        $photo->purge();
        Storage::disk('s3')->assertMissing($photo->path);
    }
}
