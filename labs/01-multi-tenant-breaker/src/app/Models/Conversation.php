<?php

namespace App\Models;

use App\Lab\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use BelongsToTenant;

    // V3: en modo vulnerable este modelo se comporta como si no tuviera el trait.
    protected static function tenantScopeOnlyWhenFixed(): bool
    {
        return true;
    }

    protected $fillable = ['tenant_id', 'customer_phone'];

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
