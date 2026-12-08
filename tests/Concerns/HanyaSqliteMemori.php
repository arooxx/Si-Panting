<?php

namespace Tests\Concerns;

/**
 * RefreshDatabase menghapus semua tabel. Pasang pengaman ini supaya tes
 * tidak pernah menyentuh TiDB. Panggil sebelum parent::setUp().
 */
trait HanyaSqliteMemori
{
    protected function pastikanDatabaseUji(): void
    {
        $koneksi = $_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: null;
        $db = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: null;

        if ($koneksi !== 'sqlite' || $db !== ':memory:') {
            $this->markTestSkipped('Dilewati: phpunit.xml belum memakai sqlite :memory:, database asli tidak boleh disentuh.');
        }
    }
}
