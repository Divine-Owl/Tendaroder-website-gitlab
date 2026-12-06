<?php

namespace App\Enums;

enum Module: string
{
    case Event = 'event';
    case Vendor = 'vendor';
    case Budgeting = 'budgeting';
    case Content = 'content';
}
