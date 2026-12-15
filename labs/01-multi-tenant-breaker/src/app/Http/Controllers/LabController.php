<?php

namespace App\Http\Controllers;

use App\Jobs\ExportOrdersJob;
use App\Lab\Lab;
use App\Models\Conversation;
use App\Models\Export;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LabController extends Controller
{
    public function me(Request $request)
    {
        return ['user' => $request->user()->only('id', 'name', 'role', 'tenant_id'), 'tenant' => Lab::tenant()?->slug];
    }

    // V1
    public function orders()
    {
        return Order::orderBy('id')->get(['id', 'tenant_id', 'customer', 'total']);
    }

    // V2
    public function createExport()
    {
        $export = Export::create(['status' => 'pending', 'tenant_id' => Lab::tenant()?->id]);

        // Vulnerable: el job no recibe el tenant. Corrección: viaja serializado con el job.
        ExportOrdersJob::dispatch($export->id, Lab::fixed() ? Lab::tenant()->id : null);

        return response()->json(['id' => $export->id, 'status' => 'pending'], 202);
    }

    public function showExport(int $id)
    {
        return Export::findOrFail($id)->only('id', 'status', 'content');
    }

    // V3: IDOR
    public function messages(int $id)
    {
        $conversation = Conversation::findOrFail($id);

        return [
            'customer_phone' => $conversation->customer_phone,
            'messages' => $conversation->messages()->orderBy('id')->pluck('body'),
        ];
    }

    // V4: escalada de privilegios entre tenants
    public function setRole(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $userRule = Lab::fixed()
            ? Rule::exists('users', 'id')->where('tenant_id', Lab::tenant()->id)
            : 'exists:users,id'; // valida contra la tabla cruda: acepta usuarios de cualquier tenant

        $data = $request->validate([
            'user_id' => ['required', 'integer', $userRule],
            'role' => ['required', Rule::in(['admin', 'cashier'])],
        ]);

        $user = User::findOrFail($data['user_id']); // User es global: no hay scope que salve
        $user->update(['role' => $data['role']]);

        return $user->only('id', 'name', 'role', 'tenant_id');
    }
}
