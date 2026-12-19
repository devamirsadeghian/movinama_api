<?php

namespace App\Models;

use App\Enums\UsersStatus;
use App\Http\Resources\UserResource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'mobile',
        'email',
        'photo',
        'password',
        'status',
        'last_login_at',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Relationships

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function watchlist(): BelongsToMany
    {
        return $this->belongsToMany(Movie::class, 'watchlists')
            ->withTimestamps();
    }

    public function watchHistories(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    // User management

    public static function changeUserStatus($id)
    {
        $user = self::query()->findOrFail($id);

        $newStatus = $user->status === UsersStatus::active->value
            ? UsersStatus::inactive->value
            : UsersStatus::active->value;

        $user->update([
            'status' => $newStatus,
        ]);

        return $user;
    }

    public static function saveImage($file)
    {
        if (!$file) {
            return null;
        }

        $directory = public_path('admin/user/');

        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $filename = uniqid() . '.' . $file->extension();

        $file->move($directory, $filename);

        return $filename;
    }

    public static function getAllUsers()
    {
        return self::query()->paginate(15);
    }

    public static function getUser($id)
    {
        return self::query()->find($id);
    }

    public static function getAllUsersResource()
    {
        return UserResource::collection(
            self::query()->get()
        );
    }

    public static function createUserByAdmin($request)
    {
        $image = $request->hasFile('photo')
            ? self::saveImage($request->file('photo'))
            : null;

        return self::query()->create([
            'name' => $request->name,
            'username' => $request->username,
            'mobile' => $request->mobile,
            'password' => $request->password,
            'photo' => $image,
        ]);
    }

    public static function updateUserByAdmin($request, $user)
    {
        if ($request->hasFile('photo')) {
            $oldPicture = public_path('admin/user/' . $user->photo);

            if ($user->photo && File::exists($oldPicture)) {
                File::delete($oldPicture);
            }

            $image = self::saveImage($request->file('photo'));
        } else {
            $image = $user->photo;
        }

        $data = [
            'name' => $request->name,
            'username' => $request->username,
            'mobile' => $request->mobile,
            'photo' => $image,
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $user->update($data);

        return $user;
    }

    public static function createUser($request)
    {
        return self::query()->create([
            'username' => $request->username,
            'password' => $request->password,
        ]);
    }

    public static function updateUser($request, $user)
    {
        $data = [
            'username' => $request->username,
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $user->update($data);

        return $user;
    }

    public static function updateUserInfo($request, $user)
    {
        if ($request->hasFile('photo')) {
            $oldPicture = public_path('admin/user/' . $user->photo);

            if ($user->photo && File::exists($oldPicture)) {
                File::delete($oldPicture);
            }

            $image = self::saveImage($request->file('photo'));
        } else {
            $image = $user->photo;
        }

        $user->update([
            'name' => $request->name,
            'username' => $request->username,
            'photo' => $image,
        ]);

        return $user;
    }

    public static function deleteUser($user)
    {
        $user->delete();

        return $user;
    }
}
