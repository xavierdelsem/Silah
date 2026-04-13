<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VaultItem extends Model
{
    protected $fillable = ['family_id', 'original_name', 'encrypted_path'];
}