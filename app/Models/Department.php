<?php

namespace App\Models;

use App\Core\Model;

class Department extends Model
{
    protected string $table = 'departments';
    protected string $primaryKey = 'id';
    protected array $fillable = ['name', 'code'];

    public static function findByCode(string $code): ?self
    {
        return self::where('code', $code)->first();
    }

    public function employees(): array
    {
        return Employee::where('department_id', $this->attributes['id'])->get();
    }
}
