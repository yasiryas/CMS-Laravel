<?php

declare(strict_types=1);

namespace App\Support\Install;

class RequirementChecker
{
    /**
     * @return array<int, array{key: string, label: string, ok: bool, required: bool, hint: string}>
     */
    public function checks(): array
    {
        return [
            $this->check('php', 'PHP >= 8.3', version_compare(PHP_VERSION, '8.3.0', '>='), true, 'Versi PHP saat ini: '.PHP_VERSION),
            $this->check('pdo_mysql', 'Ekstensi pdo_mysql', extension_loaded('pdo_mysql'), true, 'Aktifkan ekstensi pdo_mysql di php.ini.'),
            $this->check('mbstring', 'Ekstensi mbstring', extension_loaded('mbstring'), true, 'Aktifkan ekstensi mbstring di php.ini.'),
            $this->check('openssl', 'Ekstensi openssl', extension_loaded('openssl'), true, 'Aktifkan ekstensi openssl di php.ini.'),
            $this->check('fileinfo', 'Ekstensi fileinfo', extension_loaded('fileinfo'), true, 'Aktifkan ekstensi fileinfo di php.ini.'),
            $this->check('ctype', 'Ekstensi ctype', extension_loaded('ctype'), true, 'Aktifkan ekstensi ctype di php.ini.'),
            $this->check('curl', 'Ekstensi curl', extension_loaded('curl'), true, 'Aktifkan ekstensi curl di php.ini.'),
            $this->check('tokenizer', 'Ekstensi tokenizer', extension_loaded('tokenizer'), true, 'Aktifkan ekstensi tokenizer di php.ini.'),
            $this->check('xml', 'Ekstensi xml', extension_loaded('xml'), true, 'Aktifkan ekstensi xml di php.ini.'),
            $this->check('json', 'Ekstensi json', extension_loaded('json'), true, 'Aktifkan ekstensi json di php.ini.'),
            $this->check('env_writable', 'Folder aplikasi dapat ditulis', is_writable(base_path()), true, 'Pastikan folder root aplikasi dapat ditulis untuk membuat .env.'),
            $this->check('bootstrap_cache_writable', 'bootstrap/cache dapat ditulis', is_writable(base_path('bootstrap/cache')), true, 'Beri izin tulis pada folder bootstrap/cache.'),
            $this->check('storage_writable', 'storage dapat ditulis', is_writable(storage_path()), true, 'Beri izin tulis pada folder storage.'),
            $this->check('storage_framework_writable', 'storage/framework dapat ditulis', is_writable(storage_path('framework')), true, 'Beri izin tulis pada folder storage/framework.'),
            $this->check('storage_logs_writable', 'storage/logs dapat ditulis', is_writable(storage_path('logs')), true, 'Beri izin tulis pada folder storage/logs.'),
            $this->check('build_manifest', 'Aset frontend sudah dibangun', is_file(public_path('build/manifest.json')), true, 'Jalankan npm run build untuk menghasilkan public/build/manifest.json.'),
            $this->check('intl', 'Ekstensi intl (opsional)', extension_loaded('intl'), false, 'Disarankan untuk format tanggal dan angka yang lebih lengkap.'),
        ];
    }

    public function passes(): bool
    {
        foreach ($this->checks() as $check) {
            if ($check['required'] && ! $check['ok']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{key: string, label: string, ok: bool, required: bool, hint: string}
     */
    private function check(string $key, string $label, bool $ok, bool $required, string $hint): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'ok' => $ok,
            'required' => $required,
            'hint' => $hint,
        ];
    }
}
