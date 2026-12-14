<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Hosting = 'hosting';
    case Domains = 'domains';
    case Software = 'software';
    case Salaries = 'salaries';
    case Freelancers = 'freelancers';
    case Marketing = 'marketing';
    case Office = 'office';
    case Other = 'other';
}
