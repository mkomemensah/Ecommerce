<?php
// fake demo data for testing the dashboards (the actual code is in DemoDataClass)
class DemoDataController extends BaseController
{
    public function __construct() { $this->svc = new DemoDataClass(); }
}
