<?php

declare(strict_types=1);

/**
 * Rapport lecture seule : écarts entre sources seed (novembre) et la base restaurée.
 *
 * Usage : php scripts/recovery-diff-report.php
 * Sortie : storage/app/recovery/report-YYYY-MM-DD.md
 */

use App\Models\Entity\Aptitude;
use App\Models\Entity\Breed;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Specialization;
use App\Models\Entity\Spell;
use App\Models\Section;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$outDir = storage_path('app/recovery');
if (! is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}
$date = now()->format('Y-m-d');
$reportPath = $outDir.'/report-'.$date.'.md';

$lines = [];
$lines[] = '# Rapport récupération — base vs fichiers seed';
$lines[] = '';
$lines[] = 'Généré le '.now()->toDateTimeString().'.';
$lines[] = '';
$lines[] = 'Statuts :';
$lines[] = '- `fichier_plus_recent` — le fichier seed a un contenu différent / plus riche que la base ; overwrite recommandé';
$lines[] = '- `seulement_en_base` — présent en base, absent des sources seed (à protéger)';
$lines[] = '- `identique` — aligné (ou écart négligeable)';
$lines[] = '- `manque_en_base` — dans le fichier, absent de la base';
$lines[] = '';

function normalizeText(?string $html): string
{
    $t = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = preg_replace('/\s+/u', ' ', $t) ?? '';

    return trim(mb_strtolower($t));
}

function effectDiffers(?string $a, ?string $b): bool
{
    $na = normalizeText($a);
    $nb = normalizeText($b);
    if ($na === $nb) {
        return false;
    }
    if ($na === '' || $nb === '') {
        return $na !== $nb;
    }
    similar_text($na, $nb, $pct);

    return $pct < 92.0;
}

// ---------------------------------------------------------------------------
// Spécialisations
// ---------------------------------------------------------------------------
$lines[] = '## Spécialisations';
$lines[] = '';
$speDir = database_path('seeders/data/playable-specializations');
$speFiles = glob($speDir.'/*.php') ?: [];
$fileCapNames = [];
$fileAptNames = [];
$speSummary = ['fichier_plus_recent' => 0, 'manque_en_base' => 0, 'identique' => 0];

foreach ($speFiles as $path) {
    $base = basename($path);
    if (str_starts_with($base, '_')) {
        continue;
    }
    /** @var array<string, mixed> $data */
    $data = require $path;
    $name = (string) ($data['name'] ?? '');
    if ($name === '') {
        continue;
    }
    $capNames = [];
    $aptNames = [];
    foreach (($data['levels'] ?? []) as $level => $levelData) {
        if (! is_array($levelData)) {
            continue;
        }
        foreach (($levelData['capacities'] ?? []) as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $n = trim((string) ($entry['name'] ?? ''));
            if ($n === '') {
                continue;
            }
            $capNames[$n] = true;
            $fileCapNames[$n] = true;
            if (! empty($entry['archetype_variants']) && is_array($entry['archetype_variants'])) {
                foreach ($entry['archetype_variants'] as $variant) {
                    if (! is_array($variant)) {
                        continue;
                    }
                    $vn = trim((string) ($variant['name'] ?? ''));
                    if ($vn !== '') {
                        $capNames[$vn] = true;
                        $fileCapNames[$vn] = true;
                    }
                }
            }
        }
        foreach (($levelData['aptitudes'] ?? []) as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $n = trim((string) ($entry['name'] ?? ''));
            if ($n !== '') {
                $aptNames[$n] = true;
                $fileAptNames[$n] = true;
            }
        }
    }

    $spe = Specialization::query()->where('name', $name)->first();
    if ($spe === null) {
        $speSummary['manque_en_base']++;
        $lines[] = "- **{$name}** (`{$base}`) — `manque_en_base`";

        continue;
    }
    $dbCaps = $spe->capabilities()->pluck('capabilities.name')->map(fn ($n) => (string) $n)->all();
    $dbApts = method_exists($spe, 'aptitudes')
        ? $spe->aptitudes()->pluck('aptitudes.name')->map(fn ($n) => (string) $n)->all()
        : [];
    $missingCaps = array_values(array_diff(array_keys($capNames), $dbCaps));
    $extraCaps = array_values(array_diff($dbCaps, array_keys($capNames)));
    $missingApts = array_values(array_diff(array_keys($aptNames), $dbApts));
    $status = ($missingCaps !== [] || $missingApts !== [] || $extraCaps !== [])
        ? 'fichier_plus_recent'
        : 'identique';
    if ($status === 'fichier_plus_recent') {
        $speSummary['fichier_plus_recent']++;
    } else {
        $speSummary['identique']++;
    }
    $lines[] = sprintf(
        '- **%s** — `%s` (fichier caps=%d, base=%d; apts fichier=%d, base=%d)',
        $name,
        $status,
        count($capNames),
        count($dbCaps),
        count($aptNames),
        count($dbApts)
    );
    if ($missingCaps !== []) {
        $extra = count($missingCaps) > 20 ? '…' : '';
        $lines[] = '  - caps manquantes en base : '.implode(', ', array_slice($missingCaps, 0, 20)).$extra;
    }
    if ($extraCaps !== []) {
        $extra = count($extraCaps) > 20 ? '…' : '';
        $lines[] = '  - caps seulement en base (liaison) : '.implode(', ', array_slice($extraCaps, 0, 20)).$extra;
    }
    if ($missingApts !== []) {
        $lines[] = '  - aptitudes manquantes en base : '.implode(', ', $missingApts);
    }
}
$lines[] = '';
$lines[] = 'Résumé spé : '.json_encode($speSummary, JSON_UNESCAPED_UNICODE);
$lines[] = '';

