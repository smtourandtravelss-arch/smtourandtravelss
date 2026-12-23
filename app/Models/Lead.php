<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Lead extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'data' => 'array',
        'mail_sent' => 'boolean',
    ];

    private static ?bool $hasSource = null;

    /** False until Admin → System & Database → "Update database" has added the source columns. */
    public static function hasSource(): bool
    {
        return self::$hasSource ??= Schema::hasColumn('leads', 'source');
    }

    public const STATUSES = [
        'new' => 'New',
        'called' => 'Called',
        'follow_up' => 'Follow-up',
        'converted' => 'Converted',
        'closed' => 'Closed / Not Interested',
    ];
}
