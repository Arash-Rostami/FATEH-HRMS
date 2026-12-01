<?php

namespace App\Services\Mcp\Modules\Ths;

use App\Livewire\Dashboard\Ths\Actions\SubmitTicketAction;
use App\Livewire\Dashboard\Ths\Forms\TicketForm;
use App\Services\Mcp\Contracts\AgentTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Request;

class CreateTicketTool extends AgentTool
{
    private const PRIORITIES = ['low', 'medium', 'high'];

    protected string $description = 'Files ONE ticket as the token owner, exactly like the «تیکت جدید» form: it is routed to the chosen department (or the default one) and starts open and unassigned. Call ths_list_ticket_options first and pass its exact keys for request_type, request_area and optionally target_department. No attachments, and the ticket cannot be edited, withdrawn or replied to through this tool. The panel\'s duplicate guard applies: the same subject within 10 seconds is rejected. Notification rules the administrator configured for new tickets still apply. Call only when the user explicitly asks to file the ticket. Always pass a stable request_id and reuse it on every retry of the same creation, so a retry returns the original ticket instead of filing twice. A receipt is kept for 24 hours; reusing a request_id for a different ticket is rejected.';

    protected function module(): string
    {
        return ThsModule::KEY;
    }

    protected function verb(): string
    {
        return self::WRITE;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'subject' => $schema->string()->min(2)->max(191)->required()->description('Ticket subject, 2 to 191 characters.'),
            'description' => $schema->string()->max(5000)->required()->description('Request details, up to 5000 characters.'),
            'request_type' => $schema->string()->required()->description('A type key from ths_list_ticket_options.'),
            'request_area' => $schema->string()->required()->description('An area key of that type from ths_list_ticket_options.'),
            'priority' => $schema->string()->enum(self::PRIORITIES)->default('low'),
            'target_department' => $schema->string()->description('Optional department code from ths_list_ticket_options; types and areas must be those the department offers.'),
            'request_id' => $schema->string()->min(8)->max(64)->required()->description('Required stable id for this creation, 8 to 64 characters of letters, digits, underscore or hyphen. Reuse it on retries.'),
        ];
    }

    protected function run(Request $request, int $viewerId): array
    {
        $data = $request->validate([
            'subject' => 'required|string|min:2|max:191',
            'description' => 'required|string|max:5000',
            'priority' => 'nullable|string|in:' . implode(',', self::PRIORITIES),
            'target_department' => 'nullable|string|max:191',
            'request_type' => 'required|string|max:191',
            'request_area' => 'required|string|max:191',
            'request_id' => $this->requestIdRule(true),
        ]);

        $subject = $this->cleanTitle($data['subject'], 191, 'subject');
        $description = trim($data['description']);
        $priority = $data['priority'] ?? 'low';
        $department = (string) ($data['target_department'] ?? '');

        $create = function () use ($request, $subject, $description, $priority, $department, $data): array {
            $options = TicketForm::optionRules($department, $data['request_type']);

            Validator::make(
                ['target_department' => $department, 'request_type' => $data['request_type'], 'request_area' => $data['request_area']],
                ['target_department' => $options['targetDepartment'], 'request_type' => $options['requestType'], 'request_area' => $options['requestArea']],
            )->validate();

            return $this->created(app(SubmitTicketAction::class)->create($request->user(), $data['request_type'], $data['request_area'], $priority, $subject, $description, $department));
        };

        return $this->once($viewerId, $data['request_id'], sha1(json_encode(['ticket', $subject, $description, $data['request_type'], $data['request_area'], $priority, $department])), $create);
    }
}
