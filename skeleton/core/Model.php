<?php

declare(strict_types=1);

namespace PromptIgniter;

/**
 * Eloquent, plus one fix for Twig.
 *
 * Eloquent says an empty (null) field isn't set, so Twig would try to call it as a method and fail.
 * This says it is set, which lets templates read {{ client.phone }} whether or not there is one.
 */
abstract class Model extends \Illuminate\Database\Eloquent\Model
{
    public function __isset($key)
    {
        return array_key_exists($key, $this->attributes)
            || in_array($key, $this->getFillable(), true)
            || $this->isRelation($key)
            || parent::__isset($key);
    }
}
