module.exports = {
    plugins: ["prettier-plugin-blade", "@prettier/plugin-php", "prettier-plugin-tailwindcss"],
    overrides: [
        {
            files: "**/*.blade.php",
            options: {
                parser: "blade",
                printWidth: 180
            }
        }
    ],
    printWidth: 120,
    tabWidth: 4,
    singleQuote: false,
    trailingComma: "none",
    bracketSameLine: true,
    bracketSpacing: true,
    bladePhpFormatting: "safe",
    bladePhpFormattingTargets: ["directiveArgs", "echo", "phpBlock", "phpTag"],
    bladeSyntaxPlugins: ["statamic"],
    bladeDirectiveCase: "preserve",
    bladeDirectiveCaseMap: "",
    bladeDirectiveArgSpacing: "space",
    bladeDirectiveArgSpacingOverrides: [
        "if",
        "elseif",
        "unless",
        "while",
        "for",
        "foreach",
        "forelse",
        "switch",
        "case"
    ],
    bladeDirectiveBlockStyle: "preserve",
    bladeBlankLinesAroundDirectives: "preserve",
    bladeEchoSpacing: "space",
    bladeSlotClosingTag: "canonical",
    bladeVoidElementSlash: "always",
    bladeInlineIntentElements: ["p", "svg", "svg:*"],
    bladeComponentPrefixes: ["x", "s", "statamic", "flux", "livewire", "native"],
    bladeInsertOptionalClosingTags: false,
    bladeKeepHeadAndBodyAtRoot: true,
    phpVersion: "auto",
    trailingCommaPHP: false,
    braceStyle: "per-cs"
};
