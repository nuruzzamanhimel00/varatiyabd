<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EmailTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Admin override of one notification's email wording (SRS 14.3).
 *
 * @property int $id
 * @property string $type
 * @property string|null $subject_bn
 * @property string|null $subject_en
 * @property string|null $body_bn
 * @property string|null $body_en
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['type', 'subject_bn', 'subject_en', 'body_bn', 'body_en', 'updated_by'])]
class EmailTemplate extends Model
{
    /** @use HasFactory<EmailTemplateFactory> */
    use HasFactory;

    /**
     * Subject override for a locale, or null when blank.
     */
    public function subjectFor(string $locale): ?string
    {
        return $this->filled($locale === 'en' ? $this->subject_en : $this->subject_bn);
    }

    /**
     * Body override for a locale, or null when blank.
     */
    public function bodyFor(string $locale): ?string
    {
        return $this->filled($locale === 'en' ? $this->body_en : $this->body_bn);
    }

    private function filled(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : $value;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
