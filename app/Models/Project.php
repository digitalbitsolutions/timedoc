<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'client_name',
        'client_email',
        'start_date',
        'end_date',
        'status',
        'hourly_rate',
        'budget',
        'created_by',
        'is_active'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'hourly_rate' => 'decimal:2',
        'budget' => 'decimal:2',
        'is_active' => 'boolean'
    ];

    /**
     * Get the user who created the project.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the tasks for the project.
     */
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Get the time entries for the project.
     */
    public function timeEntries()
    {
        return $this->hasMany(TimeEntry::class);
    }

    /**
     * Get total hours worked on this project
     */
    public function getTotalHoursAttribute()
    {
        return $this->timeEntries()->sum('duration') / 3600; // Convert seconds to hours
    }

    /**
     * Get total cost of the project
     */
    public function getTotalCostAttribute()
    {
        return $this->timeEntries()
            ->join('users', 'time_entries.user_id', '=', 'users.id')
            ->sum(\DB::raw('(time_entries.duration / 3600) * COALESCE(users.hourly_rate, projects.hourly_rate, 0)'));
    }

    /**
     * Scope a query to only include active projects.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
