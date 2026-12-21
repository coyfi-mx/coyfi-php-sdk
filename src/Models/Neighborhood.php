<?php

namespace Coyfi\Models;

use Coyfi\Model;

class Neighborhood extends Model
{
    protected static $table = 'neighborhoods';

    public $name;
    public $code;

    /**
     * @return static|null
     */
    public static function find($name, $zip_code)
    {
        $zip_code = ZipCode::findByCode($zip_code);
        $items = self::query(['name' => $name, 'zip_code_id' => $zip_code->id]);

        return array_pop($items);
    }
}
