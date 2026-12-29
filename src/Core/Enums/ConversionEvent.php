<?php

namespace MixCode\MixPixel\Core\Enums;

enum ConversionEvent: string
{
    case PageView = 'page_view';
    case ViewContent = 'view_content';
    case Search = 'search';
    case Lead = 'lead';
    case CompleteRegistration = 'complete_registration';
    case AddToCart = 'add_to_cart';
    case InitiateCheckout = 'initiate_checkout';
    case Purchase = 'purchase';
}
