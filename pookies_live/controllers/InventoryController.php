<?php
// stock (the actual code is in InventoryClass)
class InventoryController extends BaseController
{
    public function __construct() { $this->svc = new InventoryClass(); }
}
