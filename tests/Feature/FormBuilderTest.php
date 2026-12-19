<?php

namespace Tests\Feature;

use App\Models\FormTemplate;
use Tests\TestCase;

class FormBuilderTest extends TestCase
{
    private function definition(array $override = []): array
    {
        return array_merge([
            'fields' => [
                ['key' => 'h1', 'stage' => 'employee', 'type' => 'heading', 'label' => 'Part A', 'help_text' => null, 'required' => false, 'options' => [], 'min' => null, 'max' => null],
                ['key' => 'mission_work', 'stage' => 'employee', 'type' => 'textarea', 'label' => 'Work done at the Mission', 'help_text' => null, 'required' => true, 'options' => [], 'min' => 10, 'max' => 2000],
                ['key' => 'language', 'stage' => 'employee', 'type' => 'select', 'label' => 'Foreign language known', 'help_text' => null, 'required' => true, 'options' => ['French', 'Spanish', 'None'], 'min' => null, 'max' => null],
            ],
            'grading' => [
                ['name' => 'Work output', 'weight' => 60, 'parameters' => [['name' => 'Quality'], ['name' => 'Timeliness']]],
                ['name' => 'Attributes', 'weight' => 40, 'parameters' => [['name' => 'Attitude']]],
            ],
        ], $override);
    }

    private function save(array $def, ?FormTemplate $form = null)
    {
        $payload = ['name' => 'Mission staff form', 'description' => 'For locally engaged staff', 'is_active' => '1', 'definition' => json_encode($def)];

        return $form
            ? $this->actingAs($this->admin)->put(route('admin.forms.update', $form), $payload)
            : $this->actingAs($this->admin)->post(route('admin.forms.store'), $payload);
    }

    public function test_admin_can_create_form_in_given_order(): void
    {
        $this->save($this->definition())->assertSessionHasNoErrors();
        $form = FormTemplate::where('name', 'Mission staff form')->firstOrFail();
        $this->assertSame(['h1', 'mission_work', 'language'], $form->fields->pluck('field_key')->all());
        $this->assertSame([60, 40], $form->gradingSections->pluck('weight')->all());
        $this->assertNull($form->fields[0]->options);          // heading: options dropped
        $this->assertFalse($form->fields[0]->is_required);
    }

    public function test_invalid_definitions_are_rejected(): void
    {
        $cases = [
            'weights not 100' => $this->definition(['grading' => [['name' => 'A', 'weight' => 50, 'parameters' => [['name' => 'x1']]]]]),
            'one option' => $this->definition(['fields' => [['key' => 'a', 'stage' => 'employee', 'type' => 'select', 'label' => 'Pick', 'help_text' => null, 'required' => true, 'options' => ['Only'], 'min' => null, 'max' => null]]]),
            'duplicate keys' => $this->definition(['fields' => [
                ['key' => 'a', 'stage' => 'employee', 'type' => 'text', 'label' => 'One', 'help_text' => null, 'required' => true, 'options' => [], 'min' => null, 'max' => null],
                ['key' => 'a', 'stage' => 'employee', 'type' => 'text', 'label' => 'Two', 'help_text' => null, 'required' => true, 'options' => [], 'min' => null, 'max' => null]]]),
            'bad type' => $this->definition(['fields' => [['key' => 'a', 'stage' => 'employee', 'type' => 'script', 'label' => 'X', 'help_text' => null, 'required' => true, 'options' => [], 'min' => null, 'max' => null]]]),
            'extra key' => $this->definition(['fields' => [['key' => 'a', 'stage' => 'employee', 'type' => 'text', 'label' => 'X1', 'help_text' => null, 'required' => true, 'options' => [], 'min' => null, 'max' => null, 'html' => '<b>']]]),
            'bad key' => $this->definition(['fields' => [['key' => 'A b', 'stage' => 'employee', 'type' => 'text', 'label' => 'X1', 'help_text' => null, 'required' => true, 'options' => [], 'min' => null, 'max' => null]]]),
            'min > max' => $this->definition(['fields' => [['key' => 'a', 'stage' => 'employee', 'type' => 'number', 'label' => 'N1', 'help_text' => null, 'required' => true, 'options' => [], 'min' => 10, 'max' => 1]]]),
            'no employee field' => $this->definition(['fields' => [['key' => 'a', 'stage' => 'reporting', 'type' => 'text', 'label' => 'RO only', 'help_text' => null, 'required' => true, 'options' => [], 'min' => null, 'max' => null]]]),
            'too long text max' => $this->definition(['fields' => [['key' => 'a', 'stage' => 'employee', 'type' => 'text', 'label' => 'T1', 'help_text' => null, 'required' => true, 'options' => [], 'min' => null, 'max' => 9999]]]),
            'duplicate options' => $this->definition(['fields' => [['key' => 'a', 'stage' => 'employee', 'type' => 'radio', 'label' => 'R1', 'help_text' => null, 'required' => true, 'options' => ['Yes', 'yes'], 'min' => null, 'max' => null]]]),
        ];
        foreach ($cases as $name => $def) {
            $this->save($def)->assertSessionHasErrors();
            $this->assertFalse(FormTemplate::where('name', 'Mission staff form')->exists(), "Case '$name' should have been rejected");
        }
        $this->actingAs($this->admin)->post(route('admin.forms.store'), ['name' => 'Mission staff form', 'is_active' => '1', 'definition' => '{not json'])
            ->assertSessionHasErrors('definition');
    }

    public function test_editing_a_form_does_not_change_started_apars(): void
    {
        $apar = $this->initiateFor($this->emp);
        $before = $apar->form_snapshot;
        $form = FormTemplate::findOrFail($apar->form_template_id);
        $this->actingAs($this->admin)->put(route('admin.forms.update', $form), [
            'name' => $form->name, 'is_active' => '1', 'definition' => json_encode($this->definition()),
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $form->fresh()->version);
        $this->assertSame($before, $apar->fresh()->form_snapshot);
    }

    public function test_employee_answers_follow_the_custom_form(): void
    {
        $this->save($this->definition())->assertSessionHasNoErrors();
        $form = FormTemplate::where('name', 'Mission staff form')->firstOrFail();
        $this->asst->designation->update(['form_template_id' => $form->id]);
        $apar = $this->initiateFor($this->asst);

        $post = fn ($answers) => $this->actingAs($this->asst)->post(route('apars.self', $apar), [
            'action' => 'submit', 'answers' => $answers, 'reporting_officer_id' => $this->dir->id, 'reviewing_officer_id' => $this->ddg->id,
        ]);
        $post(['mission_work' => 'Organised the festival', 'language' => 'German'])->assertSessionHasErrors('answers.language');
        $post(['mission_work' => 'short', 'language' => 'French'])->assertSessionHasErrors('answers.mission_work');
        $post(['mission_work' => 'Organised the India festival in Paris.', 'language' => 'French', 'injected' => 'x'])->assertSessionHasNoErrors();
        $this->assertSame(['mission_work' => 'Organised the India festival in Paris.', 'language' => 'French'], $apar->fresh()->employee_data);
    }

    public function test_only_admins_reach_the_builder(): void
    {
        $this->actingAs($this->emp)->get(route('admin.forms.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.forms.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('super.users.index'))->assertForbidden();
        $this->actingAs($this->super)->get(route('super.users.index'))->assertOk();
        $this->actingAs($this->super)->get(route('admin.monitor'))->assertOk();
    }
}
