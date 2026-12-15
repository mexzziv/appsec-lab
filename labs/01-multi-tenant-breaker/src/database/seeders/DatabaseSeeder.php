<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Datos 100% ficticios. Los tokens son fijos a propósito para que el laboratorio
 * sea reproducible; NUNCA hagas esto en una app real.
 */
class DatabaseSeeder extends Seeder
{
    public const TOKENS = [
        'alice'   => 'acme::alice-demo-token',        // admin de Acme (víctima)
        'gabriel' => 'globex::gabriel-demo-token',    // admin de Globex (víctima)
        'mallory' => 'evilcorp::mallory-demo-token',  // admin de su propio tenant (atacante)
        'mallory_cashier' => 'globex::mallory-cashier-demo-token', // cajera en Globex (atacante)
    ];

    public function run(): void
    {
        $acme = Tenant::create(['name' => 'Abarrotes Acme', 'slug' => 'acme']);
        $globex = Tenant::create(['name' => 'Farmacia Globex', 'slug' => 'globex']);
        $evil = Tenant::create(['name' => 'Evil Corp (cuenta de prueba gratuita)', 'slug' => 'evilcorp']);

        $this->user($acme, 'Alice', 'admin', 'alice');
        $this->user($globex, 'Gabriel', 'admin', 'gabriel');
        $this->user($evil, 'Mallory', 'admin', 'mallory');
        $this->user($globex, 'Mallory (cajera)', 'cashier', 'mallory_cashier');

        foreach ([[$acme, 'Cliente A1', 1520.50], [$acme, 'Cliente A2', 980.00],
                  [$globex, 'Cliente G1', 15300.00], [$globex, 'Cliente G2', 420.75],
                  [$evil, 'Cliente E1', 10.00]] as [$tenant, $customer, $total]) {
            Order::create(['tenant_id' => $tenant->id, 'customer' => $customer, 'total' => $total]);
        }

        $conv = Conversation::create(['tenant_id' => $acme->id, 'customer_phone' => '+52 55 0000 0001']);
        $conv->messages()->createMany([
            ['body' => 'Hola, ¿me mandan mi pedido a Calle Ficticia 123?'],
            ['body' => 'Claro, sale hoy. Su factura va al RFC XAXX010101000.'],
        ]);
        $conv = Conversation::create(['tenant_id' => $evil->id, 'customer_phone' => '+52 55 0000 0099']);
        $conv->messages()->create(['body' => 'Mensaje propio de Evil Corp']);
    }

    private function user(Tenant $tenant, string $name, string $role, string $key): void
    {
        $secret = explode('::', self::TOKENS[$key], 2)[1];

        User::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => $key.'@example.test',
            'password' => 'not-used-in-lab',
            'role' => $role,
            'api_token_hash' => hash('sha256', $secret),
        ]);
    }
}
