<?php

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Professional = 'professional';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Cliente',
            self::Professional => 'Profesional',
            self::Admin => 'Administrador',
        };
    }

    /** Roles que una persona puede elegir al registrarse (nunca admin). */
    public static function selfRegistrable(): array
    {
        return [self::Client->value, self::Professional->value];
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Client => 'client.home',
            self::Professional => 'professional.home',
            self::Admin => 'admin.home',
        };
    }
}
