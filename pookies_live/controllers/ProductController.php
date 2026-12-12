<?php
// products (the actual code is in ProductClass)
class ProductController extends BaseController
{
    public function __construct() { $this->svc = new ProductClass(); }
}
