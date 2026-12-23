<?php

namespace Database\Factories;

use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicketAttachment>
 */
class SupportTicketAttachmentFactory extends Factory
{
    /**
     * Define the model's default state. The file itself is not created on
     * the disk; tests that download it must put it there.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_id' => SupportTicket::factory(),
            'message_id' => null,
            'disk' => 'local',
            'path' => 'support-attachments/'.fake()->uuid().'.png',
            'original_name' => 'screenshot.png',
            'mime' => 'image/png',
            'size' => 2048,
        ];
    }
}