// Shared capabilities
$sharedPath = $speDir.'/_shared-capabilities.php';
if (is_file($sharedPath)) {
    /** @var list<array<string, mixed>> $shared */
    $shared = require $sharedPath;
    foreach ($shared as $entry) {
        if (! is_array($entry)) {
            continue;
        }
        $n = trim((string) ($entry['name'] ?? ''));
        if ($n !== '') {
            $fileCapNames[$n] = true;
        }
    }
}

// ---------------------------------------------------------------------------
// Passifs / capacités de classe
// ---------------------------------------------------------------------------
$lines[] = '## Passifs et capacités de classe (`class-passives.json`)';
$lines[] = '';
$passivePath = database_path('seeders/data/entities/capabilities/class-passives.json');
$passivePayload = json_decode((string) file_get_contents($passivePath), true, 512, JSON_THROW_ON_ERROR);
$passiveOnlyBase = [];
$classCapDiffs = [];
foreach (($passivePayload['entries'] ?? []) as $entry) {
    if (! is_array($entry)) {
        continue;
    }
    $names = [trim((string) ($entry['name'] ?? ''))];
    foreach (($entry['capabilities'] ?? []) as $cap) {
        if (is_array($cap)) {
            $names[] = trim((string) ($cap['name'] ?? ''));
            $fileCapNames[trim((string) ($cap['name'] ?? ''))] = true;
            $effect = (string) ($cap['effect'] ?? '');
            $db = Capability::query()->where('name', trim((string) ($cap['name'] ?? '')))->first();
            if ($db === null) {
                $classCapDiffs[] = '- **'.trim((string) ($cap['name'] ?? '')).'** — `manque_en_base`';
            } elseif (effectDiffers($effect, $db->effect)) {
                $classCapDiffs[] = '- **'.$db->name.'** — `fichier_plus_recent` (effet différent)';
            }
        }
    }
    $passiveName = $names[0];
    if ($passiveName !== '') {
        $fileCapNames[$passiveName] = true;
        $db = Capability::query()->where('name', $passiveName)->where('is_passive', true)->first();
        if ($db === null) {
            $classCapDiffs[] = "- **{$passiveName}** (passif) — `manque_en_base`";
        } elseif (effectDiffers((string) ($entry['effect'] ?? ''), $db->effect)) {
            $classCapDiffs[] = "- **{$passiveName}** (passif) — `fichier_plus_recent` (effet différent)";
        }
    }
}
if ($classCapDiffs === []) {
    $lines[] = 'Tous les passifs / capacités de classe du JSON sont présents ; effets alignés ou très proches.';
} else {
    $lines = array_merge($lines, $classCapDiffs);
}
$lines[] = '';

