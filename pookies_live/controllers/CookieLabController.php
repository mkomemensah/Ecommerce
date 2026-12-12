<?php
// cookie lab (build your own box) (the actual code is in CookieLabClass)
class CookieLabController extends BaseController
{
    public function __construct() { $this->svc = new CookieLabClass(); }

    // checks the box, saves it and adds it to the cart all in one go
    public function addBoxToCart(int $sizeId, array $slots): array
    {
        $r = $this->svc->createBox($sizeId, $slots, current_user_id(), visitor_id());
        if (!$r['ok']) { return $r; }
        $cart = new CartClass();
        $cart->addCustomBox((int) $r['box_id']);
        $this->svc->logEvent('added_to_cart', null, $sizeId, (int) $r['box_id'], current_user_id(), visitor_id());
        $r['cart_count'] = $cart->refreshCount();
        return $r;
    }
}
