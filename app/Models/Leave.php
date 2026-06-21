<?php

namespace App\Models;

use App\Core\Model;

class Leave extends Model
{
    protected string $table = 'leaves';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'reason',
        'status',
        'approved_by'
    ];

    public function employee(): ?Employee
    {
        return Employee::find($this->attributes['employee_id'] ?? null);
    }

    public function leaveType(): ?LeaveType
    {
        return LeaveType::find($this->attributes['leave_type_id'] ?? null);
    }

    public function approver(): ?User
    {
        return User::find($this->attributes['approved_by'] ?? null);
    }
}
