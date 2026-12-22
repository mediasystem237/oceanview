<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GeneratePushKeys extends Command
{
    protected $signature = 'webpush:keys';

    protected $description = 'Génère les clés des notifications push à copier dans .env';

    public function handle(): int
    {
        if (filled(config('webpush.public_key'))) {
            $this->warn('Des clés existent déjà. Les remplacer désabonne tous les appareils.');

            return self::FAILURE;
        }

        $keys = VAPID::createVapidKeys();
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->info('Copiez ces deux lignes dans .env, puis relancez « php artisan optimize » en production.');

        return self::SUCCESS;
    }
}
