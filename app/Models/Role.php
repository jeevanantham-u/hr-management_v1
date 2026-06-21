<?php

namespace App\Models;

use App\Core\Model;

class Role extends Model
{
    protected string $table = 'roles';
    protected string $primaryKey = 'id';
    protected array $fillable = ['role_name'];

    public function permissions(): array
    {
        // Fetch permissions for this role
        $roleId = $this->attributes['id'];
        // Implementation depends on your permission system
        return [];
    }
}
