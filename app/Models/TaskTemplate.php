<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaskTemplate extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'duration_minutes',
        'schedule_type',
        'start_time',
        'days_of_week',
        'specific_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'days_of_week' => 'array',
        ];
    }

    /**
     * The roles required for this task template, with required count.
     */
    public function requiredRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'task_template_role')
            ->withPivot('required_count')
            ->withTimestamps();
    }

    /**
     * All shift instances generated from this task template.
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }
}
