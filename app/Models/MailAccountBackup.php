<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A manual backup that emptied a mailbox. Saving one updates the account:
 * current usage = used_after_mb, last_backup_at = performed_at.
 */
#[Fillable(['user_id', 'performed_at', 'used_before_mb', 'used_after_mb', 'location', 'notes'])]
class MailAccountBackup extends Model
{
    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
            'used_before_mb' => 'integer',
            'used_after_mb' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (MailAccountBackup $backup): void {
            $account = $backup->mailAccount;

            if ($account->last_backup_at === null || $backup->performed_at->greaterThanOrEqualTo($account->last_backup_at)) {
                $account->last_backup_at = $backup->performed_at;

                if ($backup->used_after_mb !== null) {
                    $account->used_mb = $backup->used_after_mb;
                    $account->usage_checked_at = $backup->performed_at;
                }

                $account->save();
            }
        });
    }

    /** @return BelongsTo<MailAccount, $this> */
    public function mailAccount(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function freedMb(): ?int
    {
        return $this->used_before_mb !== null && $this->used_after_mb !== null ? max(0, $this->used_before_mb - $this->used_after_mb) : null;
    }
}
