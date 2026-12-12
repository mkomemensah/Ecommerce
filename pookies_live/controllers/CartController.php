<?php
// cart (the actual code is in CartClass)
class CartController extends BaseController
{
    public function __construct() { $this->svc = new CartClass(); }
}
