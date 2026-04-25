<?php

namespace App\Models;

use App\Casts\EncryptedDate;
use App\Enums\CompanyTypeEnum;
use App\Enums\RolesEnum;
use App\Notifications\CustomResetPassword;
use App\Notifications\CustomVerifyEmail;
use App\Observers\UserObserver;
use App\Traits\BootedMethodOfModel;
use App\Traits\DefaultMediaConversion;
use App\Traits\HasPoints;
use App\Traits\HasUlid;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Cog\Contracts\Love\Reacterable\Models\Reacterable as ReacterableInterface;
use Cog\Laravel\Love\Reacterable\Models\Traits\Reacterable;
use Database\Factories\UserFactory;
use DateTimeInterface;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Shetabit\Visitor\Traits\Visitor;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $email
 * @property-read Company|null $company
 * @property-read bool $is_super_admin
 * @property-read bool $isSuperAdmin
 * @property mixed $birthday
 * @property-read User|null $createdUser
 * @property-read string $avatar_url
 * @property-read bool $can_access_forum
 * @property-read int $total_points
 * @property-read \Cog\Laravel\Love\Reacter\Models\Reacter|null $loveReacter
 * @property-read \Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection<int, Media> $media
 * @property-read int|null $media_count
 * @property-read \Illuminate\Notifications\DatabaseNotificationCollection<int, \Illuminate\Notifications\DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Role> $roles
 * @property-read int|null $roles_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Sanctum\PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @property-read User|null $updatedUser
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Shetabit\Visitor\Models\Visit> $visits
 * @property-read int|null $visits_count
 * @method static Builder<static>|User birthdayInMonth(int $month)
 * @method static Builder<static>|User birthdayToday(?\DateTimeInterface $date = null)
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static Builder<static>|User newModelQuery()
 * @method static Builder<static>|User newQuery()
 * @method static Builder<static>|User online(int $seconds = 180)
 * @method static Builder<static>|User onlyTrashed()
 * @method static Builder<static>|User permission($permissions, $without = false)
 * @method static Builder<static>|User query()
 * @method static Builder<static>|User role($roles, $guard = null, $without = false)
 * @method static Builder<static>|User whereUlid(string $ulid)
 * @method static Builder<static>|User withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|User withoutPermission($permissions)
 * @method static Builder<static>|User withoutRole($roles, $guard = null)
 * @method static Builder<static>|User withoutTrashed()
 * @mixin \Eloquent
 */
#[ObservedBy([UserObserver::class])]
class User extends Authenticatable implements FilamentUser, HasMedia, MustVerifyEmail, ReacterableInterface
{
    use HasUlid;
    use DefaultMediaConversion;
    use HasApiTokens;
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasPanelShield;
    use HasPoints;
    use HasRoles;
    use Notifiable;
    use Reacterable;
    use SoftDeletes;
    use Visitor;

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'                 => 'datetime',
            'password'                          => 'hashed',
            'birthday'                          => EncryptedDate::class,
        ];
    }

    /**
     * 自動附加的自訂屬性。
     *
     * @var list<string>
     */
    protected $appends = ['avatar_url'];

    protected $guarded = [];

    /**
     * @return MorphMany<Media, User>
     */
    public function media(): MorphMany
    {
        /** @var MorphMany<Media, User> $relation */
        $relation = $this->morphMany(Media::class, 'model')->where('collection_name', 'avatars');

        return $relation;
    }

    // 這裡你可以定義媒體的轉換（例如縮圖）
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(30)
            ->height(30);
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isSuperAdmin(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => $this->hasRole(RolesEnum::SUPER_ADMIN)
        );
    }


    /**
     * 取得用戶的 Avatar URL。
     */
    public function getAvatarUrlAttribute(): string
    {
        return ! empty($this->getFirstMediaUrl('avatars'))
            ? $this->getFirstMediaUrl('avatars')
            : '/assets/img/celebrities/blank.png';
    }


    /**複寫驗證電子郵件地址**/
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new CustomVerifyEmail());
    }

    /**複寫重設密碼通知**/
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomResetPassword($token));
    }

    /** 取某個月份的壽星（可用於每月批次） */
    /**
     * @param  Builder<User>  $q
     * @return Builder<User>
     */
    public function scopeBirthdayInMonth(Builder $q, int $month): Builder
    {
        return $q->where('birth_month', $month);
    }

    /** 取今天壽星（可用於每日批次） */
    /**
     * @param  Builder<User>  $q
     * @return Builder<User>
     */
    public function scopeBirthdayToday(Builder $q, ?DateTimeInterface $date = null): Builder
    {
        $date = $date ? Carbon::instance($date) : now();
        return $q->where('birth_month', $date->month)
            ->where('birth_day', $date->day);
    }


    public function canAccessPanel(Panel $panel): bool
    {
        $authUser = auth()->user();
        $userForCheck = $authUser instanceof self ? $authUser : $this;

        if ($panel->getId() === 'admin') {
            return ! $userForCheck->hasRole(RolesEnum::MEMBER);
        }

        return true;
    }

    // 控制是否顯示 模擬權限
    public function canImpersonate(): bool
    {
        return $this->hasAnyRole(RolesEnum::SUPER_ADMIN, RolesEnum::ADMIN);
    }

    /**
     * @return HasOne<UserTeacher, User>
     */
    public function teacherProfile(): HasOne
    {
        return $this->hasOne(UserTeacher::class);
    }

    /**
     * @return HasOne<UserStudent, User>
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(UserStudent::class);
    }

    public function socialMaps(): HasMany
    {
        return $this->hasMany(SocialMap::class);
    }

}
