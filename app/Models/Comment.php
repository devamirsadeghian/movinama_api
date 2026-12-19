<?php

namespace App\Models;

use App\Enums\CommentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;

class Comment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'body',
        'status',
        'user_id',
        'movie_id',
        'parent_id',
    ];

    protected $casts = [
        'status' => CommentStatus::class,
    ];

    // Relationships

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    // تعداد نظرات کاربران در انتظار تأیید

    public static function getAllUserCommentDraft(): int
    {
        return self::query()
            ->whereNull('parent_id')
            ->where('status', CommentStatus::draft->value)
            ->count();
    }

    // دریافت نظرات اصلی کاربران

    public static function getAllUserComment()
    {
        return self::query()
            ->whereNull('parent_id')
            ->orderByRaw('status = ? DESC', [
                CommentStatus::draft->value,
            ])
            ->paginate(15);
    }

    // دریافت پاسخ‌های مدیر

    public static function getAllAdminComment()
    {
        return self::query()
            ->whereNotNull('parent_id')
            ->orderByRaw('status = ? DESC', [
                CommentStatus::draft->value,
            ])
            ->paginate(15);
    }

    // دریافت یک نظر

    public static function getComment(int $id): self
    {
        return self::query()->findOrFail($id);
    }

    // ثبت نظر کاربر

    public static function createUserComment(Request $request, User $user, Movie $movie): self {
        return self::create([
            'body' => $request->input('body'),
            'status' => CommentStatus::draft,
            'user_id' => $user->id,
            'movie_id' => $movie->id,
            'parent_id' => null,
        ]);
    }

    // ثبت پاسخ مدیر

    public static function createAdminComment(
        Request $request,
        User $admin,
        Comment $comment
    ): self {
        return self::create([
            'body' => $request->input('body'),
            'status' => CommentStatus::accept,
            'user_id' => $admin->id,
            'movie_id' => $comment->movie_id,
            'parent_id' => $comment->id,
        ]);
    }
    // درکنترلر بنویس
    //    if (! $request->user()->hasRole('admin')) {
    //    abort(403);
    //    }
}
