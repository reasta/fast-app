<?php

declare(strict_types=1);

namespace App\Enums;

enum ActivityAction: string
{
    case LOGIN = 'login';
    case LOGOUT = 'logout';
    case REGISTRATION = 'registration';
    case VIEW_PAGE = 'view-page';
    case BUTTON_CLICK = 'button-click';
}