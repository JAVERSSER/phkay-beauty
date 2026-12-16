<?php

namespace App\Enums;

/** The Khmer names are in lang/km.json. */
enum Gender: string
{
    case Female = 'Female';
    case Male = 'Male';
    case Other = 'Other';
}
