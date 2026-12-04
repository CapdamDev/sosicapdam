<?php

namespace App\Models;

use Database\Factories\MailAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['address', 'display_name', 'department_id', 'provider', 'quota_mb', 'used_mb', 'usage_checked_at', 'last_backup_at', 'is_active', 'notes'])]
class MailAccount extends Model
{
    /** @use HasFactory<MailAccountFactory> */
    use HasFactory;

    /** % full from which a mailbox needs attention / a backup. */
    public const WARNING_PERCENT = 80;

    public const DANGER_PERCENT = 90;

    /** SQL for the % full, for sorting and filtering (NULL without a quota). */
    public const USAGE_SQL = 'CASE WHEN quota_mb > 0 AND used_mb IS NOT NULL THEN used_mb * 100.0 / quota_mb END';

    protected function casts(): array
    {
        return [
            'quota_mb' => 'integer',
            'used_mb' => 'integer',
            'usage_checked_at' => 'datetime',
            'last_backup_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MailAccount $account): void {
            $account->address = mb_strtolower(trim($account->address));

            if ($account->isDirty('used_mb') && ! $account->isDirty('usage_checked_at')) {
                $account->usage_checked_at = now();
            }
        });
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return HasMany<MailAccountHolder, $this> */
    public function holders(): HasMany
    {
        return $this->hasMany(MailAccountHolder::class)->orderBy('name');
    }

    /** @return HasMany<MailAccountBackup, $this> */
    public function backups(): HasMany
    {
        return $this->hasMany(MailAccountBackup::class)->latest('performed_at');
    }

    public function usagePercent(): ?float
    {
        return $this->quota_mb > 0 && $this->used_mb !== null ? round($this->used_mb / $this->quota_mb * 100, 1) : null;
    }

    /** success / warning / danger / gray (unknown) */
    public function usageColor(): string
    {
        $percent = $this->usagePercent();

        return match (true) {
            $percent === null => 'gray',
            $percent >= self::DANGER_PERCENT => 'danger',
            $percent >= self::WARNING_PERCENT => 'warning',
            default => 'success',
        };
    }

    /** "8.7 GB de 10 GB" */
    public function usageLabel(): ?string
    {
        if ($this->quota_mb === null && $this->used_mb === null) {
            return null;
        }

        return self::formatSize($this->used_mb).' de '.self::formatSize($this->quota_mb);
    }

    public static function formatSize(?int $mb): string
    {
        return match (true) {
            $mb === null => '?',
            $mb >= 1024 => rtrim(rtrim(number_format($mb / 1024, 2, '.', ''), '0'), '.').' GB',
            default => $mb.' MB',
        };
    }

    /** @param  Builder<MailAccount>  $query */
    public function scopeAtLeastFull(Builder $query, int $percent): void
    {
        $query->whereRaw('('.self::USAGE_SQL.') >= ?', [$percent]);
    }

    public function isShared(): bool
    {
        return $this->holders->count() > 1;
    }
}
