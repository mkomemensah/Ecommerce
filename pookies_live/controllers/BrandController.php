<?php
// brands (the actual code is in BrandClass)
class BrandController extends BaseController
{
    public function __construct() { $this->svc = new BrandClass(); }
}