// Capacités des spés : détail fichier vs base
$lines[] = '## Capacités issues des spécialisations / shared';
$lines[] = '';
$capFromFiles = 0;
$capMissing = 0;
$capNewer = 0;
$capSame = 0;
$capMissingList = [];
$capNewerList = [];
foreach (array_keys($fileCapNames) as $capName) {
    if ($capName === '') {
        continue;
    }
    $capFromFiles++;
    $db = Capability::query()->where('name', $capName)->first();
    if ($db === null) {
        $capMissing++;
        $capMissingList[] = $capName;

        continue;
    }
    // Cherche un effet dans les fichiers spe
    $fileEffect = null;
    foreach ($speFiles as $path) {
        if (str_starts_with(basename($path), '_')) {
            continue;
        }
        $data = require $path;
        foreach (($data['levels'] ?? []) as $levelData) {
            if (! is_array($levelData)) {
                continue;
            }
            foreach (($levelData['capacities'] ?? []) as $entry) {
                if (! is_array($entry) || ($entry['link'] ?? false)) {
                    continue;
                }
                if (trim((string) ($entry['name'] ?? '')) === $capName) {
                    $fileEffect = (string) ($entry['effect'] ?? '');
                    break 3;
                }
                foreach (($entry['archetype_variants'] ?? []) as $variant) {
                    if (is_array($variant) && trim((string) ($variant['name'] ?? '')) === $capName) {
                        $fileEffect = (string) ($variant['effect'] ?? '');
                        break 4;
                    }
                }
            }
        }
    }
    if ($fileEffect !== null && effectDiffers($fileEffect, $db->effect)) {
        $capNewer++;
        $capNewerList[] = $capName;
    } else {
        $capSame++;
    }
}
$lines[] = "- Noms dans les sources spé/shared : **{$capFromFiles}**";
$lines[] = "- `manque_en_base` : **{$capMissing}**";
$lines[] = "- `fichier_plus_recent` (effet) : **{$capNewer}**";
$lines[] = "- `identique` / lien seul : **{$capSame}**";
if ($capMissingList !== []) {
    $lines[] = '';
    $lines[] = 'Manquantes en base :';
    foreach (array_slice($capMissingList, 0, 80) as $n) {
        $lines[] = "- {$n}";
    }
    if (count($capMissingList) > 80) {
        $lines[] = '- … +'.(count($capMissingList) - 80).' autres';
    }
}
if ($capNewerList !== []) {
    $lines[] = '';
    $lines[] = 'Effet fichier ≠ base :';
    foreach (array_slice($capNewerList, 0, 40) as $n) {
        $lines[] = "- {$n}";
    }
}
$lines[] = '';

// Aptitudes
$lines[] = '## Aptitudes';
$lines[] = '';
$aptDb = Aptitude::query()->count();
$lines[] = "- En base : **{$aptDb}**";
$lines[] = '- Dans les fichiers spé : **'.count($fileAptNames).'**';
if ($aptDb === 0 && $fileAptNames !== []) {
    $lines[] = '- Statut global : `manque_en_base` (tout le catalogue d’aptitudes des spés)';
    foreach (array_keys($fileAptNames) as $n) {
        $lines[] = "  - {$n}";
    }
}
$lines[] = '';

// ---------------------------------------------------------------------------
// Classes / breeds
// ---------------------------------------------------------------------------
$lines[] = '## Classes (`entities/breeds/*.json`)';
$lines[] = '';
$breedFiles = glob(database_path('seeders/data/entities/breeds/*.json')) ?: [];
foreach ($breedFiles as $path) {
    $payload = json_decode((string) file_get_contents($path), true);
    if (! is_array($payload)) {
        continue;
    }
    $name = (string) ($payload['name'] ?? '');
    if ($name === '') {
        continue;
    }
    $breed = Breed::query()->where('name', $name)->first();
    if ($breed === null) {
        $lines[] = "- **{$name}** — `manque_en_base`";

        continue;
    }
    $fileMech = normalizeText((string) ($payload['mechanics'] ?? $payload['mechanic'] ?? ''));
    $dbMech = normalizeText((string) ($breed->mechanics ?? ''));
    $status = ($fileMech !== '' && $fileMech !== $dbMech && similar_text($fileMech, $dbMech, $p) && $p < 90)
        ? 'fichier_plus_recent'
        : 'identique';
    // si mechanics vide dans JSON, on ne force pas
    if ($fileMech === '') {
        $status = 'identique';
    } elseif ($dbMech === '' && $fileMech !== '') {
        $status = 'fichier_plus_recent';
    }
    $lines[] = "- **{$name}** — `{$status}` (state={$breed->state})";
}
$lines[] = '';

