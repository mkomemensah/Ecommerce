<?php
// recommendations (the actual code is in RecommendationClass)
class RecommendationController extends BaseController
{
    public function __construct() { $this->svc = new RecommendationClass(); }
}
