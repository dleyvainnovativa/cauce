<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * Generates a VAPID key pair for Web Push (spec §5.9). Copy the output
 * into .env (VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY).
 */
class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'cauce:vapid';
    protected $description = 'Genera un par de llaves VAPID para Web Push.';

    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();

        $this->line('Agrega estas llaves a tu .env:');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['privateKey']);
        $this->newLine();
        $this->warn('Guarda la llave privada de forma segura; no la expongas en el cliente.');

        return self::SUCCESS;
    }
}
