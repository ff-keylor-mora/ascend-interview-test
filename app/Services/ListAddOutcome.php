<?php

declare(strict_types=1);

namespace App\Services;

enum ListAddOutcome
{
    case Added;
    case CreatedAndAdded;
    case Moved;
    case Reactivated;
    case AlreadyOnList;
}
