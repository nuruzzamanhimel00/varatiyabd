<?php

namespace App\Enums;

/**
 * Which side of a visit request is acting.
 */
enum VisitParty: string
{
    case Buyer = 'buyer';
    case Seller = 'seller';
}
