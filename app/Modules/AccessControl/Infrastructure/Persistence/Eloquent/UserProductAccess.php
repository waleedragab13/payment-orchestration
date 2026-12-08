<?php

namespace App\Modules\AccessControl\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class UserProductAccess extends Model
{
    protected $table = 'user_product_access';

    protected $fillable = ['user_id', 'product_id', 'assigned_by', 'status'];
}
