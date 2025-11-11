<?php

namespace App\Enums;

enum RoleEnum: string
{
    case ADMIN = 'admin';
    case EDITOR = 'editor';
    case VIEWER = 'viewer';

    public static function labels(): array
    {
        return [
            self::ADMIN->value => 'Администратор',
            self::EDITOR->value => 'Редактор',
            self::VIEWER->value => 'Читатель',
        ];
    }
}


