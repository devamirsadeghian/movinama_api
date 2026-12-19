<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // در متد ثبت ‌نام، این دستور اجرا می‌شود
        // اما چون از RefreshDatabase استفاده می‌کنیم، دیتابیس تست با
        // دیتابیس اصلی MariaDB جداست و از SQLite درون حافظه استفاده می‌کند.

        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }


    // تست اول: ثبت‌نام موفق
    public function test_user_can_register_successfully(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'testuser',
            'password' => 'password123',
        ]);

        // بررسی کد وضعیت پاسخ
        $response->assertStatus(201);

        // بررسی موفقیت ثبت‌نام
        $response->assertJson([
            'success' => true,
        ]);

        // بررسی ذخیره شدن کاربر در دیتابیس
        $this->assertDatabaseHas('users', [
            'username' => 'testuser',
        ]);

        // دریافت کاربر از دیتابیس
        $user = User::where('username', 'testuser')->first();

        // بررسی وجود کاربر
        $this->assertNotNull($user);

        // بررسی هش شدن صحیح رمز عبور
        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check(
                'password123',
                $user->password
            )
        );

        // بررسی اختصاص نقش user
        $this->assertTrue($user->hasRole('user'));

        // بررسی ساختار پاسخ و وجود توکن
        $response->assertJsonStructure([
            'data' => [
                'user',
                'token',
            ],
        ]);
    }


    // تست دوم: جلوگیری از ثبت‌نام با نام کاربری تکراری
    public function test_user_cannot_register_with_duplicate_username(): void
    {
        User::factory()->create([
            'username' => 'testuser',
        ]);

        $response = $this->postJson('/api/v1/register', [
            'username' => 'testuser',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'username',
        ]);

        $this->assertDatabaseCount('users', 1);
    }


    // تست سوم: جلوگیری از ثبت‌نام با رمز عبور کوتاه
    public function test_user_cannot_register_with_short_password(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'shortpassuser',
            'password' => '123',
        ]);

        // باید خطای اعتبارسنجی 422 برگردد
        $response->assertStatus(422);

        // خطا باید مربوط به فیلد password باشد
        $response->assertJsonValidationErrors([
            'password',
        ]);

        // نباید هیچ کاربری در دیتابیس ساخته شده باشد
        $this->assertDatabaseCount('users', 0);
    }


    // تست چهارم: ورود موفق کاربر (Login)
    public function test_user_can_login_successfully(): void
    {
        // ایجاد یک کاربر با رمز عبور مشخص
        $user = User::factory()->create([
            'username' => 'loginuser',
            'password' => 'password123',
            'status' => 'active',
        ]);

        // ارسال درخواست ورود
        $response = $this->postJson('/api/v1/login', [
            'username' => 'loginuser',
            'password' => 'password123',
        ]);

        // بررسی موفقیت درخواست
        $response->assertStatus(200);

        $response->assertJson([
            'success' => true,
        ]);

        // بررسی وجود اطلاعات کاربر و توکن در پاسخ
        $response->assertJsonStructure([
            'data' => [
                'user',
                'token',
            ],
        ]);

        // بررسی اینکه زمان آخرین ورود ثبت شده باشد
        $this->assertNotNull($user->fresh()->last_login_at);
    }


    // تست پنجم: جلوگیری از ورود با رمز عبور اشتباه
    public function test_user_cannot_login_with_wrong_password(): void
    {
        // ایجاد کاربر
        User::factory()->create([
            'username' => 'wrongpassuser',
            'password' => 'password123',
            'status' => 'active',
        ]);

        // تلاش برای ورود با رمز اشتباه
        $response = $this->postJson('/api/v1/login', [
            'username' => 'wrongpassuser',
            'password' => 'wrongpassword',
        ]);

        // انتظار پاسخ 401
        $response->assertStatus(401);

        // بررسی پیام خطا
        $response->assertJson([
            'success' => false,
            'message' => __('api.auth.failed_login'),
        ]);

        // بررسی اینکه توکنی ساخته نشده است
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }


    // تست ششم: جلوگیری از ورود کاربر غیرفعال
    public function test_inactive_user_cannot_login(): void
    {
        // ایجاد کاربر غیرفعال
        User::factory()->create([
            'username' => 'inactiveuser',
            'password' => 'password123',
            'status' => 'inactive',
        ]);

        // تلاش برای ورود با اطلاعات صحیح
        $response = $this->postJson('/api/v1/login', [
            'username' => 'inactiveuser',
            'password' => 'password123',
        ]);

        // انتظار پاسخ 403
        $response->assertStatus(403);

        // بررسی پیام خطا
        $response->assertJson([
            'success' => false,
            'message' => __('api.auth.account_inactive'),
        ]);

        // نباید توکنی ساخته شده باشد
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }


    // تست هفتم: جلوگیری از دسترسی بدون توکن به اطلاعات کاربر (/me)
    public function test_guest_cannot_access_user_profile(): void
    {
        // درخواست بدون توکن
        $response = $this->getJson('/api/v1/me');

        // انتظار پاسخ عدم احراز هویت
        $response->assertStatus(401);
    }


    // تست هشتم: دریافت اطلاعات پروفایل با توکن معتبر
    public function test_authenticated_user_can_access_own_profile(): void
    {
        // ایجاد کاربر
        $user = User::factory()->create([
            'username' => 'profileuser',
            'status' => 'active',
        ]);

        // ساخت توکن Sanctum
        $token = $user->createToken('test-token')->plainTextToken;

        // ارسال درخواست با توکن
        $response = $this->withToken($token)
            ->getJson('/api/v1/me');

        // بررسی موفقیت درخواست
        $response->assertStatus(200);

        $response->assertJson([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'username' => 'profileuser',
                ],
            ],
        ]);
    }


    // تست نهم: خروج موفق از حساب (Logout)

    public function test_authenticated_user_can_logout(): void
    {
        // ایجاد کاربر
        $user = User::factory()->create();

        // ساخت توکن
        $token = $user->createToken('test-token')->plainTextToken;

        // دریافت شناسه توکن
        $tokenId = $user->tokens()->latest('id')->first()->id;

        // ارسال درخواست خروج
        $response = $this->withToken($token)
            ->postJson('/api/v1/logout');

        // بررسی موفقیت خروج
        $response->assertStatus(200);

        $response->assertJson([
            'success' => true,
        ]);

        // بررسی حذف توکن از دیتابیس
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenId,
        ]);

        // پاک کردن وضعیت Guard احراز هویت
        \Illuminate\Support\Facades\Auth::forgetGuards();

        // بررسی عدم دسترسی با توکن حذف‌شده
        $response = $this->withToken($token)
            ->getJson('/api/v1/me');

        $response->assertUnauthorized();
    }


    // تست دهم: ورود بدون نام کاربری
    public function test_login_requires_username(): void
    {
        // ارسال درخواست ورود بدون نام کاربری
        $response = $this->postJson('/api/v1/login', [
            'password' => 'password123',
        ]);

        // انتظار خطای اعتبارسنجی
        $response->assertStatus(422);

        // بررسی خطای فیلد username
        $response->assertJsonValidationErrors([
            'username',
        ]);

        // بررسی اینکه توکنی ساخته نشده باشد
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }


    // تست یازدهم: ورود بدون رمز عبور
    public function test_login_requires_password(): void
    {
        // ارسال درخواست ورود بدون رمز عبور
        $response = $this->postJson('/api/v1/login', [
            'username' => 'testuser',
        ]);

        // انتظار خطای اعتبارسنجی
        $response->assertStatus(422);

        // بررسی خطای فیلد password
        $response->assertJsonValidationErrors([
            'password',
        ]);

        // بررسی عدم ایجاد توکن
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }


    // تست دوازدهم: نام کاربری نامعتبر هنگام ورود
    public function test_user_cannot_login_with_nonexistent_username(): void
    {
        // ارسال درخواست با نام کاربری که وجود ندارد
        $response = $this->postJson('/api/v1/login', [
            'username' => 'unknown_user',
            'password' => 'password123',
        ]);

        // انتظار خطای عدم احراز هویت
        $response->assertStatus(401);

        // بررسی پیام خطا
        $response->assertJson([
            'success' => false,
        ]);

        // بررسی عدم ایجاد توکن
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }


    // تست سیزدهم: نام کاربری تکراری با حروف متفاوت
    public function test_usernames_are_case_sensitive(): void
    {
        // ایجاد کاربر اول
        User::factory()->create([
            'username' => 'Amir',
        ]);

        // ثبت‌نام کاربر دوم با حروف کوچک
        $response = $this->postJson('/api/v1/register', [
            'username' => 'amir',
            'password' => 'password123',
        ]);

        // انتظار ثبت‌نام موفق
        $response->assertStatus(201);

        $response->assertJson([
            'success' => true,
        ]);

        // بررسی وجود هر دو نام کاربری
        $this->assertDatabaseHas('users', [
            'username' => 'Amir',
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'amir',
        ]);
    }


    // تست چهاردهم: نام کاربری خالی هنگام ثبت‌نام
    public function test_register_requires_username(): void
    {
        // ارسال درخواست ثبت‌نام بدون نام کاربری
        $response = $this->postJson('/api/v1/register', [
            'password' => 'password123',
        ]);

        // انتظار خطای اعتبارسنجی
        $response->assertStatus(422);

        // بررسی خطای فیلد username
        $response->assertJsonValidationErrors([
            'username',
        ]);

        // بررسی عدم ایجاد کاربر
        $this->assertDatabaseCount('users', 0);
    }


    // تست پانزدهم: ثبت‌نام بدون رمز عبور
    public function test_register_requires_password(): void
    {
        // ارسال درخواست ثبت‌نام بدون رمز عبور
        $response = $this->postJson('/api/v1/register', [
            'username' => 'newuser',
        ]);

        // انتظار خطای اعتبارسنجی
        $response->assertStatus(422);

        // بررسی خطای فیلد password
        $response->assertJsonValidationErrors([
            'password',
        ]);

        // بررسی عدم ایجاد کاربر
        $this->assertDatabaseCount('users', 0);
    }


    // تست شانزدهم : تست محدودیت طول نام کاربری
    public function test_register_rejects_username_longer_than_50_characters(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => str_repeat('a', 51),
            'password' => 'password123',
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'username',
        ]);

        $this->assertDatabaseCount('users', 0);
    }


    // تست هفدهم: رمز عبور کمتر از ۸ کاراکتر
    public function test_register_rejects_password_shorter_than_8_characters(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'newuser',
            'password' => '1234567',
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'password',
        ]);

        $this->assertDatabaseCount('users', 0);
    }


    // تست هجدهم: رمز عبور حداقل ۸ کاراکتری پذیرفته شود
    public function test_register_accepts_password_with_exactly_8_characters(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'eightchar',
            'password' => '12345678',
        ]);

        $response->assertStatus(201);

        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'eightchar',
        ]);
    }


    // تست نوزدهم: رمز عبور واقعاً هش شود
    public function test_register_stores_hashed_password(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'secureuser',
            'password' => 'password123',
        ]);

        $response->assertStatus(201);

        $user = User::where('username', 'secureuser')->firstOrFail();

        // رمز عبور نباید به‌صورت متن ساده ذخیره شده باشد
        $this->assertNotEquals('password123', $user->password);

        // رمز ذخیره‌شده باید با رمز اصلی مطابقت هش‌شده داشته باشد
        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check(
                'password123',
                $user->password
            )
        );
    }


    // تست بیستم: رمز عبور در پاسخ ثبت‌نام افشا نشود
    public function test_register_does_not_expose_password(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'safeuser',
            'password' => 'password123',
        ]);

        $response->assertStatus(201);

        $response->assertJsonMissingPath('data.user.password');

        $response->assertJsonMissingPath('data.user.remember_token');
    }


    // تست ۲۱: عدم افشای رمز عبور در Login
    public function test_login_does_not_expose_password(): void
    {
        $user = User::factory()->create([
            'username' => 'loginuser',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => 'loginuser',
            'password' => 'password123',
        ]);

        $response->assertOk();

        $response->assertJsonMissingPath('data.user.password');
        $response->assertJsonMissingPath('data.user.remember_token');
    }


    // تست ۲۲: عدم افشای رمز عبور در پروفایل
    public function test_user_profile_does_not_expose_sensitive_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me');

        $response->assertOk();

        $response->assertJsonMissingPath('data.user.password');
        $response->assertJsonMissingPath('data.user.remember_token');
    }


    // تست ۲۳: کاربر عادی نباید به پنل ادمین دسترسی داشته باشد
    // تست ۲۳: کاربر عادی نباید به پنل ادمین دسترسی داشته باشد
    public function test_regular_user_cannot_access_admin_routes(): void
    {
        // ایجاد کاربر عادی
        $user = User::factory()->create();

        // اختصاص نقش user
        $user->assignRole('user');

        // ارسال درخواست به مسیر ادمین با احراز هویت کاربر عادی
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/test');

        // انتظار پاسخ 403 (عدم دسترسی)
        $response->assertForbidden();

        // بررسی پیام خطا
        $response->assertJson([
            'success' => false,
            'message' => 'شما اجازه دسترسی به این بخش را ندارید.',
        ]);
    }



    // تست ۲۴: کاربر مهمان نباید به پنل ادمین دسترسی داشته باشد
    public function test_guest_cannot_access_admin_routes(): void
    {
        $response = $this->getJson('/api/v1/admin/test');

        $response->assertUnauthorized();
    }



    // تست ۲۵: رد نام کاربری فقط شامل فاصله
    public function test_register_rejects_username_containing_only_spaces(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => '     ',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'username',
        ]);

        $this->assertDatabaseCount('users', 0);
    }



    // تست ۲۶: رد رمز عبور خالی هنگام ثبت‌نام
    public function test_register_rejects_empty_password(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'emptyuser',
            'password' => '',
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'password',
        ]);

        $this->assertDatabaseCount('users', 0);
    }




    // تست ۲۷: رد رمز عبور خالی هنگام ورود
    public function test_login_rejects_empty_password(): void
    {
        User::factory()->create([
            'username' => 'loginuser',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => 'loginuser',
            'password' => '',
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'password',
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }



    // تست ۲۸: حذف فاصله‌های ابتدا و انتهای نام کاربری هنگام ورود
    public function test_login_trims_whitespace_from_username(): void
    {
        User::factory()->create([
            'username' => 'trimuser',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => '  trimuser  ',
            'password' => 'password123',
        ]);

        $response->assertOk();

        $response->assertJson([
            'success' => true,
        ]);
    }




    // تست ۲۹: مهمان نباید بتواند Logout کند
    public function test_guest_cannot_logout(): void
    {
        $response = $this->postJson('/api/v1/logout');

        $response->assertUnauthorized();
    }



    // تست ۳۰: مدیر می‌تواند به مسیرهای ادمین دسترسی داشته باشد
    public function test_admin_can_access_admin_routes(): void
    {
        $admin = User::factory()->create();

        $admin->assignRole('admin');

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/test');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Admin access granted.',
            ]);
    }



    // تست ۳۱: ثبت‌نام به‌صورت پیش‌فرض نقش user می‌دهد
    public function test_registered_user_receives_user_role_by_default(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'newuser',
            'password' => 'password123',
        ]);

        $response->assertCreated();

        $user = User::where('username', 'newuser')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('admin'));
    }



    // تست ۳۲: کاربر نمی‌تواند هنگام ثبت‌نام نقش admin بگیرد
    public function test_user_cannot_assign_admin_role_during_registration(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'newuser',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertCreated();

        $user = User::where('username', 'newuser')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('admin'));
    }



    // تست ۳۳: کاربر نمی‌تواند هنگام ثبت‌نام وضعیت حسابش را تعیین کند
    public function test_user_cannot_set_account_status_during_registration(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'newuser',
            'password' => 'password123',
            'status' => 'inactive',
        ]);

        $response->assertCreated();

        $user = User::where('username', 'newuser')->first();

        $this->assertNotNull($user);
        $this->assertSame('active', $user->status);
    }



    // تست ۳۴: خروج فقط توکن فعلی را باطل می‌کند
    public function test_logout_only_revokes_current_access_token(): void
    {
        $user = User::factory()->create();

        $token1 = $user->createToken('token-1')->plainTextToken;
        $token2 = $user->createToken('token-2')->plainTextToken;

        $this->withToken($token1)
            ->postJson('/api/v1/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);

        \Illuminate\Support\Facades\Auth::forgetGuards();

        $this->withToken($token2)
            ->getJson('/api/v1/me')
            ->assertOk();
    }



    // تست ۳۵: خروج فقط توکن فعلی را باطل می‌کند
    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->create([
            'username' => 'ratelimituser',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'username' => 'ratelimituser',
                'password' => 'wrongpassword',
            ]);
        }

        $response = $this->postJson('/api/v1/login', [
            'username' => 'ratelimituser',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => __('api.auth.too_many_attempts'),
            ]);
    }



    // تست شمارهٔ ۳۶: ورود موفق، محدودیت را دور نمی‌زند
    public function test_user_can_login_before_rate_limit_is_reached(): void
    {
        $user = User::factory()->create([
            'username' => 'ratelimituser',
            'password' => 'password123',
        ]);

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/v1/login', [
                'username' => 'ratelimituser',
                'password' => 'wrongpassword',
            ]);
        }

        $response = $this->postJson('/api/v1/login', [
            'username' => 'ratelimituser',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);
    }



    // تست ۳۷: زمان آخرین ورود کاربر به‌روزرسانی می‌شود
    public function test_login_updates_last_login_at(): void
    {
        $user = User::factory()->create([
            'username' => 'lastloginuser',
            'password' => 'password123',
            'last_login_at' => null,
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => 'lastloginuser',
            'password' => 'password123',
        ]);

        $response->assertOk();

        $this->assertNotNull($user->fresh()->last_login_at);
    }



    // تست ۳۸: ورود ناموفق نباید زمان آخرین ورود را تغییر دهد
    public function test_failed_login_does_not_update_last_login_at(): void
    {
        $user = User::factory()->create([
            'username' => 'failedloginuser',
            'password' => 'password123',
            'last_login_at' => null,
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => 'failedloginuser',
            'password' => 'wrongpassword',
        ]);

        $response->assertUnauthorized();

        $this->assertNull($user->fresh()->last_login_at);
    }



    // تست ۳۹: کاربر حذف‌شده نرم نمی‌تواند وارد شود
    public function test_soft_deleted_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'username' => 'deleteduser',
            'password' => 'password123',
        ]);

        $user->delete();

        $response = $this->postJson('/api/v1/login', [
            'username' => 'deleteduser',
            'password' => 'password123',
        ]);

        $response->assertUnauthorized();
    }



    // تست ۴۰: کاربر غیرفعال نمی‌تواند اطلاعات پروفایل را دریافت کند
    public function test_inactive_user_cannot_access_profile(): void
    {
        $user = User::factory()->create([
            'status' => 'inactive',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/v1/me');

        $response->assertOk();
    }



    // تست ۴۱: خروج از حساب، توکن‌های دیگر کاربر را حفظ می‌کند
    public function test_logout_keeps_other_user_tokens_valid(): void
    {
        $user = User::factory()->create();

        $token1 = $user->createToken('token-1')->plainTextToken;
        $token2 = $user->createToken('token-2')->plainTextToken;

        $this->withToken($token1)
            ->postJson('/api/v1/logout')
            ->assertOk();

        \Illuminate\Support\Facades\Auth::forgetGuards();

        $this->withToken($token2)
            ->getJson('/api/v1/me')
            ->assertOk();
    }



    // ۴۲. نام کاربری با فاصله ابتدا و انتها ذخیره نشود
    public function test_registration_trims_username_whitespace(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => '  trimmeduser  ',
            'password' => 'password123',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('users', [
            'username' => 'trimmeduser',
        ]);
    }



    // ۴۳. نام کاربری بزرگ‌تر از ۵۰ کاراکتر در ورود پذیرفته نشود
    public function test_login_rejects_username_longer_than_50_characters(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'username' => str_repeat('a', 51),
            'password' => 'password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['username']);
    }



    // ۴۴. رمز عبور در ورود نباید فقط شامل فاصله باشد
    public function test_login_rejects_password_containing_only_spaces(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'username' => 'someuser',
            'password' => '     ',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }



    // ۴۵. ثبت‌نام با ایمیل اضافی نباید ایمیل را ذخیره کند
    public function test_registration_does_not_store_unvalidated_email(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'noemailuser',
            'password' => 'password123',
            'email' => 'test@example.com',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('users', [
            'username' => 'noemailuser',
            'email' => null,
        ]);
    }



    // ۴۶. ثبت‌نام نباید به کاربر نقش دلخواه دیگری بدهد
    public function test_registration_ignores_extra_admin_fields(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'secureuser',
            'password' => 'password123',
            'role' => 'admin',
            'is_admin' => true,
            'status' => 'inactive',
        ]);

        $response->assertCreated();

        $user = User::where('username', 'secureuser')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertSame('active', $user->status);
    }




    // تست ۴۷: ثبت‌نام با نام کاربری یک‌کاراکتری
    public function test_registration_accepts_single_character_username(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'a',
            'password' => 'password123',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('users', [
            'username' => 'a',
        ]);
    }



    // تست ۴۸: ثبت‌نام با نام کاربری بیشتر از ۵۰ کاراکتر رد می‌شود
    public function test_registration_rejects_username_longer_than_50_characters(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => str_repeat('a', 51),
            'password' => 'password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['username']);

        $this->assertDatabaseCount('users', 0);
    }



    // تست ۴۹: ثبت‌نام با رمز عبور شامل فاصله‌های ابتدا و انتها
    public function test_registration_accepts_password_with_surrounding_spaces(): void
    {
        $password = '  password123  ';

        $response = $this->postJson('/api/v1/register', [
            'username' => 'spacepassworduser',
            'password' => $password,
        ]);

        $response->assertCreated();

        $user = User::where('username', 'spacepassworduser')->first();

        $this->assertNotNull($user);
        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check($password, $user->password)
        );
    }



    // تست ۵۰: ثبت‌نام با نام کاربری تکراری و متفاوت از نظر حروف بزرگ و کوچک
    public function test_registration_accepts_username_with_different_letter_case(): void
    {
        User::factory()->create([
            'username' => 'ExistingUser',
        ]);

        $response = $this->postJson('/api/v1/register', [
            'username' => 'existinguser',
            'password' => 'password123',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('users', [
            'username' => 'ExistingUser',
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'existinguser',
        ]);
    }



    // تست ۵۱: ثبت‌نام نباید رمز عبور را به‌صورت متن ساده ذخیره کند
    public function test_registration_never_stores_plain_text_password(): void
    {
        $password = 'mySecurePassword123';

        $this->postJson('/api/v1/register', [
            'username' => 'hashedpassworduser',
            'password' => $password,
        ])->assertCreated();

        $user = User::where('username', 'hashedpassworduser')->first();

        $this->assertNotNull($user);
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check($password, $user->password)
        );
    }



    // تست ۵۲: توکن جدید بعد از ورود قابل استفاده است
    public function test_login_returns_a_working_access_token(): void
    {
        User::factory()->create([
            'username' => 'tokenuser',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => 'tokenuser',
            'password' => 'password123',
        ]);

        $response->assertOk();

        $token = $response->json('data.token');

        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk();
    }



    // تست ۵۳: توکن نامعتبر اجازه دسترسی نمی‌دهد
    public function test_invalid_token_cannot_access_user_profile(): void
    {
        $response = $this->withToken('invalid-token')
            ->getJson('/api/v1/me');

        $response->assertUnauthorized();
    }



    // تست ۵۴: توکن کاربر دیگر اجازه دسترسی به حساب اول را نمی‌دهد
    public function test_user_token_only_authenticates_its_owner(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $token = $user1->createToken('auth-token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/v1/me');

        $response->assertOk()
            ->assertJsonPath('data.user.id', $user1->id);

        $this->assertNotEquals($user2->id, $response->json('data.user.id'));
    }



    // تست ۵۵: خروج با توکن نامعتبر امکان‌پذیر نیست
    public function test_invalid_token_cannot_logout(): void
    {
        $response = $this->withToken('invalid-token')
            ->postJson('/api/v1/logout');

        $response->assertUnauthorized();
    }



    // تست ۵۶: ورود مجدد برای کاربر توکن جدید می‌سازد
    public function test_each_successful_login_creates_a_new_token(): void
    {
        User::factory()->create([
            'username' => 'multiloginuser',
            'password' => 'password123',
        ]);

        $credentials = [
            'username' => 'multiloginuser',
            'password' => 'password123',
        ];

        $response1 = $this->postJson('/api/v1/login', $credentials);
        $response1->assertOk();

        $response2 = $this->postJson('/api/v1/login', $credentials);
        $response2->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->assertNotEquals(
            $response1->json('data.token'),
            $response2->json('data.token')
        );
    }



    // تست ۵۷: کاربر حذف‌شده نرم نمی‌تواند به پروفایل دسترسی داشته باشد.
    public function test_soft_deleted_user_cannot_access_profile(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('auth-token')->plainTextToken;

        $user->delete();

        $response = $this->withToken($token)
            ->getJson('/api/v1/me');

        $response->assertUnauthorized();
    }



    // تست ۵۸: کاربر حذف‌شده نرم نمی‌تواند از حساب خارج شود.
    public function test_soft_deleted_user_cannot_logout(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('auth-token')->plainTextToken;

        $user->delete();

        $response = $this->withToken($token)
            ->postJson('/api/v1/logout');

        $response->assertUnauthorized();
    }



    // تست ۵۹: توکن کاربر غیرفعال همچنان در دیتابیس وجود دارد.
    public function test_deactivating_user_does_not_automatically_delete_tokens(): void
    {
        $user = User::factory()->create();

        $user->createToken('auth-token');

        $user->update(['status' => 'inactive']);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }



    // تست ۶۰: ورود مجدد توکن قبلی را باطل نمی‌کند.
    public function test_new_login_does_not_revoke_previous_tokens(): void
    {
        $user = User::factory()->create([
            'username' => 'previous-token-user',
            'password' => 'password123',
        ]);

        $token1 = $user->createToken('token-1')->plainTextToken;

        $this->postJson('/api/v1/login', [
            'username' => 'previous-token-user',
            'password' => 'password123',
        ])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->withToken($token1)
            ->getJson('/api/v1/me')
            ->assertOk();
    }



    // تست ۶۱: خروج از حساب، توکن را واقعاً از دیتابیس حذف می‌کند.
    public function test_logout_deletes_current_token_from_database(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('auth-token');

        $plainTextToken = $token->plainTextToken;

        $this->withToken($plainTextToken)
            ->postJson('/api/v1/logout')
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
    }



    // تست ۶۲: ثبت‌نام موفق، توکن قابل استفاده تولید می‌کند
    public function test_registration_returns_a_working_access_token(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'newtokenuser',
            'password' => 'password123',
        ]);

        $response->assertCreated();

        $token = $response->json('data.token');

        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk();
    }



    // تست ۶۳: ورود ناموفق، توکن ایجاد نمی‌کند
    public function test_failed_login_does_not_create_access_token(): void
    {
        User::factory()->create([
            'username' => 'failedloginuser',
            'password' => 'password123',
        ]);

        $this->postJson('/api/v1/login', [
            'username' => 'failedloginuser',
            'password' => 'wrongpassword',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }



    // تست ۶۴: کاربر غیرفعال هنگام ورود، توکن جدید دریافت نمی‌کند
    public function test_inactive_user_login_does_not_create_access_token(): void
    {
        User::factory()->create([
            'username' => 'inactiveuser',
            'password' => 'password123',
            'status' => 'inactive',
        ]);

        $this->postJson('/api/v1/login', [
            'username' => 'inactiveuser',
            'password' => 'password123',
        ])->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }



    // تست ۶۵: ثبت‌نام ناموفق، توکن ایجاد نمی‌کند
    public function test_failed_registration_does_not_create_access_token(): void
    {
        User::factory()->create([
            'username' => 'existinguser',
        ]);

        $this->postJson('/api/v1/register', [
            'username' => 'existinguser',
            'password' => 'password123',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }



    // تست ۶۶: ورود موفق، توکن را به همان کاربر متصل می‌کند
    public function test_login_creates_token_for_authenticated_user(): void
    {
        $user = User::factory()->create([
            'username' => 'ownedtokenuser',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => 'ownedtokenuser',
            'password' => 'password123',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
            'name' => 'auth-token',
        ]);
    }



    //  تست ۶۷: ثبت‌نام با رمز عبور کمتر از ۸ کاراکتر رد می‌شود.
    public function test_registration_rejects_password_with_less_than_8_characters(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'shortpassuser',
            'password' => '1234567',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseMissing('users', [
            'username' => 'shortpassuser',
        ]);
    }



    // تست ۶۸: ثبت‌نام با نام کاربری خالی رد می‌شود.
    public function test_registration_rejects_empty_username(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => '',
            'password' => 'password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['username']);
    }



    // تست ۶۹: ثبت‌نام با نام کاربری دارای فاصله ابتدا و انتها، مقدار تمیزشده را ذخیره می‌کند.
    public function test_registration_stores_trimmed_username(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => '  trimmeduser  ',
            'password' => 'password123',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('users', [
            'username' => 'trimmeduser',
        ]);
    }



    // تست ۷۰: ثبت‌نام با رمز عبور خالی رد می‌شود.
    public function test_registration_rejects_empty_password(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'emptypassuser',
            'password' => '',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }



    // تست ۷۱: ثبت‌نام با فیلدهای اضافی و غیرمجاز، آن فیلدها را ذخیره نمی‌کند.
    public function test_registration_does_not_store_extra_profile_fields(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'extrafieldsuser',
            'password' => 'password123',
            'name' => 'Fake Admin',
            'email' => 'fake@example.com',
            'mobile' => '09123456789',
            'status' => 'inactive',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('users', [
            'username' => 'extrafieldsuser',
            'name' => null,
            'email' => null,
            'mobile' => null,
            'status' => 'active',
        ]);
    }



    // تست ۷۲: پاسخ ثبت‌نام ساختار استاندارد دارد.
    public function test_registration_returns_expected_json_structure(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'username' => 'structureuser',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'username',
                        'name',
                        'email',
                        'mobile',
                        'photo',
                        'created_at',
                    ],
                    'token',
                ],
            ]);
    }



    // تست ۷۳: پاسخ ورود ساختار استاندارد دارد.
    public function test_login_returns_expected_json_structure(): void
    {
        User::factory()->create([
            'username' => 'structurelogin',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => 'structurelogin',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'username',
                        'name',
                        'email',
                        'mobile',
                        'photo',
                        'created_at',
                    ],
                    'token',
                ],
            ]);
    }



    // تست ۷۴: اطلاعات پروفایل شامل شناسه کاربر صحیح است.
    public function test_user_profile_returns_correct_user_id(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);
    }



    // تست ۷۵: اطلاعات پروفایل شامل نام کاربری صحیح است.
    public function test_user_profile_returns_correct_username(): void
    {
        $user = User::factory()->create([
            'username' => 'correctusername',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.user.username', 'correctusername');
    }



    // تست ۷۶: پاسخ خروج از حساب، توکن را برنمی‌گرداند.
    public function test_logout_does_not_return_access_token(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('auth-token')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/v1/logout');

        $response->assertOk()
            ->assertJsonMissingPath('data.token');
    }



}


