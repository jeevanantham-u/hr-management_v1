<?php

namespace App\Models;

use App\Core\Model;

class AuditLog extends Model
{
    protected string $table = 'audit_logs';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'user_id',
        'action',
        'ip_address'
    ];

    public function user(): ?User
    {
        return User::find($this->attributes['user_id'] ?? null);
    }
}
