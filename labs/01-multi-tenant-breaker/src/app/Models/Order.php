<?php

namespace App\Models;

use App\Lab\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'customer', 'total'];
}
