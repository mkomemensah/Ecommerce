<?php
// delivery zones and slots (the actual code is in DeliveryClass)
class DeliveryController extends BaseController
{
    public function __construct() { $this->svc = new DeliveryClass(); }
}
