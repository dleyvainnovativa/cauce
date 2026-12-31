<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Traffic-light status for a workflow step or document (spec §5.7).
 *
 * This enum is the single source of truth for the labels, colors and
 * thresholds used across the dashboard, the monitor and notifications.
 * Keep the hex values in sync with resources/scss/_tokens.scss.
 *
 * NOTE: "operational status" (paused / waiting / completed) and
 * "deadline status" (green / amber / red by elapsed %) are distinct
 * concepts. `fromState()` resolves the single color to show by letting
 * operational states take precedence over the deadline calculation.
 */
enum StepStatus: string
{
    case Green = 'green';   // En tiempo        — < warning threshold elapsed
    case Amber = 'amber';   // Próximo a vencer — warning threshold .. 100%
    case Red   = 'red';     // Vencido          — > 100% elapsed
    case Gray  = 'gray';    // En espera        — pending / paused / waiting
    case Blue  = 'blue';    // Completado

    public function label(): string
    {
        return match ($this) {
            self::Green => 'En tiempo',
            self::Amber => 'Próximo a vencer',
            self::Red   => 'Vencido',
            self::Gray  => 'En espera',
            self::Blue  => 'Completado',
        };
    }

    /** Hex color (mirrors _tokens.scss). */
    public function color(): string
    {
        return match ($this) {
            self::Green => '#207457',
            self::Amber => '#a66c14',
            self::Red   => '#b83938',
            self::Gray  => '#6b7a72',
            self::Blue  => '#547eaa',
        };
    }

    /** CSS modifier used by table time cells on the dashboard. */
    public function timeClass(): string
    {
        return match ($this) {
            self::Red   => 'red',
            self::Amber => 'amber',
            self::Green => 'green',
            default     => '',
        };
    }

    /**
     * Resolve the deadline color from elapsed percentage.
     *
     * @param  float  $elapsedPct     0..∞ (100 = exactly at deadline)
     * @param  float  $warningPct     configurable warning threshold (default 75)
     */
    public static function fromElapsed(float $elapsedPct, float $warningPct = 75.0): self
    {
        return match (true) {
            $elapsedPct > 100.0      => self::Red,
            $elapsedPct >= $warningPct => self::Amber,
            default                  => self::Green,
        };
    }

    /**
     * Resolve the single status to display, with operational states
     * (completed / waiting) overriding the deadline color.
     */
    public static function fromState(
        float $elapsedPct,
        bool $completed = false,
        bool $waiting = false,
        float $warningPct = 75.0,
    ): self {
        return match (true) {
            $completed => self::Blue,
            $waiting   => self::Gray,
            default    => self::fromElapsed($elapsedPct, $warningPct),
        };
    }
}
