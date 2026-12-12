<?php
// business insights brief (the actual code is in BusinessInsightClass)
class BusinessInsightController extends BaseController
{
    public function __construct() { $this->svc = new BusinessInsightClass(); }
}
