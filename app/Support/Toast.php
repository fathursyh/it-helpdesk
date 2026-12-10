<?php

namespace App\Support;

use Flux\Flux;
use Illuminate\Support\Facades\Session;
use Livewire\Component;

class Toast
{
    public const string SESSION_KEY = 'toasts';

    /**
     * Show a toast notification from either a Livewire component or a standard Laravel backend request.
     *
     * @param  array<string, mixed>|null  $link
     * @param  array<string, mixed>|null  $action
     */
    public static function show(
        string $text,
        ?string $heading = null,
        int $duration = 5000,
        ?string $variant = null,
        ?string $position = null,
        ?array $link = null,
        ?array $action = null,
    ): void {
        if (self::inLivewireRequest()) {
            Flux::toast(
                text: $text,
                heading: $heading,
                duration: $duration,
                variant: $variant,
                position: $position,
                link: $link,
                action: $action,
            );

            return;
        }

        self::flash(
            text: $text,
            heading: $heading,
            duration: $duration,
            variant: $variant,
            position: $position,
            link: $link,
            action: $action,
        );
    }

    /**
     * Show a success toast notification.
     */
    public static function success(
        string $text,
        ?string $heading = null,
        int $duration = 5000,
        ?string $position = null,
    ): void {
        self::show(
            text: $text,
            heading: $heading,
            duration: $duration,
            variant: 'success',
            position: $position,
        );
    }

    /**
     * Show a danger toast notification.
     */
    public static function danger(
        string $text,
        ?string $heading = null,
        int $duration = 5000,
        ?string $position = null,
    ): void {
        self::show(
            text: $text,
            heading: $heading,
            duration: $duration,
            variant: 'danger',
            position: $position,
        );
    }

    /**
     * Show an error toast notification (alias for danger).
     */
    public static function error(
        string $text,
        ?string $heading = null,
        int $duration = 5000,
        ?string $position = null,
    ): void {
        self::danger(
            text: $text,
            heading: $heading,
            duration: $duration,
            position: $position,
        );
    }

    /**
     * Show a warning toast notification.
     */
    public static function warning(
        string $text,
        ?string $heading = null,
        int $duration = 5000,
        ?string $position = null,
    ): void {
        self::show(
            text: $text,
            heading: $heading,
            duration: $duration,
            variant: 'warning',
            position: $position,
        );
    }

    /**
     * Show an informational toast notification.
     */
    public static function info(
        string $text,
        ?string $heading = null,
        int $duration = 5000,
        ?string $position = null,
    ): void {
        self::show(
            text: $text,
            heading: $heading,
            duration: $duration,
            variant: 'info',
            position: $position,
        );
    }

    /**
     * Flash a toast notification to the session for the next HTTP response.
     *
     * @param  array<string, mixed>|null  $link
     * @param  array<string, mixed>|null  $action
     */
    public static function flash(
        string $text,
        ?string $heading = null,
        int $duration = 5000,
        ?string $variant = null,
        ?string $position = null,
        ?array $link = null,
        ?array $action = null,
    ): void {
        $toasts = Session::get(self::SESSION_KEY, []);

        if (! is_array($toasts)) {
            $toasts = [];
        }

        $toasts[] = self::buildPayload(
            text: $text,
            heading: $heading,
            duration: $duration,
            variant: $variant,
            position: $position,
            link: $link,
            action: $action,
        );

        Session::flash(self::SESSION_KEY, $toasts);
    }

    /**
     * Collect and clear any pending toast payloads from the current session.
     *
     * @return list<array{text: string, heading?: string, duration?: int, variant?: string, position?: string, link?: array<string, mixed>, action?: array<string, mixed>}>
     */
    public static function pullFromSession(): array
    {
        $payloads = [];

        $flashedToasts = Session::get(self::SESSION_KEY, []);

        if (is_array($flashedToasts)) {
            foreach ($flashedToasts as $toast) {
                $normalized = self::normalizeSessionToast($toast);

                if ($normalized !== null) {
                    $payloads[] = $normalized;
                }
            }
        }

        if (Session::has('toast')) {
            $normalized = self::normalizeSessionToast(Session::get('toast'));

            if ($normalized !== null) {
                $payloads[] = $normalized;
            }
        }

        $variantFlashKeys = [
            'success' => 'success',
            'error' => 'danger',
            'warning' => 'warning',
            'info' => 'info',
        ];

        foreach ($variantFlashKeys as $sessionKey => $variant) {
            $message = Session::get($sessionKey);

            if (is_string($message) && $message !== '') {
                $payloads[] = self::buildPayload(text: $message, variant: $variant);
            }
        }

        if ($payloads !== []) {
            Session::forget([self::SESSION_KEY, 'toast', ...array_keys($variantFlashKeys)]);
        }

        return $payloads;
    }

    /**
     * Determine whether execution is currently inside an active Livewire component request.
     */
    protected static function inLivewireRequest(): bool
    {
        return app()->bound('livewire') && app('livewire')->current() instanceof Component;
    }

    /**
     * Normalize a raw session toast entry into a Flux-compatible payload.
     *
     * @return array{text: string, heading?: string, duration?: int, variant?: string, position?: string, link?: array<string, mixed>, action?: array<string, mixed>}|null
     */
    protected static function normalizeSessionToast(mixed $toast): ?array
    {
        if (is_string($toast) && $toast !== '') {
            return self::buildPayload(text: $toast);
        }

        if (! is_array($toast)) {
            return null;
        }

        $text = $toast['text'] ?? $toast['message'] ?? null;

        if (! is_string($text) || $text === '') {
            return null;
        }

        return self::buildPayload(
            text: $text,
            heading: isset($toast['heading']) && is_string($toast['heading']) ? $toast['heading'] : null,
            duration: isset($toast['duration']) && is_int($toast['duration']) ? $toast['duration'] : 5000,
            variant: isset($toast['variant']) && is_string($toast['variant']) ? $toast['variant'] : null,
            position: isset($toast['position']) && is_string($toast['position']) ? $toast['position'] : null,
            link: isset($toast['link']) && is_array($toast['link']) ? $toast['link'] : null,
            action: isset($toast['action']) && is_array($toast['action']) ? $toast['action'] : null,
        );
    }

    /**
     * Build a Flux-compatible toast payload array.
     *
     * @param  array<string, mixed>|null  $link
     * @param  array<string, mixed>|null  $action
     * @return array{text: string, heading?: string, duration?: int, variant?: string, position?: string, link?: array<string, mixed>, action?: array<string, mixed>}
     */
    protected static function buildPayload(
        string $text,
        ?string $heading = null,
        int $duration = 5000,
        ?string $variant = null,
        ?string $position = null,
        ?array $link = null,
        ?array $action = null,
    ): array {
        $payload = [
            'text' => $text,
            'duration' => $duration,
        ];

        if ($heading !== null && $heading !== '') {
            $payload['heading'] = $heading;
        }

        if ($variant !== null && $variant !== '') {
            $payload['variant'] = $variant;
        }

        if ($position !== null && $position !== '') {
            $payload['position'] = $position;
        }

        if ($link !== null && $link !== []) {
            $payload['link'] = $link;
        }

        if ($action !== null && $action !== []) {
            $payload['action'] = $action;
        }

        return $payload;
    }
}
