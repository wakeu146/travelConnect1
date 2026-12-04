<?php

namespace App\Enums;

enum TravelerProfileCategory: string
{
    case STUDENT = 'student';
    case EMPLOYEE = 'employee';
    case ENTREPRENEUR = 'entrepreneur';
    case FREELANCER = 'freelancer';
    case TOURIST = 'tourist';
    case RETIRED = 'retired';
    case OTHER = 'other';
}
