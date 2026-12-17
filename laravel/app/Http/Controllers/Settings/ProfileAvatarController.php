<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\AvatarImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfileAvatarController extends Controller
{
    /**
     * Send the signed-in user's own picture.
     */
    public function show(Request $request): Response
    {
        $avatar = $request->user()->avatarImage;

        abort_if($avatar === null, 404);

        return response(base64_decode($avatar->image), 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            // The URL carries the picture's hash, so a new picture always gets a new URL.
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }

    /**
     * Add or replace the user's picture.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['bail', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
        ], [
            'avatar.mimes' => 'Choose a JPG, PNG or WebP picture.',
            'avatar.max' => 'The picture must be 2 MB or smaller.',
            'avatar.dimensions' => 'The picture must be at most 2048 × 2048 pixels.',
        ], ['avatar' => 'picture']);

        $image = AvatarImage::make($request->file('avatar')->getContent())
            ?? throw ValidationException::withMessages(['avatar' => 'This picture could not be read. Try another one.']);

        $user = $request->user();

        DB::transaction(function () use ($user, $image) {
            $user->avatarImage()->updateOrCreate([], ['image' => base64_encode($image)]);
            $user->forceFill(['avatar_hash' => substr(hash('sha256', $image), 0, 16)])->save();
        });

        return to_route('profile.edit');
    }

    /**
     * Remove the user's picture, so their initials are shown again.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user) {
            $user->avatarImage()->delete();
            $user->forceFill(['avatar_hash' => null])->save();
        });

        return to_route('profile.edit');
    }
}
