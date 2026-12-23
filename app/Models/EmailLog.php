<?php

namespace App\Models;

use App\Enums\EmailLogStatus;
use Carbon\CarbonImmutable;
use Database\Factories\EmailLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One outgoing notification email (SRS 14.5): subject and type only, never the
 * body or a link.
 *
 * @property int $id
 * @property string|null $notification_id
 * @property int|null $user_id
 * @property string $recipient
 * @property string $type
 * @property string|null $subject
 * @property string|null $locale
 * @property EmailLogStatus $status
 * @property string|null $error
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['notification_id', 'user_id', 'recipient', 'type', 'subject', 'locale', 'status', 'error', 'sent_at'])]
class EmailLog extends Model
{
    /** @use HasFactory<EmailLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EmailLogStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
