<?php

namespace App\Support;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class SettingField
{
    /**
     * @param array<string, string> $options
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly mixed $value,
        public readonly string $mode,
        public readonly array $options,
        public readonly ?string $description,
        public readonly mixed $updatedAt
    ) {}

    /**
     * @param iterable<array-key, array<string, mixed>|object> $settings
     * @return list<self>
     */
    public static function collection(iterable $settings): array
    {
        $fields = [];

        foreach ($settings as $item) {
            if (\is_array($item) || \is_object($item)) {
                $fields[] = self::from($item);
            }
        }

        return $fields;
    }

    /**
     * @param array<string, mixed>|object $item
     */
    public static function from(array|object $item): self
    {
        $setting = $item instanceof Arrayable ? $item->toArray() : (array) $item;

        $key = (string) ($setting["key"] ?? "");
        $value = $setting["value"] ?? null;
        $options = self::options($setting["valid_entries"] ?? null);
        $multiple = (bool) ($setting["multiple"] ?? false);

        $mode = match (true) {
            self::isBooleanSet($options) => "toggle",
            $options !== [] && $multiple => "checkboxes",
            $options !== [] => $setting["allow_custom"] ?? false ? "combobox" : "select",
            \is_bool($value) => "toggle",
            default => "text"
        };

        if ($mode === "checkboxes" && is_string($value)) {
            $value = json_decode($value, true) ?? [];
        }

        return new self(
            key: $key,
            label: (string) ($setting["label"] ?? Str::headline($key)),
            value: $value,
            mode: $mode,
            options: $options,
            description: $setting["description"] ?? null,
            updatedAt: $setting["updated_at"] ?? null
        );
    }

    /** Validation rules built from the same data that draws the form. */
    /**
     * @param iterable<array-key, array<string, mixed>|object> $settings
     * @return array<string, array<int, mixed>>
     */
    public static function rules(iterable $settings, string $prefix = "settings"): array
    {
        $rules = [$prefix => ["required", "array"]];

        foreach (self::collection($settings) as $field) {
            $name = "{$prefix}.{$field->key}";
            $allowed = array_keys($field->options);

            $rules[$name] = match ($field->mode) {
                "toggle" => ["nullable", Rule::in([$field->toggleValue(true), $field->toggleValue(false)])],
                "checkboxes" => ["nullable", "array"],
                "select" => ["nullable", Rule::in($allowed)],
                default => ["nullable", "string", "max:65535"]
            };

            if ($field->mode === "checkboxes") {
                $rules["{$name}.*"] = [Rule::in($allowed)];
            }
        }

        return $rules;
    }

    public function toggleValue(bool $on): string
    {
        $wanted = $on ? "true" : "false";

        foreach (array_keys($this->options) as $option) {
            if (strtolower((string) $option) === $wanted) {
                return (string) $option;
            }
        }

        return $on ? "1" : "0";
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function optionItems(): array
    {
        return collect($this->options)
            ->map(fn($label, $value): array => ["value" => (string) $value, "label" => $label])
            ->values()
            ->all();
    }

    /** @return array<string, string> */
    private static function options(mixed $entries): array
    {
        if (\is_string($entries)) {
            $entries = json_decode($entries, true);
        }

        if (!\is_array($entries)) {
            return [];
        }

        $isList = array_is_list($entries);
        $options = [];

        foreach ($entries as $key => $label) {
            $label = is_bool($label) ? var_export($label, true) : (string) $label;
            $options[$isList ? $label : (string) $key] = $label;
        }

        return $options;
    }

    /** @param array<string, string> $options */
    private static function isBooleanSet(array $options): bool
    {
        $keys = array_map(fn($key) => strtolower((string) $key), array_keys($options));
        sort($keys);

        return $keys === ["false", "true"];
    }
}
