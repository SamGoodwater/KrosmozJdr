<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Project;

use App\Services\Project\ProjectBackupService;
use PHPUnit\Framework\TestCase;

class ProjectBackupServiceTest extends TestCase
{
    public function test_prune_removes_old_backup_files_only(): void
    {
        $dir = sys_get_temp_dir().'/kz_backup_test_'.uniqid('', true);
        self::assertTrue(mkdir($dir, 0700, true));

        try {
            $oldMysql = $dir.'/project-backup_oldrun_mysql.sql.gz';
            $oldStorage = $dir.'/project-backup_oldrun_storage.tar.gz';
            $recent = $dir.'/project-backup_newrun_mysql.sql.gz';
            $noise = $dir.'/other-file.txt';

            touch($oldMysql, time() - 40 * 86400);
            touch($oldStorage, time() - 40 * 86400);
            touch($recent, time() - 86400);
            file_put_contents($noise, 'x');

            // Sans ancre mensuelle : les run_id legacy n’ont pas de date YYYY-MM-DD.
            $service = new ProjectBackupService($dir, 14, 'mysqldump', 'project-backup', keepEarliestPerMonth: false);
            $removed = $service->pruneOldBackups(false, fn () => null, fn () => null);

            self::assertSame(2, $removed);
            self::assertFileDoesNotExist($oldMysql);
            self::assertFileDoesNotExist($oldStorage);
            self::assertFileExists($recent);
            self::assertFileExists($noise);
        } finally {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
    }

    public function test_prune_dry_run_does_not_delete(): void
    {
        $dir = sys_get_temp_dir().'/kz_backup_dry_'.uniqid('', true);
        self::assertTrue(mkdir($dir, 0700, true));

        try {
            $old = $dir.'/project-backup_x_mysql.sql.gz';
            touch($old, time() - 40 * 86400);

            $service = new ProjectBackupService($dir, 14, 'mysqldump', 'project-backup', keepEarliestPerMonth: false);
            $removed = $service->pruneOldBackups(true, fn () => null, fn () => null);

            self::assertSame(1, $removed);
            self::assertFileExists($old);
            unlink($old);
        } finally {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
    }

    public function test_prune_removes_old_zip_archives(): void
    {
        $dir = sys_get_temp_dir().'/kz_backup_zip_prune_'.uniqid('', true);
        self::assertTrue(mkdir($dir, 0700, true));

        try {
            $oldZip = $dir.'/project-backup_2020-01-15_04-00-00_0001.zip';
            $recentZip = $dir.'/project-backup_2026-10-05_04-00-00_0002.zip';
            file_put_contents($oldZip, 'PK');
            file_put_contents($recentZip, 'PK');
            touch($oldZip, time() - 40 * 86400);
            touch($recentZip, time() - 86400);

            // Sans autre archive en janv. 2020, le 15 serait ancre : on désactive pour ce cas âge seul.
            $service = new ProjectBackupService($dir, 14, 'mysqldump', 'project-backup', keepEarliestPerMonth: false);
            $removed = $service->pruneOldBackups(false, fn () => null, fn () => null);

            self::assertSame(1, $removed);
            self::assertFileDoesNotExist($oldZip);
            self::assertFileExists($recentZip);
        } finally {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
    }

    public function test_prune_keeps_earliest_day_of_each_month_forever(): void
    {
        $dir = sys_get_temp_dir().'/kz_backup_monthly_'.uniqid('', true);
        self::assertTrue(mkdir($dir, 0700, true));

        try {
            // Mars : pas de 1er → le 2 est l’ancre ; le 15 doit partir.
            $anchorMarch = $dir.'/project-backup_2026-03-02_11-30-00_0001.zip';
            $midMarch = $dir.'/project-backup_2026-03-15_22-30-00_0002.zip';
            // Avril : le 1er est l’ancre ; le 3 part.
            $anchorApril = $dir.'/project-backup_2026-04-01_11-30-00_0003.zip';
            $laterApril = $dir.'/project-backup_2026-04-03_22-30-00_0004.zip';
            // Récent (< 14 j) : gardé même sans être ancre.
            $recent = $dir.'/project-backup_2026-11-20_11-30-00_0005.zip';

            foreach ([$anchorMarch, $midMarch, $anchorApril, $laterApril, $recent] as $path) {
                file_put_contents($path, 'PK');
            }
            touch($anchorMarch, time() - 90 * 86400);
            touch($midMarch, time() - 80 * 86400);
            touch($anchorApril, time() - 70 * 86400);
            touch($laterApril, time() - 60 * 86400);
            touch($recent, time() - 2 * 86400);

            $service = new ProjectBackupService($dir, 14, 'mysqldump', 'project-backup');
            $logs = [];
            $removed = $service->pruneOldBackups(false, static function (string $m) use (&$logs): void {
                $logs[] = $m;
            }, fn () => null);

            self::assertSame(2, $removed);
            self::assertFileExists($anchorMarch);
            self::assertFileDoesNotExist($midMarch);
            self::assertFileExists($anchorApril);
            self::assertFileDoesNotExist($laterApril);
            self::assertFileExists($recent);
            self::assertTrue(
                (bool) array_filter($logs, static fn (string $l): bool => str_contains($l, 'ancre mensuelle') && str_contains($l, '2026-03-02'))
            );
        } finally {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
    }

    public function test_monthly_keeper_prefers_day_one_over_later_days(): void
    {
        $service = new ProjectBackupService(sys_get_temp_dir(), 14, 'mysqldump', 'project-backup');
        $keepers = $service->monthlyKeeperNames([
            [
                'name' => 'project-backup_2026-05-03_10-00-00_0002.zip',
                'mtime' => 1,
                'run_id' => '2026-05-03_10-00-00_0002',
                'created_at' => null,
            ],
            [
                'name' => 'project-backup_2026-05-01_22-00-00_0001.zip',
                'mtime' => 2,
                'run_id' => '2026-05-01_22-00-00_0001',
                'created_at' => null,
            ],
        ]);

        self::assertSame(
            ['project-backup_2026-05-01_22-00-00_0001.zip' => true],
            $keepers
        );
    }

    public function test_resolve_archive_name_rejects_traversal(): void
    {
        $service = new ProjectBackupService(sys_get_temp_dir(), 14, 'mysqldump', 'project-backup');

        $this->expectException(\InvalidArgumentException::class);
        $service->resolveArchiveName('../secret.zip');
    }
}
