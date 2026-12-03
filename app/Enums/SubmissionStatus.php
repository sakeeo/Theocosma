<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Replied = 'replied';
    case Spam = 'spam';
}
