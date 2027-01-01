<?php

namespace App\Filament\Resources\FormResource\Schemas;

use App\Filament\Resources\FormResource\Schemas\Helper\FieldPickers;
use App\Filament\Resources\FormResource\Schemas\Helper\FormPacker;
use App\Models\Department;
use App\Models\Form;
use App\Models\User;
use App\Services\Form\FieldCatalog;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

class FormFormPresenter
{
    private const PAIRED_OPS = ['subtract', 'divide', 'duration', 'row_sum'];

    private const SINGLE_OPS = ['option_number', 'running_total'];

    public static function title(): TextInput
    {
        return TextInput::make('title')
            ->label(__('resources/form/strings.fields.title'))
            ->required()
            ->maxLength(200)
            ->columnSpanFull();
    }

    public static function opensAt(): DateTimePicker
    {
        return self::dateTime('opens_at');
    }

    public static function closesAt(): DateTimePicker
    {
        return self::dateTime('closes_at')
            ->after(fn(Get $get) => $get('opens_at') ? 'opens_at' : null);
    }

    public static function fields(): Repeater
    {
        return self::fieldRepeater('definition.fields', false)
            ->label(__('resources/form/strings.fields.definition'))
            ->addActionLabel(__('resources/form/strings.actions.add_field'));
    }

    public static function uniqueBy(): Select
    {
        return Select::make('settings.unique_by')
            ->label(__('resources/form/strings.fields.unique_by'))
            ->multiple()
            ->options(fn(Get $get) => FieldPickers::identifying($get))
            ->helperText(__('resources/form/strings.hints.unique_by'));
    }

    public static function seriesBy(): Select
    {
        return Select::make('settings.series_by')
            ->label(__('resources/form/strings.fields.series_by'))
            ->multiple()
            ->options(fn(Get $get) => FieldPickers::identifying($get));
    }

    public static function dateField(): Select
    {
        return Select::make('settings.date_field')
            ->label(__('resources/form/strings.fields.date_field'))
            ->options(fn(Get $get) => FieldPickers::options(FieldPickers::unconditional($get)->where('type', 'date')));
    }

    public static function lateDays(): TextInput
    {
        return TextInput::make('settings.late_days')
            ->label(__('resources/form/strings.fields.late_days'))
            ->integer()
            ->minValue(0)
            ->helperText(__('resources/form/strings.hints.late_days'));
    }

    public static function perPage(): Slider
    {
        return Slider::make('settings.per_page')
            ->label(__('resources/form/strings.fields.per_page'))
            ->range(minValue: FieldCatalog::PER_PAGE_LIMITS[0], maxValue: FieldCatalog::PER_PAGE_LIMITS[1])
            ->step(5)
            ->default(FieldCatalog::PER_PAGE)
            ->rtl()
            ->pips()
            ->live()
            ->helperText(function (Get $get): string {
                $fields = array_values($get('definition.fields') ?? []);
                $total = count(FieldCatalog::questions($fields));
                $each = (int) ($get('settings.per_page') ?: FieldCatalog::PER_PAGE);
                $pages = FieldCatalog::pages($fields, $each);

                return __('resources/form/strings.hints.per_page', [
                    'total' => convertToPersian($total),
                    'each' => convertToPersian($each),
                    'pages' => convertToPersian($pages ? max($pages) + 1 : 1),
                ]);
            });
    }

    public static function audienceAll(): Toggle
    {
        return Toggle::make('audience.all')
            ->label(__('resources/form/strings.fields.audience_all'))
            ->helperText(__('resources/form/strings.hints.audience'))
            ->columnSpanFull();
    }

    public static function audienceUsers(): Select
    {
        return self::userSelect('audience.users')
            ->label(__('resources/form/strings.fields.audience_users'));
    }

    public static function audienceDepartments(): Select
    {
        return Select::make('audience.departments')
            ->label(__('resources/form/strings.fields.audience_departments'))
            ->multiple()
            ->searchable()
            ->options(fn() => Department::getCachedOptions()->toArray());
    }

    public static function approvers(): Select
    {
        return self::userSelect('settings.approver_ids')
            ->label(__('resources/form/strings.fields.approvers'));
    }

