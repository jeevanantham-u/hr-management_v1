<?php

namespace App\Models;

use App\Core\Model;

class LeaveType extends Model
{
    protected string $table = 'leave_types';
    protected string $primaryKey = 'id';
    protected array $fillable = ['name'];
}
