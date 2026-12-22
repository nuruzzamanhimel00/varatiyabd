<?php

namespace App\Enums;

enum InquiryContactType: string
{
    case Call = 'call';
    case Whatsapp = 'whatsapp';
    case Form = 'form';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Call => 'Call',
            self::Whatsapp => 'WhatsApp',
            self::Form => 'Message form',
        };
    }
}
