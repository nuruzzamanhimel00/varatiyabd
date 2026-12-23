<?php

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Support module test helpers.
 */
function supportMember(): User
{
    return User::factory()->approved()->buyer()->create();
}

function supportAdmin(): User
{
    return User::factory()->approved()->admin()->create();
}

/**
 * A real uploaded file (not Laravel's fake, which trusts the file name): its type
 * is whatever the bytes say, like a browser upload.
 */
function supportUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'sup');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

/**
 * A 1x1 PNG whose content (not its name) makes it a PNG.
 */
function supportPng(string $name = 'screenshot.png'): UploadedFile
{
    return supportUpload(
        $name,
        (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', true),
    );
}

function supportPdf(string $name = 'document.pdf', int $extraBytes = 0): UploadedFile
{
    return supportUpload(
        $name,
        "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n".str_repeat('a', $extraBytes),
    );
}

/**
 * A contact form token minted `$secondsAgo` seconds in the past.
 */
function contactToken(int $secondsAgo = 10): string
{
    return Crypt::encryptString(Str::random(24).'|'.(now()->getTimestamp() - $secondsAgo));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function contactPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Rahim Uddin',
        'email' => 'rahim@example.com',
        'phone' => '01712345678',
        'subject' => 'Question about my listing',
        'message' => 'Hello, I would like to know how long approval takes.',
        'website' => '',
        'form_token' => contactToken(),
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function ticketPayload(array $overrides = []): array
{
    return array_merge([
        'category' => 'login_issue',
        'subject' => 'I cannot sign in',
        'description' => 'The login page says my password is wrong but it is not.',
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function supportTicketFor(User $user, array $attributes = []): SupportTicket
{
    return SupportTicket::factory()->create(array_merge(['user_id' => $user->id], $attributes));
}
