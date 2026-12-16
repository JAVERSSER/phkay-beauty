<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Stock = 'stock';
    case Delivery = 'delivery';
    case Marketing = 'marketing';
    case Salary = 'salary';
    case Rent = 'rent';
    case Other = 'other';
}
