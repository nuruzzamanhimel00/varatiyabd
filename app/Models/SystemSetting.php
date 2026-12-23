<?php

namespace App\Models;

use App\Services\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One stored override of a registry setting. Read and written only through
 * {@see Settings}, never directly.
 *
 * @property int $id
 * @property string $group
 * @property string $key
 * @property string|null $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['group', 'key', 'value'])]
class SystemSetting extends Model {}