    public static function publishApprovers(): Select
    {
        return self::userSelect('settings.publish_approver_ids')
            ->label(__('resources/form/strings.fields.publish_approvers'))
            ->helperText(__('resources/form/strings.hints.publish_approvers'));
    }

    public static function completionText(): Textarea
    {
        return Textarea::make('settings.completion_text')
            ->label(__('resources/form/strings.fields.completion_text'))
            ->maxLength(500)
            ->columnSpanFull();
    }

    private static function fieldRepeater(string $name, bool $nested): Repeater
    {
        return Repeater::make($name)
            ->schema([
                self::label(),
                self::help(),
                self::key(),
                self::type($nested),
                self::width(),
                self::required(),
                ...($nested ? [] : [self::newPage()]),
                self::bound('min'),
                self::bound('max'),
                self::choiceOptions(),
                ...($nested ? [] : [self::childFields()]),
                self::calcOp($nested),
                self::calcArgs(),
                self::calcFirst(),
                self::calcSecond(),
                self::showIfField(),
                self::showIfOp(),
                self::showIfValue(),
                self::showIfValues(),
                self::showIfNumber(),
                ...($nested ? [] : [self::carryFrom()]),
            ])
            ->columns(2)
            ->defaultItems(0)
            ->collapsible()
            ->collapsed(fn(string $operation) => $operation === 'edit')
            ->reorderable()
            ->reorderableWithButtons()
            ->cloneable()
            ->cloneAction(fn(Action $action) => $action->action(fn(array $arguments, Repeater $component) => FormPacker::cloneItem($component, $arguments['item'])))
            ->itemLabel(fn(array $state): ?string => $state['label'] ?? null)
            ->columnSpanFull();
    }

    private static function label(): TextInput
    {
        return TextInput::make('label')
            ->label(__('resources/form/strings.fields.label'))
            ->required()
            ->maxLength(200)
            ->live(onBlur: true);
    }

    private static function help(): TextInput
    {
        return TextInput::make('help')
            ->label(__('resources/form/strings.fields.help'))
            ->maxLength(500)
            ->columnSpanFull();
    }

    private static function key(): TextInput
    {
        return TextInput::make('key')
            ->label(__('resources/form/strings.fields.key'))
            ->default(FormPacker::newKey(...))
            ->required()
            ->rules(['regex:/^[a-z][a-z0-9_]{0,39}$/'])
            ->rule(fn(object $livewire) => function (string $attribute, mixed $value, Closure $fail) use ($livewire): void {
                if (FieldPickers::uses($livewire, (string) $value) > 1) {
                    $fail(__('resources/form/strings.errors.duplicate_key', ['field' => $value]));
                }
            })
            ->extraInputAttributes(['dir' => 'ltr'])
            ->disabled(fn(Get $get, $livewire, ?Form $record) => FieldPickers::published($get, $livewire, $record))
            ->dehydrated()
            ->helperText(__('resources/form/strings.hints.key'));
    }

    private static function type(bool $nested): Select
    {
        return Select::make('type')
            ->label(__('resources/form/strings.fields.type'))
            ->options(collect(FieldCatalog::TYPES)
                ->diff(['prefilled', ...($nested ? ['rows'] : [])])
                ->mapWithKeys(fn(string $type) => [$type => __("resources/form/strings.types.{$type}")])
                ->all())
            ->default('short_text')
            ->required()
            ->selectablePlaceholder(false)
            ->live()
            ->afterStateUpdated(fn(Set $set) => $set('carry_from', null))
            ->disabled(fn(Get $get, $livewire, ?Form $record) => FieldPickers::published($get, $livewire, $record))
            ->dehydrated();
    }

    private static function width(): Select
    {
        return Select::make('width')
            ->label(__('resources/form/strings.fields.width'))
            ->options([
                'full' => __('resources/form/strings.widths.full'),
                'half' => __('resources/form/strings.widths.half'),
            ])
            ->default('full')
            ->selectablePlaceholder(false);
    }

    private static function required(): Toggle
    {
        return Toggle::make('required')
            ->label(__('resources/form/strings.fields.required'))
            ->inline(false)
            ->live()
            ->visible(fn(Get $get) => !in_array($get('type'), FormPacker::UNANSWERED, true));
    }

