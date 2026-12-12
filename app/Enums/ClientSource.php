<?php

namespace App\Enums;

enum ClientSource: string
{
    case Website = 'website';
    case Referral = 'referral';
    case SocialMedia = 'social_media';
    case Advertising = 'advertising';
    case Direct = 'direct';
    case Other = 'other';
}
