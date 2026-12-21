<?php

namespace Coyfi\Models;

use Coyfi\Model;

class City extends Model
{
    protected static $table = 'cities';

    public $id;
    public $name;
    public $code;
    public $state_id;
    public $available_at;
    public $revoked_at;

    /**
     * @return static|null
     */
    public static function find($name, $state)
    {
        $state = State::findByName($state);
        $items = self::query(['name' => $name, 'state_id' => $state->id]);

        return array_pop($items);
    }
}
