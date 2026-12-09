<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class EmployeeTask extends Model
{
    use HasFactory;

    public const TYPE_TASK = 'task';
    public const TYPE_ANNOUNCEMENT = 'announcement';

    protected $fillable = [
        'owner_id',
        'employee_id',
        'branch_id',
        'type',
        'title',
        'description',
        'status',
        'completion_photo_path',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function isAnnouncement(): bool
    {
        return ($this->type ?? self::TYPE_TASK) === self::TYPE_ANNOUNCEMENT;
    }

    public function getCompletionPhotoUrlAttribute(): ?string
    {
        if (empty($this->completion_photo_path)) {
            return null;
        }

        return Storage::url($this->completion_photo_path);
    }
}
