<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

/**
 * Contexte de menus déjà résolu (ids), passé au calcul de la fiche.
 */
final class NpcCareerContext
{
    /**
     * @param  array{id: int, name: string}|null  $passive
     * @param  list<array{id: int, name: string, level: int}>  $classCapabilities
     * @param  array<string, mixed>|null  $specialization
     * @param  list<array{id: int, name: string}>  $classLanguages
     */
    public function __construct(
        public readonly ?array $passive,
        public readonly array $classCapabilities,
        public readonly ?array $specialization,
        public readonly ?int $commonLanguageId,
        public readonly array $classLanguages = [],
    ) {}
}
