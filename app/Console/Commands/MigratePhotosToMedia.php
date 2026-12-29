<?php

namespace App\Console\Commands;

use App\Models\Associado;
use App\Models\Carteirinha;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Throwable;

class MigratePhotosToMedia extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'appd:migrate-photos-to-media
        {--dry-run : Simula a migração sem gravar registros ou copiar arquivos}
        {--only=all : Escopo da migração (all, users, associados, carteirinhas)}
        {--chunk=100 : Quantidade de registros por lote}
        {--source-disk= : Disco de origem (padrão: config de filesystem)}
        {--target-disk= : Disco de destino (padrão: filament.default_filesystem_disk)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migra fotos de avatars/ e carteirinhas/ para a coleção media/ do Spatie Media Library';

    public function handle(): int
    {
        $only = $this->option('only');
        $chunk = max(1, (int) $this->option('chunk'));
        $dryRun = (bool) $this->option('dry-run');
        $mediaDisk = $this->option('target-disk') ?: config('filament.default_filesystem_disk');

        if (! in_array($only, ['all', 'users', 'associados', 'carteirinhas'], true)) {
            $this->error("Opção --only inválida: {$only}. Use: all, users, associados ou carteirinhas.");

            return self::FAILURE;
        }

        if ($dryRun) {
            $this->warn('Executando em modo --dry-run (nenhum arquivo ou registro será alterado).');
        }

        $targets = [
            'users' => [
                'query' => User::query()->whereNotNull('avatar_url')->where('avatar_url', '!=', ''),
                'column' => 'avatar_url',
                'collection' => 'avatars',
                'sourceDisk' => $this->option('source-disk') ?: config('filament.default_filesystem_disk'),
            ],
            'associados' => [
                'query' => Associado::query()->whereNotNull('foto')->where('foto', '!=', ''),
                'column' => 'foto',
                'collection' => 'associados_fotos',
                'sourceDisk' => $this->option('source-disk') ?: config('filament.default_filesystem_disk'),
            ],
            'carteirinhas' => [
                'query' => Carteirinha::query()->whereNotNull('foto')->where('foto', '!=', ''),
                'column' => 'foto',
                'collection' => 'carteirinhas_fotos',
                'sourceDisk' => $this->option('source-disk') ?: config('filament.default_filesystem_disk'),
            ],
        ];

        $selected = $only === 'all' ? array_keys($targets) : [$only];

        foreach ($selected as $key) {
            $config = $targets[$key];
            $this->migrateTarget(
                label: $key,
                query: $config['query'],
                column: $config['column'],
                collection: $config['collection'],
                sourceDisk: $config['sourceDisk'],
                mediaDisk: $mediaDisk,
                chunk: $chunk,
                dryRun: $dryRun,
            );
        }

        return self::SUCCESS;
    }

    private function migrateTarget(
        string $label,
        Builder $query,
        string $column,
        string $collection,
        string $sourceDisk,
        string $mediaDisk,
        int $chunk,
        bool $dryRun,
    ): void {
        $pendingQuery = (clone $query)->whereDoesntHave(
            'media',
            fn (Builder $mediaQuery) => $mediaQuery->where('collection_name', $collection)
        );

        $total = $pendingQuery->count();
        $this->info("[{$label}] {$total} registro(s) pendente(s) (origem: {$sourceDisk} -> destino: {$mediaDisk}/{$collection}).");

        if ($total === 0) {
            return;
        }

        $migrated = 0;
        $missing = 0;
        $failed = 0;

        $storage = Storage::disk($sourceDisk);
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $pendingQuery->chunkById($chunk, function ($records) use (
            $column,
            $collection,
            $sourceDisk,
            $mediaDisk,
            $dryRun,
            $storage,
            $bar,
            &$migrated,
            &$missing,
            &$failed,
        ): void {
            /** @var HasMedia $record */
            foreach ($records as $record) {
                $path = $record->{$column};

                try {
                    if (! $path || ! $storage->exists($path)) {
                        $missing++;
                        $bar->advance();

                        continue;
                    }

                    if (! $dryRun) {
                        $record->addMediaFromDisk($path, $sourceDisk)
                            ->preservingOriginal()
                            ->toMediaCollection($collection, $mediaDisk);
                    }

                    $migrated++;
                } catch (Throwable $exception) {
                    $failed++;
                    $this->newLine();
                    $this->error("Erro ao migrar {$record->getMorphClass()}#{$record->getKey()} ({$path}): {$exception->getMessage()}");
                }

                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();
        $this->line("[{$label}] Migrados: {$migrated} | Ausentes na origem: {$missing} | Falhas: {$failed}");
    }
}
