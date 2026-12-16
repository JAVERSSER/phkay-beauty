<?php

namespace App\Enums;

/** The order in which skincare is used. The names are in lib/routine.ts. */
enum RoutineStep: int
{
    case Cleansing = 1;
    case FacialWash = 2;
    case Treatment = 3;
    case Moisturizer = 4;
}
