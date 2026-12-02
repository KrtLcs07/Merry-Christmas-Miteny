<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:create-admin', function () {
    if (User::where('role', 'admin')->exists()) {
        $this->error('Un compte administrateur existe déjà.');

        return self::FAILURE;
    }

    $username = $this->ask('Nom d’utilisateur administrateur');
    $name = $this->ask('Nom complet');
    $password = $this->secret('Mot de passe (12 caractères minimum)');
    $confirmation = $this->secret('Confirmer le mot de passe');

    $validator = Validator::make(
        compact('username', 'name', 'password', 'confirmation'),
        [
            'username' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'same:confirmation'],
        ],
    );
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return self::FAILURE;
    }

    User::create([
        'username' => $username,
        'name' => $name,
        'role' => 'admin',
        'is_active' => true,
        'password' => Hash::make($password),
    ]);

    $this->info('Administrateur créé. Connectez-vous puis configurez les cinq mots de passe de sécurité.');

    return self::SUCCESS;
})->purpose('Créer le premier administrateur sans mot de passe prédéfini');

Artisan::command('app:generate-keys', function () {
    $this->line('Ajoutez ces valeurs dans .env puis conservez-les séparément de la base de données :');
    $this->line('QR_TOKEN_HMAC_KEY='.base64_encode(random_bytes(32)));
    $this->line('QR_TOKEN_ENCRYPTION_KEY='.base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)));
    $this->line('QR_ETU_ENCRYPTION_KEY='.base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)));
    $this->warn('Ne régénérez pas ces clés après la mise en service : les tokens et ETU existants deviendraient irrécupérables.');

    return self::SUCCESS;
})->purpose('Générer trois clés cryptographiques indépendantes');
