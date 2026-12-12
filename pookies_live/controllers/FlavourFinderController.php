<?php
// flavour finder quiz (the actual code is in FlavourFinderClass)
class FlavourFinderController extends BaseController
{
    public function __construct() { $this->svc = new FlavourFinderClass(); }
}
