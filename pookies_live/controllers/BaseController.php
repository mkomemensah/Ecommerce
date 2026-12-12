<?php
// every controller just passes calls through to its class ($this->svc)
// so the database code only lives in the classes
abstract class BaseController
{
    protected $svc;

    public function __call(string $name, array $args)
    {
        if ($this->svc !== null && is_callable([$this->svc, $name])) {
            return $this->svc->$name(...$args);
        }
        throw new BadMethodCallException(static::class . '::' . $name . ' does not exist');
    }
}
