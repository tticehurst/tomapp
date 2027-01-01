<?php

namespace Tests\Feature;

use App\Support\SettingField;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SettingFieldTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function fieldModeProvider(): array
    {
        return [
            "text field" => [["key" => "description", "value" => "Example"], "text"],
            "boolean value" => [["key" => "enabled", "value" => true], "toggle"],
            "boolean choices" => [["key" => "enabled", "valid_entries" => ["true", "false"]], "toggle"],
            "select field" => [["key" => "theme", "valid_entries" => ["light", "dark"]], "select"],
            "combobox field" => [["key" => "group", "valid_entries" => ["admins"], "allow_custom" => true], "combobox"],
            "checkbox field" => [
                ["key" => "groups", "valid_entries" => ["admins", "users"], "multiple" => true],
                "checkboxes"
            ]
        ];
    }

    /**
     * @param array<string, mixed> $setting
     */
    #[DataProvider("fieldModeProvider")]
    public function test_from_selects_the_field_mode(array $setting, string $expectedMode): void
    {
        $this->assertSame($expectedMode, SettingField::from($setting)->mode);
    }

    public function test_from_uses_defaults_and_parses_options_and_checkbox_values(): void
    {
        $field = SettingField::from([
            "key" => "notice_level",
            "value" => '["warning"]',
            "valid_entries" => '{"warning":"Warnings","info":"Information"}',
            "multiple" => true,
            "updated_at" => "2027-01-01 12:00:00"
        ]);

        $this->assertSame("Notice Level", $field->label);
        $this->assertSame("checkboxes", $field->mode);
        $this->assertSame(["warning"], $field->value);
        $this->assertSame(["warning" => "Warnings", "info" => "Information"], $field->options);
        $this->assertSame("2027-01-01 12:00:00", $field->updatedAt);
        $this->assertNull($field->description);
        $this->assertSame(
            [["value" => "warning", "label" => "Warnings"], ["value" => "info", "label" => "Information"]],
            $field->optionItems()
        );
    }

    public function test_collection_maps_iterable_settings_to_fields(): void
    {
        $fields = SettingField::collection([
            ["key" => "first_setting", "value" => "one"],
            (object) ["key" => "second_setting", "value" => "two"]
        ]);

        $this->assertSame(
            ["First Setting", "Second Setting"],
            array_map(static fn(SettingField $field): string => $field->label, $fields)
        );
    }

    public function test_toggle_values_use_boolean_options_or_default_to_one_and_zero(): void
    {
        $fieldWithBooleanOptions = SettingField::from([
            "key" => "enabled",
            "valid_entries" => ["TRUE" => "On", "False" => "Off"]
        ]);
        $fieldWithoutOptions = SettingField::from(["key" => "enabled", "value" => true]);

        $this->assertSame("TRUE", $fieldWithBooleanOptions->toggleValue(true));
        $this->assertSame("False", $fieldWithBooleanOptions->toggleValue(false));
        $this->assertSame("1", $fieldWithoutOptions->toggleValue(true));
        $this->assertSame("0", $fieldWithoutOptions->toggleValue(false));
    }

    public function test_rules_accept_allowed_values_and_reject_invalid_select_and_checkbox_values(): void
    {
        $settings = [
            ["key" => "theme", "valid_entries" => ["light", "dark"]],
            ["key" => "enabled", "valid_entries" => ["true", "false"]],
            ["key" => "channels", "valid_entries" => ["email", "sms"], "multiple" => true],
            ["key" => "label", "value" => "Initial"]
        ];
        $rules = SettingField::rules($settings, "preferences");

        $valid = Validator::make(
            [
                "preferences" => [
                    "theme" => "dark",
                    "enabled" => "false",
                    "channels" => ["email"],
                    "label" => "Updated"
                ]
            ],
            $rules
        );
        $invalid = Validator::make(
            [
                "preferences" => [
                    "theme" => "sepia",
                    "enabled" => "maybe",
                    "channels" => ["fax"],
                    "label" => "Updated"
                ]
            ],
            $rules
        );

        $this->assertTrue($valid->passes());
        $this->assertFalse($invalid->passes());
        $this->assertArrayHasKey("preferences.theme", $invalid->errors()->toArray());
        $this->assertArrayHasKey("preferences.enabled", $invalid->errors()->toArray());
        $this->assertArrayHasKey("preferences.channels.0", $invalid->errors()->toArray());
    }
}
