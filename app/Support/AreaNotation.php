<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Validation stricte de la notation de zone Krosmoz (Effect.area, etc.).
 *
 * @see docs/features/effects/README.md
 */
final class AreaNotation
{
    /**
     * Chaîne vide ou null = valide (champ optionnel).
     */
    public static function isValid(?string $area): bool
    {
        if ($area === null) {
            return true;
        }
        $s = trim($area);
        if ($s === '') {
            return true;
        }
        if (strlen($s) > 64) {
            return false;
        }

        if ($s === 'point') {
            return true;
        }

        if (preg_match('/^line-1x(\d+)$/', $s, $m)) {
            return (int) $m[1] >= 1;
        }

        if (preg_match('/^cross-(\d+)-(\d+)$/', $s, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];

            return $a <= $b;
        }

        if (preg_match('/^circle-(\d+)-(\d+)$/', $s, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];

            return $a <= $b;
        }

        if (preg_match('/^rect-(\d+)x(\d+)$/', $s, $m)) {
            return (int) $m[1] >= 1 && (int) $m[2] >= 1;
        }

        if (preg_match('/^shape-(\d+)$/', $s, $m)) {
            return (int) $m[1] >= 1;
        }

        if (preg_match('/^shape-(\d+)-(\d+)-(\d+)$/', $s, $m)) {
            return (int) $m[1] >= 1;
        }

        return false;
    }

    /**
     * Forme affichée : un rectangle 1×N est une ligne, une case seule est un point.
     *
     * @return string|null point|line|cross|circle|rect, ou null si la notation n’est pas une forme connue
     *
     * @example AreaNotation::displayShape('rect-1x4') // 'line'
     */
    public static function displayShape(?string $area): ?string
    {
        if ($area === null) {
            return null;
        }
        $s = trim($area);
        if ($s === '' || $s === 'point') {
            return $s === 'point' ? 'point' : null;
        }

        if (preg_match('/^line-1x(\d+)$/', $s, $m)) {
            return (int) $m[1] <= 1 ? 'point' : 'line';
        }

        if (preg_match('/^rect-(\d+)x(\d+)$/', $s, $m)) {
            $w = (int) $m[1];
            $h = (int) $m[2];
            if ($w === 1 && $h === 1) {
                return 'point';
            }
            if ($w === 1 || $h === 1) {
                return 'line';
            }

            return 'rect';
        }

        if (preg_match('/^cross-(\d+)-(\d+)$/', $s, $m)) {
            return (int) $m[2] < 1 ? 'point' : 'cross';
        }

        if (preg_match('/^circle-(\d+)-(\d+)$/', $s, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];
            if ($a === 0 && $b === 0) {
                return 'point';
            }
            if ($a === 0 && $b > 0) {
                return 'rect';
            }

            return 'circle';
        }

        return null;
    }

    /**
     * Libellé français pour les vues de sort (icône + texte).
     *
     * Unique, Ligne de N, Rectangle de X par Y, Croix de N (le centre ne compte pas).
     * Un cercle plein (0 à R) est un carré de côté 2R+1 : on l’écrit comme un rectangle.
     * Un anneau (rayon min > 0) reste un cercle.
     *
     * @return string Chaîne vide si null/vide ; sinon phrase lisible ; notation brute en dernier recours
     *
     * @example AreaNotation::describeInFrench('circle-0-2') // 'Rectangle de 5 par 5'
     */
    public static function describeInFrench(?string $area): string
    {
        if ($area === null) {
            return '';
        }
        $s = trim($area);
        if ($s === '') {
            return '';
        }

        if ($s === 'point') {
            return 'Unique';
        }

        if (preg_match('/^line-1x(\d+)$/', $s, $m)) {
            $n = (int) $m[1];

            return $n <= 1 ? 'Unique' : "Ligne de {$n}";
        }

        if (preg_match('/^rect-(\d+)x(\d+)$/', $s, $m)) {
            $w = (int) $m[1];
            $h = (int) $m[2];
            if ($w === 1 && $h === 1) {
                return 'Unique';
            }
            if ($w === 1 || $h === 1) {
                return 'Ligne de '.max($w, $h);
            }

            return "Rectangle de {$w} par {$h}";
        }

        if (preg_match('/^cross-(\d+)-(\d+)$/', $s, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];
            if ($b < 1) {
                return 'Unique';
            }
            if ($a <= 0 || $a === $b) {
                return 'Croix de '.($a <= 0 ? $b : $a);
            }

            return "Croix de {$a} à {$b}";
        }

        if (preg_match('/^circle-(\d+)-(\d+)$/', $s, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];
            if ($a === 0 && $b === 0) {
                return 'Unique';
            }
            if ($a === 0 && $b > 0) {
                $side = 2 * $b + 1;

                return "Rectangle de {$side} par {$side}";
            }
            if ($a === $b) {
                return "Cercle de {$a}";
            }

            return "Cercle de {$a} à {$b}";
        }

        if (preg_match('/^shape-(\d+)$/', $s, $m)) {
            return 'Forme '.$m[1];
        }

        if (preg_match('/^shape-(\d+)-(\d+)-(\d+)$/', $s, $m)) {
            return 'Forme '.$m[1].' ('.$m[2].'–'.$m[3].')';
        }

        return $s;
    }
}
