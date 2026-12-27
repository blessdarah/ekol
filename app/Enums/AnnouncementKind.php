<?php

namespace App\Enums;

/**
 * What an announcement is about.
 */
enum AnnouncementKind: string
{
    case General = 'general';
    case Meeting = 'meeting';
    case Event = 'event';
    case Exam = 'exam';
    case Fees = 'fees';
    case Urgent = 'urgent';
}
