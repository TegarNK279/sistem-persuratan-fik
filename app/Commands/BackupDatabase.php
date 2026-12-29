<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RuntimeException;
use Throwable;

class BackupDatabase extends BaseCommand
{
    protected $group = 'Database';

    protected $name = 'db:backup';

    protected $description =
        'Mencadangkan struktur dan data database proyek ke file SQL.';

    protected $usage = 'db:backup';

    public function run(array $params)
    {
        $optionFile = null;
        $outputPath = null;

        try {
            /*
             * Ambil konfigurasi database yang digunakan CodeIgniter.
             * Password tidak ditampilkan atau diminta secara manual.
             */
            $databaseConfig = config('Database');
            $groupName = $databaseConfig->defaultGroup ?? 'default';
            $dbConfig = $databaseConfig->{$groupName} ?? null;

            if (!is_array($dbConfig)) {
                throw new RuntimeException(
                    'Konfigurasi database default tidak ditemukan.'
                );
            }

            $hostname = (string) ($dbConfig['hostname'] ?? '');
            $username = (string) ($dbConfig['username'] ?? '');
            $password = (string) ($dbConfig['password'] ?? '');
            $database = (string) ($dbConfig['database'] ?? '');
            $port = (int) ($dbConfig['port'] ?? 3306);

            if (
                $hostname === ''
                || $username === ''
                || $database === ''
            ) {
                throw new RuntimeException(
                    'Host, username, atau nama database belum dikonfigurasi.'
                );
            }

            /*
             * Lokasi executable MySQL Dump.
             */
            $dumpExecutable =
                'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe';

            if (!is_file($dumpExecutable)) {
                throw new RuntimeException(
                    'mysqldump.exe tidak ditemukan pada lokasi: '
                    . $dumpExecutable
                );
            }

            /*
             * Pastikan folder backup tersedia.
             */
            $backupDirectory = 'C:\\Dev\\Backups';

            if (
                !is_dir($backupDirectory)
                && !mkdir($backupDirectory, 0775, true)
                && !is_dir($backupDirectory)
            ) {
                throw new RuntimeException(
                    'Folder backup tidak dapat dibuat.'
                );
            }

            $outputPath = $backupDirectory
                . DIRECTORY_SEPARATOR
                . 'sistem_persuratan_'
                . date('Y-m-d_His')
                . '.sql';

            /*
             * Buat file konfigurasi MySQL sementara.
             * Password tidak ditulis sebagai argumen perintah.
             */
            $optionFile = tempnam(sys_get_temp_dir(), 'mysql-backup-');

            if ($optionFile === false) {
                throw new RuntimeException(
                    'File konfigurasi sementara gagal dibuat.'
                );
            }

            $quoteOption = static function (string $value): string {
                $value = str_replace(
                    ["\\", '"', "\r", "\n"],
                    ["\\\\", '\\"', '\\r', '\\n'],
                    $value
                );

                return '"' . $value . '"';
            };

            $optionContents =
                "[client]\r\n"
                . 'host=' . $quoteOption($hostname) . "\r\n"
                . 'user=' . $quoteOption($username) . "\r\n"
                . 'password=' . $quoteOption($password) . "\r\n"
                . 'port=' . $port . "\r\n"
                . "protocol=TCP\r\n"
                . "default-character-set=utf8mb4\r\n";

            if (
                file_put_contents(
                    $optionFile,
                    $optionContents,
                    LOCK_EX
                ) === false
            ) {
                throw new RuntimeException(
                    'Konfigurasi MySQL sementara gagal ditulis.'
                );
            }

            /*
             * Ekspor struktur, data, trigger, routine, dan event.
             * File output dibuat dengan nama unik agar tidak
             * menimpa backup sebelumnya.
             */
            $command = [
                $dumpExecutable,
                '--defaults-extra-file=' . $optionFile,
                '--single-transaction',
                '--routines',
                '--triggers',
                '--events',
                '--hex-blob',
                '--no-tablespaces',
                '--default-character-set=utf8mb4',
                '--databases',
                $database,
                '--result-file=' . $outputPath,
            ];

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $process = proc_open(
                $command,
                $descriptors,
                $pipes,
                ROOTPATH
            );

            if (!is_resource($process)) {
                throw new RuntimeException(
                    'Proses mysqldump gagal dijalankan.'
                );
            }

            fclose($pipes[0]);

            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);

            fclose($pipes[1]);
            fclose($pipes[2]);

            $exitCode = proc_close($process);

            if ($exitCode !== 0) {
                if (is_file($outputPath)) {
                    @unlink($outputPath);
                }

                $detail = trim((string) $stderr);

                throw new RuntimeException(
                    'mysqldump gagal.'
                    . ($detail !== '' ? ' Detail: ' . $detail : '')
                );
            }

            if (
                !is_file($outputPath)
                || filesize($outputPath) === false
                || filesize($outputPath) <= 0
            ) {
                throw new RuntimeException(
                    'File backup tidak ditemukan atau berukuran kosong.'
                );
            }

            CLI::write('', 'green');
            CLI::write('BACKUP DATABASE BERHASIL', 'green');
            CLI::write('Database: ' . $database);
            CLI::write('Lokasi: ' . $outputPath);
            CLI::write(
                'Ukuran: '
                . number_format(filesize($outputPath))
                . ' byte'
            );

        } catch (Throwable $e) {
            if (
                $outputPath !== null
                && is_file($outputPath)
                && filesize($outputPath) === 0
            ) {
                @unlink($outputPath);
            }

            CLI::error('Backup database gagal.');
            CLI::error($e->getMessage());

            return EXIT_ERROR;

        } finally {
            /*
             * Hapus file sementara yang berisi konfigurasi
             * koneksi sesegera mungkin.
             */
            if (
                $optionFile !== null
                && is_file($optionFile)
            ) {
                @unlink($optionFile);
            }
        }

        return EXIT_SUCCESS;
    }
}
