<?php

namespace App\Models;

use App\Core\Model;

class Payroll extends Model
{
    protected string $table = 'payroll';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'employee_id',
        'month',
        'basic_salary',
        'allowances',
        'deductions',
        'net_salary'
    ];

    public function employee(): ?Employee
    {
        return Employee::find($this->attributes['employee_id'] ?? null);
    }
}
