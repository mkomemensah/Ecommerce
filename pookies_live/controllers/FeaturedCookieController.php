<?php
// cookie of the week (the actual code is in FeaturedCookieClass)
class FeaturedCookieController extends BaseController
{
    public function __construct() { $this->svc = new FeaturedCookieClass(); }
}
