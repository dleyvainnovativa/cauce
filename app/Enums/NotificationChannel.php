<?php

declare(strict_types=1);

namespace App\Enums;

/** Delivery channels (spec §5.9). */
enum NotificationChannel: string
{
    case InApp = 'in_app';
    case Email = 'email';
    case WebPush = 'web_push';

    public function label(): string
    {
        return match ($this) {
            self::InApp => 'En la aplicación',
            self::Email => 'Correo electrónico',
            self::WebPush => 'Notificación push',
        };
    }

    /** Channels whose previews must omit confidential content (spec §5.9). */
    public function previewMustBeSafe(): bool
    {
        return $this === self::WebPush;
    }
}
