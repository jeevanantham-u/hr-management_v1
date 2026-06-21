<?php

namespace App\Models;

use App\Core\Model;

class Attendance extends Model
{
    protected string $table = 'attendance';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'employee_id',
        'check_in',
        'check_out',
        'total_hours',
        'attendance_date'
    ];

    public function employee(): ?Employee
    {
        return Employee::find($this->attributes['employee_id'] ?? null);
    }
}
