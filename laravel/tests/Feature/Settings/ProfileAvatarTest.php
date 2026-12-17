<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Models\UserAvatar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function imageTypes(): array
    {
        return ['jpg' => ['me.jpg'], 'png' => ['me.png'], 'webp' => ['me.webp']];
    }

    #[DataProvider('imageTypes')]
    public function test_a_picture_is_stored_as_a_small_square_jpeg(string $name)
    {
        $user = User::factory()->create();

        $this->upload($user, UploadedFile::fake()->image($name, 900, 600))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/profile');

        $response = $this->get($user->refresh()->avatarUrl())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        [$width, $height, $type] = getimagesizefromstring($response->getContent());
        $this->assertSame([256, 256, IMAGETYPE_JPEG], [$width, $height, $type]);
    }

    public function test_the_picture_url_is_shared_with_every_page()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings/profile')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.avatar', null));

        $this->upload($user, UploadedFile::fake()->image('me.jpg'));

        $this->get('/settings/profile')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.avatar', $user->refresh()->avatarUrl()));
    }

    public function test_a_new_picture_replaces_the_old_one_and_changes_the_url()
    {
        $user = User::factory()->create();

        $this->upload($user, UploadedFile::fake()->createWithContent('a.png', $this->png(255, 0, 0)));
        $first = $user->refresh()->avatarUrl();
        $this->upload($user, UploadedFile::fake()->createWithContent('b.png', $this->png(0, 0, 255)));

        $this->assertNotSame($first, $user->refresh()->avatarUrl());
        $this->assertSame(1, UserAvatar::count());
    }

    public function test_the_picture_can_be_removed()
    {
        $user = User::factory()->create();
        $this->upload($user, UploadedFile::fake()->image('me.jpg'));

        $this->delete('/settings/profile/avatar')->assertRedirect('/settings/profile');

        $this->assertNull($user->refresh()->avatarUrl());
        $this->assertSame(0, UserAvatar::count());
        $this->get('/settings/profile/avatar')->assertNotFound();
    }

    public function test_files_that_are_not_usable_pictures_are_rejected()
    {
        $user = User::factory()->create();

        $files = [
            'text' => UploadedFile::fake()->createWithContent('me.jpg', 'not a picture'),
            'svg' => UploadedFile::fake()->createWithContent('me.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            'too heavy' => UploadedFile::fake()->image('me.jpg')->size(2049),
            'too many pixels' => UploadedFile::fake()->image('me.png', 2049, 10),
            'broken' => UploadedFile::fake()->createWithContent('me.png', substr($this->png(255, 0, 0), 0, 40)),
            'missing' => null,
        ];

        foreach ($files as $case => $file) {
            $response = $this->upload($user, $file);
            $this->assertTrue($response->getSession()->get('errors')?->has('avatar') ?? false, $case);
            $this->assertNull($user->refresh()->avatarUrl(), $case);
        }
    }

    public function test_users_only_ever_see_their_own_picture()
    {
        $owner = User::factory()->create();
        $this->upload($owner, UploadedFile::fake()->image('me.jpg'));

        $this->actingAs(User::factory()->create())->get($owner->refresh()->avatarUrl())->assertNotFound();
    }

    public function test_guests_cannot_use_the_picture_routes()
    {
        $this->get('/settings/profile/avatar')->assertRedirect('/login');
        $this->post('/settings/profile/avatar')->assertRedirect('/login');
        $this->delete('/settings/profile/avatar')->assertRedirect('/login');
    }

    public function test_deleting_the_account_deletes_the_picture()
    {
        $user = User::factory()->create();
        $this->upload($user, UploadedFile::fake()->image('me.jpg'));

        $this->delete('/settings/profile', ['password' => 'password']);

        $this->assertSame(0, UserAvatar::count());
    }

    private function upload(User $user, ?UploadedFile $file)
    {
        return $this->actingAs($user)->from('/settings/profile')->post('/settings/profile/avatar', ['avatar' => $file]);
    }

    private function png(int $red, int $green, int $blue): string
    {
        $image = imagecreatetruecolor(20, 20);
        imagefill($image, 0, 0, imagecolorallocate($image, $red, $green, $blue));
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
