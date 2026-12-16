<?php

namespace App\Enums;

/** The languages a customer can choose. Khmer texts live in lang/km.json. */
enum Locale: string
{
    case English = 'en';
    case Khmer = 'km';
}
