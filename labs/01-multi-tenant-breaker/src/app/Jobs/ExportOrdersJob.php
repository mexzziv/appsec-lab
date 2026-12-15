<?php

namespace App\Jobs;

use App\Lab\Lab;
use App\Models\Export;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

/**
 * V2: el worker de la cola es OTRO proceso. El tenant que el middleware fijó en la
 * petición HTTP no existe ahí. Si el job no lleva su tenant consigo, TenantScope no filtra.
 */
class ExportOrdersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $exportId, public ?int $tenantId = null)
    {
    }

    public function handle(): void
    {
        if ($this->tenantId !== null) {
            Lab::setTenant(Tenant::findOrFail($this->tenantId));
        } elseif (Lab::fixed()) {
            throw new RuntimeException('Job sin tenant: se rechaza (falla cerrado).');
        }

        try {
            $export = Export::findOrFail($this->exportId);

            $lines = ['id,tenant_id,customer,total'];
            foreach (Order::orderBy('id')->get() as $o) {
                $lines[] = "{$o->id},{$o->tenant_id},{$o->customer},{$o->total}";
            }

            $export->update(['status' => 'done', 'content' => implode("\n", $lines)]);
        } finally {
            Lab::setTenant(null); // no contaminar el siguiente job del mismo worker
        }
    }
}