// ---------------------------------------------------------------------------
// Sorts de classe (échantillon par fichier JSON)
// ---------------------------------------------------------------------------
$lines[] = '## Sorts de classe (fichiers JSON vs base)';
$lines[] = '';
$spellDir = database_path('seeders/data/entities/spells');
$spellJson = array_merge(
    glob($spellDir.'/*-level-1.json') ?: [],
    glob($spellDir.'/*-progression.json') ?: [],
);
$spellMissing = 0;
$spellNewer = 0;
$spellOk = 0;
$spellChecked = 0;
$spellMissingNames = [];
foreach ($spellJson as $path) {
    $payload = json_decode((string) file_get_contents($path), true);
    if (! is_array($payload)) {
        continue;
    }
    $entries = $payload['spells'] ?? $payload['entries'] ?? null;
    if (! is_array($entries)) {
        // structure breed catalog
        foreach ($payload as $key => $val) {
            if (is_array($val) && isset($val[0]) && is_array($val[0])) {
                $entries = $val;
                break;
            }
            if (is_array($val) && isset($val['name'])) {
                $entries = [$val];
                break;
            }
        }
    }
    if (! is_array($entries)) {
        // try nested variants
        $flat = [];
        $walk = function ($node) use (&$walk, &$flat): void {
            if (! is_array($node)) {
                return;
            }
            if (isset($node['name']) && (isset($node['effect']) || isset($node['official_id']) || isset($node['dofusdb_id']))) {
                $flat[] = $node;
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($payload);
        $entries = $flat;
    }
    foreach ($entries as $entry) {
        if (! is_array($entry)) {
            continue;
        }
        $name = trim((string) ($entry['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $spellChecked++;
        $q = Spell::query()->where('name', $name);
        if (! empty($entry['official_id'])) {
            $q = Spell::query()->where(function ($w) use ($entry, $name) {
                $w->where('official_id', $entry['official_id'])->orWhere('name', $name);
            });
        }
        $spell = $q->first();
        if ($spell === null) {
            $spellMissing++;
            if (count($spellMissingNames) < 40) {
                $spellMissingNames[] = $name.' ('.basename($path).')';
            }

            continue;
        }
        if (isset($entry['effect']) && effectDiffers((string) $entry['effect'], (string) $spell->effect)) {
            $spellNewer++;
        } else {
            $spellOk++;
        }
    }
}
$lines[] = "- Entrées inspectées : **{$spellChecked}**";
$lines[] = "- `manque_en_base` : **{$spellMissing}**";
$lines[] = "- `fichier_plus_recent` (effet) : **{$spellNewer}**";
$lines[] = "- `identique` : **{$spellOk}**";
if ($spellMissingNames !== []) {
    $lines[] = '';
    $lines[] = 'Exemples manquants :';
    foreach ($spellMissingNames as $n) {
        $lines[] = "- {$n}";
    }
}
$lines[] = '';

// ---------------------------------------------------------------------------
// Traits / conditions
// ---------------------------------------------------------------------------
$lines[] = '## Traits';
$lines[] = '';
$traitCatalog = require database_path('seeders/data/entities/creature-traits/playable-catalog.php');
$traitNames = [];
if (is_array($traitCatalog)) {
    foreach ($traitCatalog as $row) {
        if (is_array($row) && isset($row['name'])) {
            $traitNames[] = (string) $row['name'];
        } elseif (is_string($row)) {
            $traitNames[] = $row;
        }
    }
}
$traitMissing = [];
foreach ($traitNames as $n) {
    if (! CreatureTrait::query()->where('name', $n)->exists()) {
        $traitMissing[] = $n;
    }
}
$lines[] = '- Catalogue fichier : **'.count($traitNames).'** ; base : **'.CreatureTrait::query()->count().'**';
$lines[] = '- `manque_en_base` : **'.count($traitMissing).'**';
if ($traitMissing !== []) {
    foreach (array_slice($traitMissing, 0, 30) as $n) {
        $lines[] = "  - {$n}";
    }
}
$lines[] = '';

$lines[] = '## États (conditions)';
$lines[] = '';
$condCatalog = require database_path('seeders/data/entities/conditions/playable-catalog.php');
$condNames = [];
if (is_array($condCatalog)) {
    foreach ($condCatalog as $row) {
        if (is_array($row) && isset($row['name'])) {
            $condNames[] = (string) $row['name'];
        }
    }
}
$condMissing = [];
foreach ($condNames as $n) {
    if (! Condition::query()->where('name', $n)->exists()) {
        $condMissing[] = $n;
    }
}
$lines[] = '- Catalogue fichier : **'.count($condNames).'** ; base : **'.Condition::query()->count().'**';
$lines[] = '- `manque_en_base` : **'.count($condMissing).'**';
if ($condMissing !== []) {
    foreach ($condMissing as $n) {
        $lines[] = "  - {$n}";
    }
}
$lines[] = '';

// ---------------------------------------------------------------------------
// Règles (sections avec source_hash)
// ---------------------------------------------------------------------------
$lines[] = '## Règles CMS';
$lines[] = '';
$ruleMd = glob(base_path('private/game/rules/**/*.md')) ?: [];
if ($ruleMd === []) {
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('private/game/rules')));
    $ruleMd = [];
    foreach ($rii as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.md')) {
            $ruleMd[] = $file->getPathname();
        }
    }
}
$withHash = 0;
$sectionsSample = Section::query()->whereNotNull('data')->limit(5000)->get(['id', 'data', 'params']);
foreach ($sectionsSample as $section) {
    $data = is_array($section->data) ? $section->data : [];
    if (! empty($data['source_hash'])) {
        $withHash++;
    }
}
$lines[] = '- Fichiers règles `.md` : **'.count($ruleMd).'**';
$lines[] = "- Sections avec `data.source_hash` (échantillon) : **{$withHash}**";
$lines[] = '- Action prévue : `pages:import-rules-toc` (synchro sûre, sans `--force-content`).';
$lines[] = '';

// ---------------------------------------------------------------------------
// Capacités seulement en base (hors catalogue fichier)
// ---------------------------------------------------------------------------
$lines[] = '## Capacités seulement en base (à protéger si détachement)';
$lines[] = '';
$dbCapNames = Capability::query()->orderBy('name')->pluck('name')->map(fn ($n) => (string) $n)->all();
$onlyBase = array_values(array_filter($dbCapNames, static fn (string $n): bool => ! isset($fileCapNames[$n])));
$lines[] = '- Total capacités base : **'.count($dbCapNames).'**';
$lines[] = '- Présentes dans sources spé/passifs : **'.count(array_intersect($dbCapNames, array_keys($fileCapNames))).'**';
$lines[] = '- `seulement_en_base` (hors ces sources) : **'.count($onlyBase).'** — souvent scrap / legacy ; ne pas purge globale';
$lines[] = '';
$lines[] = '## Recommandation';
$lines[] = '';
$lines[] = '1. Réimporter **ClassBreedSeeder**, **CapabilitySeeder**, **SpellSeeder**, **SpecializationSeeder**, traits/états, BreedSeeder, rules TOC.';
$lines[] = '2. Ne pas lancer `project:seed --overwrite` complet (SubEffect / mappings / Essentiel).';
$lines[] = '3. Après reseed : aptitudes devraient passer de 0 à '.count($fileAptNames).'.';
$lines[] = '';

file_put_contents($reportPath, implode("\n", $lines)."\n");
echo "Report written: {$reportPath}\n";
echo "spe newer={$speSummary['fichier_plus_recent']} missing={$speSummary['manque_en_base']}\n";
echo "caps missing={$capMissing} newer={$capNewer}\n";
echo 'apts file='.count($fileAptNames)." db={$aptDb}\n";
echo "spells missing={$spellMissing} newer={$spellNewer}\n";
