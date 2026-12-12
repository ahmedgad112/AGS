<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Negotiating = 'negotiating';
    case QuotationSent = 'quotation_sent';
    case Converted = 'converted';
    case Rejected = 'rejected';
    case Closed = 'closed';
}
