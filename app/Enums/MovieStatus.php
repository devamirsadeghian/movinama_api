<?php

namespace App\Enums;

enum MovieStatus: string
{
    case draft = 'draft';
    case published = 'published';
    case archived = 'archived';
}
