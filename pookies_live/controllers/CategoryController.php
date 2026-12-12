<?php
// categories (the actual code is in CategoryClass)
class CategoryController extends BaseController
{
    public function __construct() { $this->svc = new CategoryClass(); }
}
