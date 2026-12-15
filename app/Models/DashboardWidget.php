<?php

namespace App\Models;

use App\Widgets\Widget;
use App\Widgets\WidgetRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One widget on someone's home page (user_id null: the default layout). */
class DashboardWidget extends Model
{
    public const SIZES = ['third' => 'Small', 'half' => 'Half', 'two-thirds' => 'Large', 'full' => 'Full width'];

    protected $fillable = ['user_id', 'widget', 'size', 'position', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function definition(): ?Widget
    {
        return WidgetRegistry::get($this->widget);
    }

    /** Saved settings over the widget's defaults. */
    public function options(): array
    {
        return array_merge($this->definition()?->defaults() ?? [], $this->settings ?? []);
    }

    /** Grid classes: 6 columns on large screens, 2 on medium. */
    public function gridClass(): string
    {
        return match ($this->size) {
            'full' => 'md:col-span-2 lg:col-span-6',
            'two-thirds' => 'md:col-span-2 lg:col-span-4',
            'half' => 'md:col-span-1 lg:col-span-3',
            default => 'md:col-span-1 lg:col-span-2',
        };
    }
}
