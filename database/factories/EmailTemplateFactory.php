<?php

namespace Database\Factories;

use App\Models\EmailTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailTemplate>
 */
class EmailTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'property.approved',
            'subject_bn' => null,
            'subject_en' => 'Custom subject',
            'body_bn' => null,
            'body_en' => 'Custom body for {title}.',
            'updated_by' => null,
        ];
    }
}
