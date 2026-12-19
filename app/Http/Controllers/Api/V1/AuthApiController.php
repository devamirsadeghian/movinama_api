<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UsersStatus;
use App\Http\Resources\UserResource;
use App\Support\Keys;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * @group Authentication
 *
 * APIs for user authentication and registration
 */
class AuthApiController
{
    use ApiResponse;

    /**
     * Login
     *
     * ورود کاربر با نام کاربری و رمز عبور.
     *
     * @bodyParam username string required نام کاربری. Example: amir
     * @bodyParam password string required رمز عبور. Example: password123
     *
     * @response 200 {
     *   "success": true,
     *   "message": "ورود با موفقیت انجام شد.",
     *   "data": {
     *     "user": {
     *       "id": 1,
     *       "username": "amir"
     *     },
     *     "token": "1|example-token"
     *   }
     * }
     *
     * @response 401 {
     *   "success": false,
     *   "message": "نام کاربری یا رمز عبور اشتباه است."
     * }
     *
     * @response 403 {
     *   "success": false,
     *   "message": "حساب کاربری شما غیرفعال است."
     * }
     *
     * @response 422 {
     *   "message": "The username field is required.",
     *   "errors": {
     *     "username": ["The username field is required."]
     *   }
     * }
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $validated['username'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return $this->error(__('api.auth.failed_login'), 401);
        }

        if ($user->status !== UsersStatus::active->value) {
            return $this->error(__('api.auth.account_inactive'), 403);
        }

        $user->update([
            'last_login_at' => now(),
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->success(__('api.auth.login'), [
            Keys::user => new UserResource($user),
            'token' => $token,
        ], 200);
    }


    /**
     * Register
     *
     * ایجاد حساب کاربری جدید و دریافت توکن احراز هویت.
     * نقش user به‌صورت خودکار به کاربر اختصاص داده می‌شود.
     *
     * @bodyParam username string required نام کاربری یکتا، حداکثر ۵۰ کاراکتر. Example: amir
     * @bodyParam password string required رمز عبور با حداقل ۸ کاراکتر. Example: password123
     *
     * @response 201 {
     *   "success": true,
     *   "message": "ثبت‌نام با موفقیت انجام شد.",
     *   "data": {
     *     "user": {
     *       "id": 1,
     *       "username": "amir"
     *     },
     *     "token": "1|example-token"
     *   }
     * }
     *
     * @response 422 {
     *   "message": "The username has already been taken.",
     *   "errors": {
     *     "username": [
     *       "The username has already been taken."
     *     ]
     *   }
     * }
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::createUser((object) $validated);

        $user->assignRole('user');

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->success(__('api.auth.register'), [
            Keys::user => new UserResource($user),
            'token' => $token,
        ], 201);
    }


    /**
     * Logout
     *
     * خروج کاربر و حذف توکن فعلی احراز هویت.
     *
     * @response 200 {
     *   "success": true,
     *   "message": "خروج با موفقیت انجام شد."
     * }
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(__('api.auth.logout'));
    }

    /**
     * Get authenticated user
     *
     * دریافت اطلاعات کاربر واردشده.
     *
     * @response 200 {
     *   "success": true,
     *   "message": "اطلاعات کاربر دریافت شد.",
     *   "data": {
     *     "user": {
     *       "id": 1,
     *       "username": "amir"
     *     }
     *   }
     * }
     */
    public function me(Request $request)
    {
        return $this->success(__('api.auth.user_info'), [
            Keys::user => new UserResource($request->user()),
        ]);
    }
}
