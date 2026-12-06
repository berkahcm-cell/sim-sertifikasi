<?php

namespace App\Support\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Base model for domain models that live inside app/Modules.
 *
 * Laravel's default factory resolver assumes models live in App\Models. This
 * base class maps module models to flat factory classes in Database\Factories
 * (for example App\Modules\PartnerManagement\Models\Mitra -> MitraFactory).
 */
abstract class ModuleModel extends Model
{
    use HasFactory;

    protected static function newFactory(): Factory
    {
        $factory = 'Database\\Factories\\'.class_basename(static::class).'Factory';

        return $factory::new();
    }
}
