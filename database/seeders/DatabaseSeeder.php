<?php

namespace Database\Seeders;

use App\Enums\FieldStage;
use App\Enums\FieldType;
use App\Enums\OfficeType;
use App\Enums\ServiceGroup;
use App\Models\Designation;
use App\Models\FormTemplate;
use App\Models\GradeBand;
use App\Models\Office;
use App\Services\FormDefinition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Starting masters: grading scale, one office, common designations and a standard APAR form.
 * Everything here can be changed later from the Admin / Super Admin screens.
 * Safe to run more than once (existing records are left as they are).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            if (GradeBand::count() === 0) {
                foreach ([['Outstanding', 9], ['Very Good', 8], ['Good', 6], ['Average', 4], ['Below Average', 0]] as [$label, $min]) {
                    GradeBand::create(['label' => $label, 'min_score' => $min]);
                }
            }

            Office::firstOrCreate(['name' => 'ICCR Headquarters, New Delhi'], ['type' => OfficeType::Headquarters, 'city' => 'New Delhi', 'country' => 'India', 'is_active' => true]);

            $form = FormTemplate::where('name', 'Standard APAR form')->first();
            if (! $form) {
                $form = FormTemplate::create(['name' => 'Standard APAR form', 'description' => 'Default self-appraisal and grading. Edit as required.', 'is_active' => true]);
                $definition = [
                    'fields' => [
                        ['field_key' => 'duties_heading', 'stage' => FieldStage::Employee->value, 'type' => FieldType::Heading->value, 'label' => 'Duties and achievements', 'help_text' => null, 'is_required' => false, 'options' => null, 'min_value' => null, 'max_value' => null, 'sort_order' => 1],
                        ['field_key' => 'duties', 'stage' => FieldStage::Employee->value, 'type' => FieldType::Textarea->value, 'label' => 'Brief description of duties', 'help_text' => 'In about 100 words.', 'is_required' => true, 'options' => null, 'min_value' => 20, 'max_value' => 1500, 'sort_order' => 2],
                        ['field_key' => 'targets', 'stage' => FieldStage::Employee->value, 'type' => FieldType::Textarea->value, 'label' => 'Annual work plan / targets set', 'help_text' => null, 'is_required' => true, 'options' => null, 'min_value' => 20, 'max_value' => 3000, 'sort_order' => 3],
                        ['field_key' => 'achievements', 'stage' => FieldStage::Employee->value, 'type' => FieldType::Textarea->value, 'label' => 'Achievements against targets', 'help_text' => null, 'is_required' => true, 'options' => null, 'min_value' => 20, 'max_value' => 3000, 'sort_order' => 4],
                        ['field_key' => 'shortfalls', 'stage' => FieldStage::Employee->value, 'type' => FieldType::Textarea->value, 'label' => 'Shortfalls and constraints, if any', 'help_text' => null, 'is_required' => false, 'options' => null, 'min_value' => null, 'max_value' => 2000, 'sort_order' => 5],
                        ['field_key' => 'training', 'stage' => FieldStage::Employee->value, 'type' => FieldType::Text->value, 'label' => 'Trainings attended during the year', 'help_text' => null, 'is_required' => false, 'options' => null, 'min_value' => null, 'max_value' => 255, 'sort_order' => 6],
                        ['field_key' => 'property_return', 'stage' => FieldStage::Employee->value, 'type' => FieldType::YesNo->value, 'label' => 'Annual immovable property return filed on time?', 'help_text' => null, 'is_required' => true, 'options' => null, 'min_value' => null, 'max_value' => null, 'sort_order' => 7],
                        ['field_key' => 'ro_targets_agreed', 'stage' => FieldStage::Reporting->value, 'type' => FieldType::YesNo->value, 'label' => 'Do you agree with the achievements stated by the employee?', 'help_text' => null, 'is_required' => true, 'options' => null, 'min_value' => null, 'max_value' => null, 'sort_order' => 8],
                    ],
                    'grading' => FormDefinition::toBuilder(null)['grading'],
                ];
                foreach ($definition['grading'] as $i => &$s) {
                    $s['sort_order'] = $i + 1;
                    $s['parameters'] = array_map(fn ($p, $j) => ['name' => $p['name'], 'sort_order' => $j + 1], $s['parameters'], array_keys($s['parameters']));
                }
                unset($s);
                foreach ($definition['fields'] as $f) {
                    $form->fields()->create($f);
                }
                foreach ($definition['grading'] as $s) {
                    $section = $form->gradingSections()->create(['name' => $s['name'], 'weight' => $s['weight'], 'sort_order' => $s['sort_order']]);
                    foreach ($s['parameters'] as $p) {
                        $section->parameters()->create($p);
                    }
                }
            }

            // Posts as listed in the ICCR Recruitment Rules (Group A, B, C), plus Director General and
            // locally engaged Mission staff. Level = seniority (higher = more senior), based on pay level.
            // Super Admin can add, rename or deactivate designations at any time.
            foreach ([
                ['Director General', ServiceGroup::A, 95],
                ['Deputy Director General', ServiceGroup::A, 90],
                ['Director', ServiceGroup::A, 80],
                ['Senior Programme Director', ServiceGroup::A, 75],
                ['Programme Director', ServiceGroup::A, 70],
                ['Programme Director (F&A)', ServiceGroup::A, 70],
                ['Programme Officer', ServiceGroup::A, 60],
                ['Programme Officer (A/Cs)', ServiceGroup::A, 60],
                ['Assistant Programme Officer', ServiceGroup::B, 50],
                ['Senior Hindi Translator', ServiceGroup::B, 50],
                ['Assistant', ServiceGroup::B, 45],
                ['Senior Stenographer', ServiceGroup::B, 45],
                ['Junior Hindi Translator', ServiceGroup::B, 45],
                ['Upper Division Clerk', ServiceGroup::C, 30],
                ['Junior Stenographer', ServiceGroup::C, 30],
                ['Refrigeration/Air Condition Mechanic', ServiceGroup::C, 30],
                ['Electrician/Projectionist', ServiceGroup::C, 30],
                ['Lower Division Clerk', ServiceGroup::C, 20],
                ['Staff Car Driver', ServiceGroup::C, 20],
                ['Dispatch Rider', ServiceGroup::C, 20],
                ['Multi Tasking Staff', ServiceGroup::C, 10],
                ['Locally Engaged Staff (Mission)', ServiceGroup::Local, 15],
            ] as [$name, $group, $level]) {
                Designation::firstOrCreate(['name' => $name], ['service_group' => $group, 'level' => $level, 'form_template_id' => $form->id, 'is_active' => true]);
            }
        });
    }
}
