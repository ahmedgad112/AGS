<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case New = 'new';
    case Planning = 'planning';
    case InProgress = 'in_progress';
    case Design = 'design';
    case Development = 'development';
    case Testing = 'testing';
    case ClientReview = 'client_review';
    case AwaitingPayment = 'awaiting_payment';
    case ReadyForDelivery = 'ready_for_delivery';
    case Completed = 'completed';
    case OnHold = 'on_hold';
    case Cancelled = 'cancelled';
    case Maintenance = 'maintenance';
}
