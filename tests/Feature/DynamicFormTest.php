<?php

namespace Tests\Feature;

use App\Services\DynamicForm;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DynamicFormTest extends TestCase
{
    private function f(string $type, array $extra = []): array
    {
        return array_merge(['key' => 'q', 'stage' => 'employee', 'type' => $type, 'label' => 'Q', 'help_text' => null,
            'required' => false, 'options' => [], 'min' => null, 'max' => null], $extra);
    }

    private function fails(array $fields, array $input, bool $final = true): void
    {
        try {
            DynamicForm::validate($fields, $input, $final);
            $this->fail('Expected validation to fail for '.json_encode($input));
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }

    public function test_required_only_enforced_on_submit(): void
    {
        $fields = [$this->f('text', ['required' => true])];
        $this->fails($fields, []);
        $this->assertSame(['q' => null], DynamicForm::validate($fields, [], false));
    }

    public function test_unknown_keys_are_dropped(): void
    {
        $out = DynamicForm::validate([$this->f('text')], ['q' => 'ok', 'evil' => 'x', 'role' => 'super_admin'], true);
        $this->assertSame(['q' => 'ok'], $out);
    }

    public function test_text_lengths_and_control_characters(): void
    {
        $fields = [$this->f('text', ['min' => 5, 'max' => 10])];
        $this->fails($fields, ['q' => 'abc']);
        $this->fails($fields, ['q' => str_repeat('a', 11)]);
        $this->fails($fields, ['q' => "abc\x00defg"]);
        $this->fails([$this->f('text')], ['q' => str_repeat('a', 256)]);
        $this->fails([$this->f('text')], ['q' => ['array']]);
        $this->assertSame(['q' => 'abcdef'], DynamicForm::validate($fields, ['q' => 'abcdef'], true));
    }

    public function test_number_range_and_type(): void
    {
        $fields = [$this->f('number', ['min' => 1, 'max' => 100])];
        $this->fails($fields, ['q' => '0']);
        $this->fails($fields, ['q' => '101']);
        $this->fails($fields, ['q' => '12abc']);
        $this->fails($fields, ['q' => '1.234']);
        $this->assertSame(['q' => '42.5'], DynamicForm::validate($fields, ['q' => '42.5'], true));
    }

    public function test_select_radio_yes_no_only_accept_listed_values(): void
    {
        foreach (['select', 'radio'] as $t) {
            $fields = [$this->f($t, ['options' => ['Red', 'Blue']])];
            $this->fails($fields, ['q' => 'Green']);
            $this->fails($fields, ['q' => ['Red']]);
            $this->assertSame(['q' => 'Red'], DynamicForm::validate($fields, ['q' => 'Red'], true));
        }
        $this->fails([$this->f('yes_no')], ['q' => 'Maybe']);
        $this->assertSame(['q' => 'No'], DynamicForm::validate([$this->f('yes_no')], ['q' => 'No'], true));
    }

    public function test_checkboxes(): void
    {
        $fields = [$this->f('checkboxes', ['options' => ['A', 'B', 'C'], 'required' => true, 'min' => 2, 'max' => 2])];
        $this->fails($fields, ['q' => ['A']]);
        $this->fails($fields, ['q' => ['A', 'B', 'C']]);
        $this->fails($fields, ['q' => ['A', 'Z']]);
        $this->fails($fields, ['q' => ['A', 'A']]);
        $this->fails($fields, ['q' => 'A']);
        $this->assertSame(['q' => ['A', 'C']], DynamicForm::validate($fields, ['q' => ['C', 'A']], true));
    }

    public function test_date_and_email(): void
    {
        $this->fails([$this->f('date')], ['q' => '31-12-2025']);
        $this->fails([$this->f('date')], ['q' => '2025-02-30']);
        $this->assertSame(['q' => '2025-12-31'], DynamicForm::validate([$this->f('date')], ['q' => '2025-12-31'], true));
        $this->fails([$this->f('email')], ['q' => 'not-an-email']);
    }

    public function test_heading_takes_no_input(): void
    {
        $this->assertSame([], DynamicForm::validate([$this->f('heading')], ['q' => 'x'], true));
    }
}
