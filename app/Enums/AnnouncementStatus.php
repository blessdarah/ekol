<?php

namespace App\Enums;

/**
 * Where an announcement stands, read from its publishing time.
 */
enum AnnouncementStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
}
