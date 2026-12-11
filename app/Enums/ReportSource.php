<?php

namespace App\Enums;

enum ReportSource: string
{
    case Web = 'web';
    case Sms = 'sms';
    case Ussd = 'ussd';
    case Field = 'field';
    case Whatsapp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Web => 'Web Portal',
            self::Sms => 'SMS',
            self::Ussd => 'USSD',
            self::Field => 'Field App',
            self::Whatsapp => 'WhatsApp',
        };
    }
}
