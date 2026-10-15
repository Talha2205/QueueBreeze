<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\SmsSender;
use App\Enums\NotificationMode;
use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NotificationSettingsRequest;
use App\Models\MessageTemplate;
use App\Rules\MobileNumber;
use App\Services\Notifications\MessageRenderer;
use App\Services\Sms\SmsGatewayHealth;
use App\Support\FirebaseCredentials;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Patient message wording, when "approaching" fires, and the SMS gateway / WhatsApp setup. */
class NotificationSettingsController extends Controller
{
    use ScopesToClinic;

    public function edit(Request $request, MessageRenderer $renderer, SmsGatewayHealth $health): Response
    {
        $clinic = $request->user()->clinic;
        $order = array_flip(array_keys(MessageTemplate::DEFAULTS));

        $templates = $clinic->messageTemplates()->get()
            ->sortBy(fn (MessageTemplate $template) => [$order[$template->type->value] ?? 99, $template->channel->value])
            ->values()
            ->map(fn (MessageTemplate $template) => [
                'id' => $template->id,
                'type' => $template->type->value,
                'type_label' => $template->type->label(),
                'channel' => $template->channel->value,
                'body' => $template->body,
                'is_active' => $template->is_active,
                'default_body' => MessageTemplate::defaultBody($template->type, $template->channel),
            ]);

        return Inertia::render('admin/notifications', [
            'clinic' => $clinic->only(['notify_threshold', 'whatsapp_desktop', 'notification_mode']),
            'templates' => $templates,
            'placeholders' => MessageTemplate::PLACEHOLDERS,
            'sample' => $renderer->sampleValues($clinic),
            // Read-only: the gateway is configured in .env. The password itself never leaves the server.
            'gateway' => [
                'driver' => config('services.android_sms.driver') === 'android' ? 'android' : 'log',
                'url' => config('services.android_sms.url'),
                'username' => config('services.android_sms.username'),
                'password_set' => filled(config('services.android_sms.password')),
                'status' => $health->status(),
            ],
            'firebase' => FirebaseCredentials::configured(),
            'notification_modes' => array_map(fn (NotificationMode $mode) => ['value' => $mode->value, 'label' => $mode->label()], NotificationMode::cases()),
        ]);
    }

    public function update(NotificationSettingsRequest $request): RedirectResponse
    {
        $request->user()->clinic->update($request->validated());

        return to_route('admin.notifications')->with('success', 'Notification settings saved.');
    }

    public function updateTemplate(Request $request, MessageTemplate $template): RedirectResponse
    {
        $this->authorizeClinic($template);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $template->update($validated);

        return back()->with('success', sprintf('%s %s message saved.', $template->type->label(), $template->channel->label()));
    }

    public function resetTemplate(MessageTemplate $template): RedirectResponse
    {
        $this->authorizeClinic($template);

        $template->update(['body' => MessageTemplate::defaultBody($template->type, $template->channel), 'is_active' => true]);

        return back()->with('success', sprintf('%s %s message reset to the default.', $template->type->label(), $template->channel->label()));
    }

    public function testSms(Request $request, SmsSender $sender): RedirectResponse
    {
        $country = $request->user()->clinic->country;
        $request->validate(['phone' => ['required', 'string', new MobileNumber($country)]]);
        $phone = (string) Phone::normalize($request->string('phone'), $country);

        $result = $sender->send($phone, SmsSender::TEST_MESSAGE);

        return $result->ok
            ? back()->with('success', sprintf('Test SMS sent to %s (gateway id %s).', Phone::mask($phone), $result->response))
            : back()->with('error', 'Test SMS failed: '.$result->response);
    }
}
