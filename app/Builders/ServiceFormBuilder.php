<?php

namespace App\Builders;

use App\Models\Service;
use App\Models\ServiceForm;
use App\Models\ServiceFormField;
use App\Models\ServiceFormFieldOption;
use App\Models\ServiceFormSection;
use App\Models\Status;
use Illuminate\Support\Str;

class ServiceFormBuilder
{
    protected Service $service;

    protected ServiceForm $form;

    protected ServiceFormSection $currentSection;

    protected int $sectionOrder = 1;

    protected int $fieldOrder = 1;

    public static function service(Service $service): static
    {
        $builder = new static();

        $builder->service = $service;

        return $builder;
    }

    public function title(
        string $title,
        ?string $description = null,
        int $version = 1
    ): static {
        $statusId = Status::where('model', 'ServiceForm')->where('name', 'Active')->value('id');
        $this->form = ServiceForm::updateOrCreate(
            [
                'service_id' => $this->service->id,
                'version' => $version,
            ],
            [
                'name' => $title,
                'description' => $description,
                'status_id' => $statusId,
            ]
        );

        $this->clearForm();

        $this->sectionOrder = 1;
        $this->fieldOrder = 1;

        return $this;
    }

    private function clearForm(): void
    {
        $this->form->load('sections.fields.options');

        foreach ($this->form->sections as $section) {

            foreach ($section->fields as $field) {
                $field->options()->delete();
            }

            $section->fields()->delete();
        }

        $this->form->sections()->delete();
    }

    public function section(string $title, ?string $description = null): static
    {
        $this->currentSection = ServiceFormSection::create([
            'service_form_id' => $this->form->id,
            'title' => $title,
            'description' => $description,
            'sort_order' => $this->sectionOrder++,
        ]);

        $this->fieldOrder = 1;

        return $this;
    }

    private function addOptions(
        ServiceFormField $field,
        array $options
    ): void {

        foreach ($options as $index => $option) {

            if (is_array($option)) {

                ServiceFormFieldOption::create([
                    'service_form_field_id' => $field->id,
                    'label' => $option['label'],
                    'value' => $option['value'],
                    'sort_order' => $index + 1,
                    'is_default' => $option['is_default'] ?? false,
                ]);

            } else {

                ServiceFormFieldOption::create([
                    'service_form_field_id' => $field->id,
                    'label' => $option,
                    'value' => Str::snake($option),
                    'sort_order' => $index + 1,
                    'is_default' => false,
                ]);
            }
        }
    }

    private function addField(
        string $label,
        string $type,
        array $attributes = []
    ): ServiceFormField {

        return ServiceFormField::create([
            
            'service_form_section_id' => $this->currentSection->id,

            'label' => $label,

            'key' => $attributes['key'] ?? Str::snake($label),

            'type' => $type,

            'placeholder' => $attributes['placeholder'] ?? null,

            'help_text' => $attributes['help_text'] ?? null,

            'default_value' => $attributes['default_value'] ?? null,

            'validation' => $attributes['validation'] ?? null,

            'required' => $attributes['required'] ?? false,

            'width' => $attributes['width'] ?? 12,

            'sort_order' => $this->fieldOrder++,

            'is_active' => true,
        ]);
    }

    public function text(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'text', $attributes);

        return $this;
    }

    public function textarea(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'textarea', $attributes);

        return $this;
    }

    public function email(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'email', $attributes);

        return $this;
    }

    public function number(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'number', $attributes);

        return $this;
    }

    public function phone(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'phone', $attributes);

        return $this;
    }

    public function date(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'date', $attributes);

        return $this;
    }

    public function select(
        string $label,
        array $options,
        array $attributes = []
    ): static {

        $field = $this->addField($label, 'select', $attributes);

        $this->addOptions($field, $options);

        return $this;
    }

    public function radio(
        string $label,
        array $options,
        array $attributes = []
    ): static {

        $field = $this->addField($label, 'radio', $attributes);

        $this->addOptions($field, $options);

        return $this;
    }

    public function checkbox(
        string $label,
        array $options,
        array $attributes = []
    ): static {

        $field = $this->addField($label, 'checkbox', $attributes);

        $this->addOptions($field, $options);

        return $this;
    }

    public function boolean(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'boolean', $attributes);

        return $this;
    }

    public function file(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'file', $attributes);

        return $this;
    }

    public function image(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'image', $attributes);

        return $this;
    }

    public function url(
        string $label,
        array $attributes = []
    ): static {

        $this->addField($label, 'url', $attributes);

        return $this;
    }

    public function finish(): ServiceForm
    {
        return $this->form;
    }
}