    private static function newPage(): Toggle
    {
        return Toggle::make('new_page')
            ->label(__('resources/form/strings.fields.new_page'))
            ->inline(false)
            ->live()
            ->visible(fn(Get $get) => $get('type') === 'heading');
    }

    private static function bound(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__("resources/form/strings.fields.{$name}"))
            ->integer()
            ->required(fn(Get $get) => $get('type') === 'slider')
            ->visible(fn(Get $get) => in_array($get('type'), FormPacker::BOUNDED, true));
    }

    private static function choiceOptions(): Repeater
    {
        return Repeater::make('options')
            ->label(__('resources/form/strings.fields.options'))
            ->schema([
                Hidden::make('key')->default(fn() => 'o_' . Str::lower(Str::random(6))),
                TextInput::make('label')
                    ->label(__('resources/form/strings.fields.option_label'))
                    ->required()
                    ->maxLength(200),
                TextInput::make('number')
                    ->label(__('resources/form/strings.fields.option_number'))
                    ->numeric(),
            ])
            ->columns(2)
            ->defaultItems(0)
            ->reorderable()
            ->cloneable(false)
            ->addActionLabel(__('resources/form/strings.actions.add_option'))
            ->visible(fn(Get $get) => in_array($get('type'), FormPacker::CHOICES, true))
            ->columnSpanFull();
    }

    private static function childFields(): Repeater
    {
        return self::fieldRepeater('fields', true)
            ->label(__('resources/form/strings.fields.columns'))
            ->addActionLabel(__('resources/form/strings.actions.add_column'))
            ->visible(fn(Get $get) => $get('type') === 'rows');
    }

    private static function calcOp(bool $nested): Select
    {
        return Select::make('calc.op')
            ->label(__('resources/form/strings.fields.calc_op'))
            ->options(collect([...FormPacker::LISTED_OPS, ...self::PAIRED_OPS, ...self::SINGLE_OPS])
                ->diff($nested ? ['row_sum', 'running_total'] : [])
                ->mapWithKeys(fn(string $op) => [$op => __("resources/form/strings.calc.{$op}")])
                ->all())
            ->required()
            ->live()
            ->afterStateUpdated(function (Set $set): void {
                $set('calc.args', []);
                $set('calc.first', null);
                $set('calc.second', null);
            })
            ->visible(fn(Get $get) => $get('type') === 'calculated');
    }

    private static function calcArgs(): Select
    {
        return Select::make('calc.args')
            ->label(__('resources/form/strings.fields.calc_args'))
            ->multiple()
            ->options(fn(Select $component, $livewire) => FieldPickers::options(FieldPickers::earlier($component, $livewire)->whereIn('type', FieldCatalog::NUMERIC)))
            ->required()
            ->minItems(2)
            ->visible(fn(Get $get) => $get('type') === 'calculated' && in_array($get('calc.op'), FormPacker::LISTED_OPS, true));
    }

    private static function calcFirst(): Select
    {
        return Select::make('calc.first')
            ->label(__('resources/form/strings.fields.calc_first'))
            ->options(fn(Select $component, $livewire, Get $get) => FieldPickers::options(FieldPickers::earlier($component, $livewire)->whereIn('type', match ($get('calc.op')) {
                'duration' => ['time', 'date'],
                'row_sum' => ['rows'],
                'option_number' => ['choice'],
                default => FieldCatalog::NUMERIC,
            })))
            ->required()
            ->live()
            ->afterStateUpdated(fn(Set $set) => $set('calc.second', null))
            ->visible(fn(Get $get) => $get('type') === 'calculated' && in_array($get('calc.op'), [...self::PAIRED_OPS, ...self::SINGLE_OPS], true));
    }

    private static function calcSecond(): Select
    {
        return Select::make('calc.second')
            ->label(__('resources/form/strings.fields.calc_second'))
            ->options(fn(Select $component, $livewire, Get $get) => FieldPickers::secondOperands($component, $livewire, $get))
            ->required()
            ->visible(fn(Get $get) => $get('type') === 'calculated' && in_array($get('calc.op'), self::PAIRED_OPS, true));
    }

    private static function showIfField(): Select
    {
        return Select::make('show_if.field')
            ->label(__('resources/form/strings.fields.show_if_field'))
            ->options(fn(Select $component, $livewire) => FieldPickers::options(FieldPickers::earlier($component, $livewire)->whereNotIn('type', FormPacker::UNSOURCED)))
            ->live()
            ->afterStateUpdated(function (Set $set): void {
                $set('show_if.op', null);
                $set('show_if.value', null);
                $set('show_if.values', []);
                $set('show_if.number', null);
            })
            ->helperText(__('resources/form/strings.hints.show_if_field'));
    }

    private static function showIfOp(): Select
    {
        return Select::make('show_if.op')
            ->label(__('resources/form/strings.fields.show_if_op'))
            ->options(fn(Select $component, $livewire, Get $get) => FieldPickers::operators(FieldPickers::source($component, $livewire, $get)['type'] ?? null))
            ->required()
            ->live()
            ->visible(fn(Get $get) => filled($get('show_if.field')));
    }

    private static function showIfValue(): Select
    {
        return Select::make('show_if.value')
            ->label(__('resources/form/strings.fields.show_if_value'))
            ->options(function (Select $component, $livewire, Get $get): array {
                $source = FieldPickers::source($component, $livewire, $get);

                return ($source['type'] ?? null) === 'boolean'
                    ? ['1' => __('resources/form/strings.yes'), '0' => __('resources/form/strings.no')]
                    : FieldPickers::optionLabels($source);
            })
            ->required()
            ->visible(fn(Select $component, $livewire, Get $get) => filled($get('show_if.field'))
                && in_array($get('show_if.op'), ['equals', 'not_equals'], true)
                && in_array(FieldPickers::source($component, $livewire, $get)['type'] ?? null, ['choice', 'boolean'], true));
    }

    private static function showIfValues(): Select
    {
        return Select::make('show_if.values')
            ->label(__('resources/form/strings.fields.show_if_value'))
            ->multiple()
            ->options(fn(Select $component, $livewire, Get $get) => FieldPickers::optionLabels(FieldPickers::source($component, $livewire, $get)))
            ->required()
            ->visible(fn(Get $get) => filled($get('show_if.field')) && $get('show_if.op') === 'in');
    }

    private static function showIfNumber(): TextInput
    {
        return TextInput::make('show_if.number')
            ->label(__('resources/form/strings.fields.show_if_value'))
            ->numeric()
            ->required()
            ->visible(fn(TextInput $component, $livewire, Get $get) => filled($get('show_if.field'))
                && in_array($get('show_if.op'), ['equals', 'not_equals'], true)
                && in_array(FieldPickers::source($component, $livewire, $get)['type'] ?? null, FieldCatalog::NUMERIC, true));
    }

    private static function carryFrom(): Select
    {
        return Select::make('carry_from')
            ->label(__('resources/form/strings.fields.carry_from'))
            ->options(fn($livewire, Get $get) => FieldPickers::carrySources($livewire, $get('type')))
            ->helperText(__('resources/form/strings.hints.carry_from'))
            ->visible(fn(Get $get) => !in_array($get('type'), FormPacker::UNSOURCED, true));
    }

    private static function dateTime(string $name): DateTimePicker
    {
        return DateTimePicker::make($name)
            ->label(__("resources/form/strings.fields.{$name}"))
            ->when(auth()->user()?->getPreference('persian_dates', true) ?? true, fn(DateTimePicker $picker) => $picker->jalali(), fn(DateTimePicker $picker) => $picker->native(false))
            ->seconds(false)
            ->helperText(__("resources/form/strings.hints.{$name}"));
    }

    private static function userSelect(string $name): Select
    {
        return Select::make($name)
            ->multiple()
            ->searchable()
            ->options(function (Get $get) use ($name): array {
                $active = User::getCachedActiveOptions();
                $missing = array_diff((array) $get($name), $active->keys()->all());

                return ($missing ? $active->union(User::getCachedAllOptions()->only($missing)) : $active)->toArray();
            });
    }
}
