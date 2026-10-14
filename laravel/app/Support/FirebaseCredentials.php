<?php

namespace App\Support;

/** Reads FIREBASE_CREDENTIALS the way kreait/laravel-firebase does: a JSON string, an absolute path, or a path relative to the project root. */
final class FirebaseCredentials
{
    public static function configured(): bool
    {
        $credentials = config('firebase.projects.app.credentials');
        if (! is_string($credentials) || trim($credentials) === '') {
            return false;
        }

        if (str_starts_with(ltrim($credentials), '{')) {
            return true;
        }

        return is_file(str_starts_with($credentials, '/') ? $credentials : base_path($credentials));
    }
}
