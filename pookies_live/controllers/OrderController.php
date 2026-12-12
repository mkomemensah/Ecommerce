<?php
// orders (the actual code is in OrderClass)
class OrderController extends BaseController
{
    public function __construct() { $this->svc = new OrderClass(); }
}
