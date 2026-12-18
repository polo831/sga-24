<?php

namespace app\controllers;

use \Controller;

class SessionController extends Controller
{
    private static function setSession(): void
    {
        if (!isset($_SESSION['SESSION']['STATUS'])) {
            $_SESSION['SESSION']['STATUS'] = true;
        }
    }

    public static function sessionVerificacion(): string
    {
        self::setSession();
        return $_SESSION['SESSION']['STATUS'] ? 'Online' : 'OffLine';
    }

    public static function onlyUsers(): bool
    {
        return true;
    }
}
