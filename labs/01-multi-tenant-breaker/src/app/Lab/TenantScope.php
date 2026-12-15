<?php

namespace App\Lab;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /** @param bool $onlyWhenFixed true = el modelo "olvidó" el scope en modo vulnerable (V3). */
    public function __construct(private bool $onlyWhenFixed = false)
    {
    }

    public function apply(Builder $builder, Model $model): void
    {
        if ($this->onlyWhenFixed && ! Lab::fixed()) {
            return; // V3: el modelo no tiene aislamiento por tenant.
        }

        $tenant = Lab::tenant();

        if ($tenant) {
            $builder->where($model->qualifyColumn('tenant_id'), $tenant->id);
            return;
        }

        // Sin tenant resuelto:
        //  - vulnerable: no filtra nada -> se ven los datos de TODOS los tenants (raíz de V1 y V2).
        //  - fixed: falla cerrado, la consulta no devuelve filas.
        if (Lab::fixed()) {
            $builder->whereRaw('1 = 0');
        }
    }
}
