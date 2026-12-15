<?php

namespace App\Http\Controllers;

use App\Models\DashboardWidget;
use App\Widgets\WidgetRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Each person's home page of widgets they can add, move, resize and set up. */
class DashboardController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $widgets = WidgetRegistry::layoutFor($user);

        $catalog = collect(WidgetRegistry::all())->filter(fn ($w) => $w->availableTo($user))
            ->map(fn ($w) => ['key' => $w->key(), 'name' => $w->name(), 'description' => $w->description(), 'icon' => $w->icon()])
            ->values();

        return view('dashboard', [
            'widgets' => $widgets,
            'rendered' => $widgets->mapWithKeys(fn ($w) => [$w->id => $this->renderSafely($w, $user)]),
            'catalog' => $catalog,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['widget' => ['required', Rule::in(array_keys(WidgetRegistry::all()))]]);
        $definition = WidgetRegistry::get($data['widget']);
        abort_unless($definition->availableTo($user), 403);
        abort_if($user->dashboardWidgets()->count() >= 40, 422, 'That\'s plenty of widgets.');

        $placed = $user->dashboardWidgets()->create([
            'widget' => $definition->key(),
            'size' => $definition->defaultSize(),
            'position' => (int) $user->dashboardWidgets()->max('position') + 1,
            'settings' => null,
        ]);

        return response()->json($this->present($placed, $user), 201);
    }

    public function update(Request $request, DashboardWidget $widget): JsonResponse
    {
        $user = $request->user();
        abort_unless($widget->user_id === $user->id, 404);
        $data = $request->validate([
            'size' => ['sometimes', Rule::in(array_keys(DashboardWidget::SIZES))],
            'settings' => ['sometimes', 'array'],
        ]);

        if (isset($data['size'])) {
            $widget->size = $data['size'];
        }
        if (isset($data['settings'])) {
            $widget->settings = $widget->definition()->validate($user, $data['settings']);
        }
        $widget->save();

        return response()->json($this->present($widget, $user));
    }

    public function destroy(Request $request, DashboardWidget $widget): JsonResponse
    {
        abort_unless($widget->user_id === $request->user()->id, 404);
        $widget->delete();

        return response()->json(['deleted' => true]);
    }

    /** New order: widget ids first to last. */
    public function reorder(Request $request): JsonResponse
    {
        $ids = $request->validate(['order' => ['required', 'array'], 'order.*' => ['integer']])['order'];
        $mine = $request->user()->dashboardWidgets()->pluck('id')->all();
        foreach (array_values(array_intersect($ids, $mine)) as $i => $id) {
            DashboardWidget::whereKey($id)->update(['position' => $i]);
        }

        return response()->json(['saved' => true]);
    }

    public function reset(Request $request)
    {
        WidgetRegistry::copyDefaultTo($request->user());

        return redirect()->route('dashboard')->with('status', 'Your home page is back to the standard layout.');
    }

    public function saveAsDefault(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        WidgetRegistry::saveAsDefault($request->user());

        return redirect()->route('dashboard')->with('status', 'Saved your layout as the standard home page. New members start with it, and anyone can return to it with "Reset".');
    }

    private function present(DashboardWidget $placed, $user): array
    {
        $definition = $placed->definition();
        $settings = $definition->settings($user);

        return [
            'id' => $placed->id,
            'widget' => $placed->widget,
            'name' => $definition->name(),
            'size' => $placed->size,
            'grid' => $placed->gridClass(),
            'html' => $this->renderSafely($placed, $user),
            'fields' => $settings,
            'values' => $placed->options(),
        ];
    }

    /** A broken widget shouldn't take the whole home page down. */
    private function renderSafely(DashboardWidget $placed, $user): string
    {
        try {
            return $placed->definition()->render($placed, $user);
        } catch (\Throwable $e) {
            report($e);

            return view('widgets._error', ['placed' => $placed])->render();
        }
    }
}
