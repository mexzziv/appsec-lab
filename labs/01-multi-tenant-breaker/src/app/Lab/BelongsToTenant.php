<?php

namespace App\Lab;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope(static::tenantScopeOnlyWhenFixed()));

        static::creating(function ($model) {
            if (! $model->tenant_id && ($tenant = Lab::tenant())) {
                $model->tenant_id = $tenant->id;
            }
        });
    }

    protected static function tenantScopeOnlyWhenFixed(): bool
    {
        return false;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
