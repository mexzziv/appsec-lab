<?php

namespace App\Lab;

use App\Models\Tenant;

final class Lab
{
    public static function fixed(): bool
    {
        return config('lab.mode') === 'fixed';
    }

    public static function tenant(): ?Tenant
    {
        return app()->bound('currentTenant') ? app('currentTenant') : null;
    }

    public static function setTenant(?Tenant $tenant): void
    {
        app()->forgetInstance('currentTenant');
        if ($tenant) {
            app()->instance('currentTenant', $tenant);
        }
    }
}
