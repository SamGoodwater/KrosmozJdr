<?php

declare(strict_types=1);

namespace App\Console\Commands\Spell;

use App\Services\Spell\SpellUsageDefaultsFiller;
use Illuminate\Console\Command;

/**
 * Remplit area / casting_time des sorts et degrés (durée uniquement si déjà sur un degré).
 *
 * @example php artisan spells:fill-usage-defaults
 */
final class SpellsFillUsageDefaultsCommand extends Command
{
    protected $signature = 'spells:fill-usage-defaults';

    protected $description = 'Remplit zone (point) et temps d’incantation (Instantané) manquants sur sorts / degrés.';

    public function handle(SpellUsageDefaultsFiller $filler): int
    {
        $stats = $filler->fill();

        $this->info('Sorts — area : '.$stats['spells_area']);
        $this->info('Sorts — casting_time : '.$stats['spells_casting_time']);
        $this->info('Sorts — duration (depuis degré) : '.$stats['spells_duration']);
        $this->info('Degrés — area : '.$stats['degrees_area']);
        $this->info('Degrés — casting_time : '.$stats['degrees_casting_time']);

        return self::SUCCESS;
    }
}
