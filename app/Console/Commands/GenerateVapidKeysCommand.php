<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'webpush:vapid {--write : Automatically write keys into .env if missing}';

    protected $description = 'Generate P-256 VAPID keys for Vyora Web Push notifications';

    public function handle(): int
    {
        if (!class_exists(VAPID::class)) {
            $this->error('minishlink/web-push is not installed. Run: php composer.phar require minishlink/web-push');
            return self::FAILURE;
        }

        try {
            $keys = VAPID::createVapidKeys();
        } catch (\Throwable $e) {
            // Windows CLI PHP often lacks OPENSSL_CONF; retry with bundled extras/ssl/openssl.cnf
            try {
                $keys = $this->generateKeysWithOpenSslFallback();
            } catch (\Throwable $fallbackErr) {
                $this->error('Failed to generate VAPID keys: ' . $e->getMessage() . ' / ' . $fallbackErr->getMessage());
                return self::FAILURE;
            }
        }

        $publicKey = $keys['publicKey'];
        $privateKey = $keys['privateKey'];

        $this->info('Generated new VAPID key pair:');
        $this->line('');
        $this->line("VAPID_SUBJECT=mailto:support@vyora.com");
        $this->line("VAPID_PUBLIC_KEY={$publicKey}");
        $this->line("VAPID_PRIVATE_KEY={$privateKey}");
        $this->line("WEBPUSH_DISPATCH=terminating");
        $this->line('');

        if ($this->option('write')) {
            $envPath = base_path('.env');
            if (!file_exists($envPath)) {
                $this->warn('.env file not found. Copy the lines above into your .env manually.');
                return self::SUCCESS;
            }

            $contents = file_get_contents($envPath);
            if ($contents === false) {
                $this->error('Could not read .env file.');
                return self::FAILURE;
            }

            $replacements = [
                'VAPID_SUBJECT' => 'mailto:support@vyora.com',
                'VAPID_PUBLIC_KEY' => $publicKey,
                'VAPID_PRIVATE_KEY' => $privateKey,
                'WEBPUSH_DISPATCH' => 'terminating',
            ];

            foreach ($replacements as $key => $value) {
                $pattern = "/^{$key}=.*$/m";
                if (preg_match($pattern, $contents)) {
                    $contents = (string) preg_replace($pattern, "{$key}={$value}", $contents);
                } else {
                    $contents = rtrim($contents) . "\n{$key}={$value}\n";
                }
            }

            file_put_contents($envPath, $contents);
            $this->info('Updated .env with VAPID keys.');
        } else {
            $this->comment('Tip: Run with --write to save these automatically to your local .env.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array{publicKey: string, privateKey: string}
     */
    private function generateKeysWithOpenSslFallback(): array
    {
        $candidates = [
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
        ];
        $configPath = null;
        foreach ($candidates as $path) {
            if (is_file($path)) {
                $configPath = $path;
                break;
            }
        }

        $options = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ];
        if ($configPath !== null) {
            $options['config'] = $configPath;
        }

        $res = openssl_pkey_new($options);
        if (!$res) {
            throw new \RuntimeException('OpenSSL failed to generate P-256 EC key pair.');
        }

        $details = openssl_pkey_get_details($res);
        if (!$details || !isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
            throw new \RuntimeException('OpenSSL did not return EC key coordinates.');
        }

        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $d = str_pad($details['ec']['d'], 32, "\x00", STR_PAD_LEFT);

        $b64url = static fn (string $bin): string => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

        $pair = [
            'publicKey' => $b64url("\x04" . $x . $y),
            'privateKey' => $b64url($d),
        ];

        // Validate generated keys with minishlink/web-push
        VAPID::validate([
            'subject' => 'mailto:support@vyora.com',
            'publicKey' => $pair['publicKey'],
            'privateKey' => $pair['privateKey'],
        ]);

        return $pair;
    }
}
