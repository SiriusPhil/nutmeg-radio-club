<?php

namespace App\Widgets;

use App\Models\User;

class QuickLinksWidget extends Widget
{
    public function key(): string { return 'quick-links'; }
    public function name(): string { return 'Quick links'; }
    public function description(): string { return 'Your own list of links.'; }
    public function icon(): string { return 'list'; }

    public function settings(User $user): array
    {
        return [
            'title' => ['type' => 'text', 'label' => 'Title', 'default' => ''],
            'links' => ['type' => 'textarea', 'label' => 'Links, one per line: Name | https://…', 'default' => "QRZ | https://www.qrz.com\nARRL | https://www.arrl.org\nPSK Reporter | https://pskreporter.info/pskmap.html\nRepeaterBook | https://www.repeaterbook.com"],
        ];
    }

    public function data(User $user, array $options): array
    {
        $links = collect(preg_split('/\R/', (string) $options['links']))
            ->map(fn ($line) => array_map('trim', explode('|', $line, 2)))
            ->filter(fn ($p) => count($p) === 2 && preg_match('#^https?://#i', $p[1]))
            ->map(fn ($p) => ['label' => $p[0] ?: $p[1], 'url' => $p[1]])
            ->values();

        return compact('links');
    }
}
