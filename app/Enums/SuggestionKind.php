<?php

namespace App\Enums;

enum SuggestionKind: string
{
    case Replace = 'replace';
    case Append = 'append';
    case Selection = 'selection';
    case Answer = 'answer';
}
