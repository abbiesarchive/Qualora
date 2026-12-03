@props([
    'prefix' => '',          // '' for the admin form, 'items[3]' for an import row
    'tests' => [],           // list of ['test' => ..., 'min_score' => ...]
    'inputClass' => 'w-full rounded-xl border-cream-dark focus:border-brand-500 focus:ring-brand-500',
    'labelClass' => 'mb-1 block text-sm font-medium',
])

@php
    $name = fn (int $k, string $field) => ($prefix === '' ? 'language_tests' : "{$prefix}[language_tests]")."[{$k}][{$field}]";
    $errorKey = fn (int $k, string $field) => trim(str_replace(['[', ']'], ['.', ''], $prefix).".language_tests.{$k}.{$field}", '.');
    $tests = array_values((array) $tests);
    $rows = min(\App\Support\ScholarshipRules::MAX_LANGUAGE_TESTS, max(3, count($tests) + 1));
@endphp

<fieldset {{ $attributes->merge(['class' => 'sm:col-span-2']) }}>
    <legend class="{{ $labelClass }}">Language tests accepted (any one is enough; leave empty if none is required)</legend>
    <p class="text-xs text-ink-soft">For JLPT, enter the level number: N2 = 2 (N1 is the highest).</p>
    <div class="mt-2 grid gap-2">
        @for ($k = 0; $k < $rows; $k++)
            @php($row = $tests[$k] ?? [])
            <div class="grid grid-cols-[minmax(0,1fr)_8rem] gap-2">
                <select name="{{ $name($k, 'test') }}" class="{{ $inputClass }}" aria-label="Test {{ $k + 1 }}">
                    <option value="">No test</option>
                    @foreach (\App\Support\LanguageTests::names() as $option)
                        <option value="{{ $option }}" @selected(($row['test'] ?? null) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <input type="number" name="{{ $name($k, 'min_score') }}" value="{{ $row['min_score'] ?? '' }}" min="0" max="9999" step="0.5" placeholder="Minimum" class="{{ $inputClass }}" aria-label="Minimum score {{ $k + 1 }}">
            </div>
            @error($errorKey($k, 'test'))<p class="text-xs text-clay-700">{{ $message }}</p>@enderror
            @error($errorKey($k, 'min_score'))<p class="text-xs text-clay-700">{{ $message }}</p>@enderror
        @endfor
    </div>
</fieldset>
