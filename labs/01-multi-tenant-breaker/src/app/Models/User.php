<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Modelo GLOBAL a propósito (sin TenantScope): el login necesita buscar usuarios
 * antes de conocer el tenant. Es el mismo diseño que causa V4.
 */
class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'name', 'email', 'password', 'role', 'api_token_hash'];

    protected $hidden = ['password', 'remember_token', 'api_token_hash'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
