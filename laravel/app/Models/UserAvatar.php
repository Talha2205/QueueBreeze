<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A user's profile picture. It lives in the database because the hosts we deploy to don't keep files on disk. */
class UserAvatar extends Model
{
    protected $fillable = ['image'];
}
