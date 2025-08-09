<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class TimeEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'project_id',
        'task_id',
        'start_time',
        'end_time',
        'duration',
        'description',
        'is_manual',
        'is_running',
        'activity_data'
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'is_manual' => 'boolean',
        'is_running' => 'boolean',
        'activity_data' => 'array'
    ];

    /**
     * Get the user that owns the time entry.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the project that owns the time entry.
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the task that owns the time entry.
     */
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Get duration in hours
     */
    public function getDurationInHoursAttribute()
    {
        return $this->duration ? round($this->duration / 3600, 2) : 0;
    }

    /**
     * Calculate duration if end_time is set
     */
    public function calculateDuration()
    {
        if ($this->start_time && $this->end_time) {
            $this->duration = $this->end_time->diffInSeconds($this->start_time);
            return $this->duration;
        }
        return null;
    }

    /**
     * Stop the running timer
     */
    public function stop()
    {
        if ($this->is_running) {
            $this->end_time = now();
            $this->calculateDuration();
            $this->is_running = false;
            $this->save();
        }
        return $this;
    }

    /**
     * Get current running time entry for user
     */
    public static function getCurrentRunning($userId)
    {
        return static::where('user_id', $userId)
                    ->where('is_running', true)
                    ->first();
    }

    /**
     * Scope a query to only include running entries.
     */
    public function scopeRunning($query)
    {
        return $query->where('is_running', true);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_time', [$startDate, $endDate]);
    }

    /**
     * Scope a query to filter by today.
     */
    public function scopeToday($query)
    {
        return $query->whereDate('start_time', today());
    }

    /**
     * Scope a query to filter by this week.
     */
    public function scopeThisWeek($query)
    {
        return $query->whereBetween('start_time', [
            now()->startOfWeek(),
            now()->endOfWeek()
        ]);
    }
}
