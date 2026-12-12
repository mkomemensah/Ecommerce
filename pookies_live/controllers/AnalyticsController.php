<?php
// sales analytics (the actual code is in AnalyticsClass)
class AnalyticsController extends BaseController
{
    public function __construct(bool $hideDemo = false) { $this->svc = new AnalyticsClass($hideDemo); }
    public static function range(array $get): array { return AnalyticsClass::range($get); }
}
