<?php
// taste profiles (the actual code is in TasteProfileClass)
class TasteProfileController extends BaseController
{
    public function __construct() { $this->svc = new TasteProfileClass(); }
}
